<?php

namespace App\Services;

use App\Models\LeaveApplication;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

/**
 * Renders page 1 of a leave application form (CS Form 6, or the CTO form)
 * and keeps it on disk, so a consolidated download of hundreds of forms
 * only renders the ones that changed since the last download.
 */
class LeaveFrontPageRenderer
{
    private const PAPER = [0, 0, 595.28, 841.89];

    /** Decrypted signatures, per employee id, shared by every form of a batch. */
    private array $signatures = [];

    public function cacheDir(): string
    {
        return storage_path('app/leave-front-pages');
    }

    /**
     * The leaves with every column the form templates print, keyed by id.
     */
    public function loadLeaves(array $ids)
    {
        if (empty($ids)) {
            return collect();
        }

        return LeaveApplication::with(['office:id,office_name,office_abbr'])
            ->join('employees', 'leave_applications.empid', '=', 'employees.emp_ID')
            ->leftJoin('employees as sup', 'sup.id', '=', 'leave_applications.supervisor')
            ->leftJoin('employees as oic', 'oic.id', '=', 'leave_applications.oic')
            ->leftJoin('employees as pres', 'pres.id', '=', 'leave_applications.president')
            ->leftJoin('employees as hrhead', 'hrhead.id', '=', 'leave_applications.hr')
            ->select(
                'leave_applications.*',
                'leave_applications.id as lid',
                'employees.id as employee_row_id',
                'employees.lname', 'employees.fname', 'employees.mname', 'employees.suffix',
                'employees.esign as employee_esign',
                'sup.lname as supervisor_lname', 'sup.fname as supervisor_fname', 'sup.mname as supervisor_mname',
                'sup.suffix as supervisor_suffix', 'sup.prefix as supervisor_prefix', 'sup.esign as supervisor_esign',
                'oic.lname as oic_lname', 'oic.fname as oic_fname', 'oic.mname as oic_mname',
                'oic.suffix as oic_suffix', 'oic.prefix as oic_prefix', 'oic.esign as oic_esign',
                'pres.lname as president_lname', 'pres.fname as president_fname', 'pres.mname as president_mname',
                'pres.suffix as president_suffix', 'pres.prefix as president_prefix', 'pres.esign as president_esign',
                'hrhead.lname as hr_lname', 'hrhead.fname as hr_fname', 'hrhead.mname as hr_mname',
                'hrhead.suffix as hr_suffix', 'hrhead.prefix as hr_prefix', 'hrhead.esign as hr_esign'
            )
            ->whereIn('leave_applications.id', $ids)
            ->get()
            ->keyBy('id');
    }

    /**
     * Path of the cached page-1 PDF for this leave, rendering it first when
     * the leave, a signatory's details or the form template changed.
     */
    public function pathFor(LeaveApplication $leave): string
    {
        $dir = $this->cacheDir();
        $path = $dir . DIRECTORY_SEPARATOR . $leave->id . '-' . $this->fingerprint($leave) . '.pdf';

        if (is_file($path)) {
            return $path;
        }

        File::ensureDirectoryExists($dir);

        try {
            $pdf = $this->render($leave);
        } catch (\Throwable $e) {
            // Retry the way the single-form preview renders it: signatures as
            // uploaded and the whole font. Slower and larger, but it is what
            // already works for this form on screen.
            try {
                $pdf = $this->render($leave, true);
            } catch (\Throwable $second) {
                throw $e;
            }
        }

        // Drop the copies made for earlier versions of this leave.
        foreach (glob($dir . DIRECTORY_SEPARATOR . $leave->id . '-*.pdf') ?: [] as $old) {
            @unlink($old);
        }

        // Write then rename, so a parallel request never reads half a file.
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, $pdf);
        @rename($tmp, $path);
        if (is_file($tmp)) {
            @unlink($tmp);
        }

        if (!is_file($path)) {
            throw new \RuntimeException('Could not save the generated page in ' . $dir . '.');
        }

        return $path;
    }

    /** Forgets the saved page of this leave, so the next pathFor() renders it again. */
    public function forget(LeaveApplication $leave): void
    {
        foreach (glob($this->cacheDir() . DIRECTORY_SEPARATOR . $leave->id . '-*.pdf') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * Changes whenever anything printed on the form can change: every column
     * of the joined row (signatures included, still encrypted) and the template.
     */
    private function fingerprint(LeaveApplication $leave): string
    {
        $attributes = $leave->getAttributes();
        ksort($attributes);

        $view = $leave->isCto() ? 'generate-cto' : 'generate-leave';
        $template = resource_path("views/leaves/{$view}.blade.php");

        return md5(serialize($attributes) . '|' . optional($leave->office)->office_name . '|' . @filemtime($template));
    }

    /**
     * @param bool $plain Render like the single-form preview: signatures as
     *                    uploaded and no font subsetting.
     */
    private function render(LeaveApplication $leave, bool $plain = false): string
    {
        $form = clone $leave;

        foreach ([
            'employee_esign' => 'employee_row_id',
            'supervisor_esign' => 'supervisor',
            'oic_esign' => 'oic',
            'president_esign' => 'president',
            'hr_esign' => 'hr',
        ] as $column => $owner) {
            $form->{$column} = $this->signature($form->{$owner}, $form->{$column}, !$plain);
        }

        $view = $form->isCto() ? 'leaves.generate-cto' : 'leaves.generate-leave';

        $pdf = \PDF::loadHTML($this->html($view, [
            'leaveApplication' => $form,
            // Page 1 only, with images read from disk instead of over HTTP.
            'frontPageOnly' => true,
        ]))->setPaper(self::PAPER, 'portrait');

        // Embed only the glyphs used: about 80 KB a page instead of 2 MB.
        $pdf->getDomPDF()->getOptions()->setIsFontSubsettingEnabled(!$plain);

        return $pdf->output();
    }

    /**
     * Renders the template through its engine directly. Going through
     * view() would fire the app's '*' view composer, which runs several
     * menu queries for the signed-in user: seconds a form, none of it printed.
     */
    private function html(string $view, array $data): string
    {
        $factory = app('view');
        $path = $factory->getFinder()->find($view);

        return $factory->getEngineFromPath($path)->get($path, array_merge(
            $factory->getShared(),
            ['__env' => $factory],
            $data
        ));
    }

    private function signature($employeeId, $encrypted, bool $shrink = true): ?string
    {
        if (!$encrypted) {
            return null;
        }

        $key = $employeeId . '|' . md5($encrypted) . '|' . (int) $shrink;
        if (!array_key_exists($key, $this->signatures)) {
            try {
                $png = Crypt::decrypt($encrypted);
                if ($shrink) {
                    $png = $this->shrink($png);
                }
                $this->signatures[$key] = 'data:image/png;base64,' . base64_encode($png);
            } catch (\Throwable $e) {
                $this->signatures[$key] = null;
            }
        }

        return $this->signatures[$key];
    }

    /**
     * Signatures are uploaded up to 2048px wide but print 100pt wide, and
     * dompdf walks a transparent PNG pixel by pixel: a full-size one costs
     * seconds a form. 400px wide still prints at about 290 dpi.
     */
    private function shrink(string $png, int $maxWidth = 400): string
    {
        $source = @imagecreatefromstring($png);
        if (!$source) {
            return $png;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width <= $maxWidth) {
            imagedestroy($source);
            return $png;
        }

        $newHeight = max(1, (int) round($height * $maxWidth / $width));
        $target = imagecreatetruecolor($maxWidth, $newHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($target, null, 6);
        $out = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        return $out ?: $png;
    }
}
