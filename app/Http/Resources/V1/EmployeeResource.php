<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Employee */
class EmployeeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'fullname' => $this->fullName(),
            'campus' => optional($this->campus)->campus_name,
            'office' => optional($this->office)->office_name,
            // Same rule as the login and the employee page: only stat_1 = 1 may sign in.
            'account_status' => (int) $this->stat_1 === 1 ? 'Active' : 'Suspended',
            'org_email' => trim((string) $this->org_email) ?: null,
            'gender' => $this->sex ?: null,
            'image' => $this->imageBase64(),
        ];
    }

    /** Profile photo as a data URI ("data:image/png;base64,..."); null when none or a default placeholder. */
    private function imageBase64(): ?string
    {
        $file = basename(trim((string) $this->profile));
        if ($file === '' || str_starts_with($file, 'default')) {
            return null;
        }

        $path = public_path('Profile/Employee/' . $file);
        if (!is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        if (!str_starts_with($mime, 'image/')) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }
}
