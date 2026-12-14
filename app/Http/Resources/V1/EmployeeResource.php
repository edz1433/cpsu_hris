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
        ];
    }
}
