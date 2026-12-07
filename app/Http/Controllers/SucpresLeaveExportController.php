<?php

namespace App\Http\Controllers;

use App\Models\LeaveApplication;
use App\Services\LeaveFrontPageRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Support\DedupFpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Consolidated download of the leave applications waiting for the SUC
 * President's signature (Pending > Leave Application > SUCPRES), page 1 of
 * each form only.
 *
 * The browser drives it in three steps so 500-1000 forms neither time out
 * nor run in one long request:
 *   1. ids     - the applications to include;
 *   2. prepare - renders a chunk of them (several chunks run in parallel);
 *                forms rendered before and unchanged since are reused;
 *   3. merge   - joins page 1 of every form into one PDF, then download.
 */
class SucpresLeaveExportController extends Controller
{
    private const CHUNK_MAX = 50;
    private const SESSION_KEY = 'sucpres_leave_exports';

    public function __construct(private LeaveFrontPageRenderer $renderer)
    {
    }

    // Applications where the President's signature is the only one left:
    // the employee and HRMO signed, and status 3 means the supervisor (or the
    // OIC, who leaves sup_sign empty) approved. Leaves the President already
    // signed (reopened with "Undo Complete Status") or that were disapproved
    // and reopened are left out.
    private function sucpresQuery()
    {
        return LeaveApplication::query()
            ->join('employees as emp', 'emp.emp_ID', '=', 'leave_applications.empid')
            ->where('leave_applications.status', 3)
            ->whereIn('leave_applications.history', [0, 1])
            ->where('leave_applications.emp_esign', 2)
            ->where('leave_applications.hr_sign', 2)
            ->where('leave_applications.remarks_stat', 0)
            ->where(function ($query) {
                $query->whereNull('leave_applications.pres_sign')
                    ->orWhere('leave_applications.pres_sign', '!=', 2);
            });
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->guard('web')->check(), 403);
    }

    public function ids()
    {
        $this->authorizeAdmin();

        $ids = $this->sucpresQuery()
            ->orderBy('leave_applications.id', 'desc')
            ->pluck('leave_applications.id')
            ->map(fn ($id) => (int) $id)
            ->values();

        return response()->json(['ids' => $ids, 'total' => $ids->count()]);
    }

    public function prepare(Request $request)
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'ids' => ['required', 'array', 'max:' . self::CHUNK_MAX],
            'ids.*' => ['integer'],
        ]);

        @set_time_limit(300);

        // Only applications that are still waiting for the President.
        $ids = $this->sucpresQuery()
            ->whereIn('leave_applications.id', $data['ids'])
            ->pluck('leave_applications.id')
            ->all();

        $failed = [];
        foreach ($this->renderer->loadLeaves($ids) as $leave) {
            try {
                $this->renderer->pathFor($leave);
            } catch (\Throwable $e) {
                $failed[] = $this->failure($leave, $e);
            }
        }

        return response()->json([
            'done' => count($data['ids']),
            'failed' => $failed,
        ]);
    }

    public function merge(Request $request)
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'ids' => ['required', 'array', 'max:5000'],
            'ids.*' => ['integer'],
        ]);

        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        // Keep the order of the list, dropping any that were signed meanwhile.
        $stillPending = array_flip($this->sucpresQuery()
            ->whereIn('leave_applications.id', $data['ids'])
            ->pluck('leave_applications.id')
            ->all());
        $ids = array_values(array_filter($data['ids'], fn ($id) => isset($stillPending[$id])));

        if (empty($ids)) {
            return response()->json(['message' => 'No leave application is waiting for the SUC President.'], 422);
        }

        $leaves = $this->renderer->loadLeaves($ids);

        $exportDir = storage_path('app/leave-exports');
        File::ensureDirectoryExists($exportDir);
        $this->removeOldExports($exportDir);

        $pdf = new DedupFpdi();
        $pdf->SetAutoPageBreak(false);
        $pages = 0;
        $failed = [];

        foreach ($ids as $id) {
            $leave = $leaves->get($id);
            if (!$leave) {
                continue;
            }
            try {
                // Rendered already by "prepare"; anything changed since is rendered now.
                try {
                    $pdf->setSourceFile($this->source($this->renderer->pathFor($leave)));
                    $template = $pdf->importPage(1); // page 1 of the form only
                } catch (\Throwable $e) {
                    // A saved page that cannot be read (cut short, damaged):
                    // render it again once.
                    $this->renderer->forget($leave);
                    $pdf->setSourceFile($this->source($this->renderer->pathFor($leave)));
                    $template = $pdf->importPage(1);
                }
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
                $pages++;
            } catch (\Throwable $e) {
                $failed[] = $this->failure($leave, $e);
            }
        }

        if ($pages === 0) {
            return response()->json(['message' => 'None of the leave applications could be generated.', 'failed' => $failed], 500);
        }

        $token = Str::random(40);
        $pdf->Output('F', $exportDir . DIRECTORY_SEPARATOR . $token . '.pdf');

        // A download link only works for the account that asked for it.
        $request->session()->push(self::SESSION_KEY, $token);

        return response()->json([
            'token' => $token,
            'pages' => $pages,
            'failed' => $failed,
            'url' => route('pending.sucpres-export.download', $token),
        ]);
    }

    public function download(Request $request, string $token)
    {
        $this->authorizeAdmin();

        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token), 404);
        abort_unless(in_array($token, $request->session()->get(self::SESSION_KEY, []), true), 404);

        $path = storage_path('app/leave-exports/' . $token . '.pdf');
        abort_unless(is_file($path), 404);

        $request->session()->put(self::SESSION_KEY, array_values(array_diff(
            $request->session()->get(self::SESSION_KEY, []), [$token]
        )));

        $name = 'SUCPRES_Leave_Applications_' . now()->format('Y-m-d_His') . '.pdf';

        return response()->download($path, $name, ['Content-Type' => 'application/pdf'])
            ->deleteFileAfterSend(true);
    }

    /**
     * The page, read into memory. FPDI keeps every source open until the PDF
     * is written: by path that is one open file per form, and 1000 forms run
     * into the open-files limit. A new stream also stops FPDI reusing its
     * reader of a damaged file when that file is rendered again.
     */
    private function source(string $path): StreamReader
    {
        $content = @file_get_contents($path);
        if ($content === false || $content === '') {
            throw new \RuntimeException('The generated page could not be read.');
        }

        return StreamReader::createByString($content);
    }

    /**
     * Logs a form that could not be generated and describes it for the
     * screen: its number and the reason, so it can be looked into.
     */
    private function failure(LeaveApplication $leave, \Throwable $e): array
    {
        $transnum = (string) ($leave->transnum ?: $leave->id);

        report(new \RuntimeException(
            "SUCPRES consolidated report: leave application {$transnum} (id {$leave->id}) could not be generated: " . $e->getMessage(),
            0,
            $e
        ));

        return [
            'transnum' => $transnum,
            'reason' => Str::limit(trim(preg_replace('/\s+/', ' ', $e->getMessage())), 180),
        ];
    }

    // Exports never downloaded are removed after an hour.
    private function removeOldExports(string $dir): void
    {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.pdf') ?: [] as $file) {
            if (@filemtime($file) < time() - 3600) {
                @unlink($file);
            }
        }
    }
}
