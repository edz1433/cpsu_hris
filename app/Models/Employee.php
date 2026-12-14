<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;

class Employee extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'employees';

    // HR staff who review job applications from their employee accounts.
    public const JOB_APPLICATION_REVIEWERS = ['cbaligyan@cpsu.edu.ph', 'janetoledo@cpsu.edu.ph', 'wbantigue@cpsu.edu.ph'];

    protected $fillable = [
        'fname', 'mname', 'lname', 'position', 'profile', 'area_id', 'camp_id', 'emp_ID', 'android_id', 'emp_status', 'emp_dept', 'item_no',
        'username', 'verification_code', 'password', 'role', 'date_hired', 'prefix', 'title_prefix', 'suffix', 'bdate', 'age',
        'b_place', 'sex', 'civil_status', 'height_cm', 'height_m', 'weight_kg', 'weight_lb', 'b_type',
        'gsis', 'pagibig', 'philhealth', 'sss', 'tin', 'citizenship', 'c_category', 'country', 'telephone', 'mobile',
        'org_email', 'add_block', 'add_street', 'add_village', 'add_brgy', 'add_city', 'supervisor',
        'add_region', 'add_prov', 'add_zcode', 'padd_block', 'padd_street', 'padd_village', 'padd_brgy',
        'padd_city', 'padd_region', 'padd_prov', 'padd_zcode', 'sl', 'vl', 'mat_leave', 'special_pl', 'solo_pl', 
        'study_leave','vawc_leave','rehab_leave','benefits_leave','calamity_leave','adopt_leave','servcred_leave', 'well_leave', 'coc_leave',
        'esign', 'dpn', 'stat_1', 'esign', 'strat_function', 'f1', 'f2', 'f3'
    ];
    
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'role' => 'string',
        'can_view_career_applications' => 'boolean',
    ];

    public function leaveApplications()
    {
        return $this->hasMany(LeaveApplication::class, 'empid', 'emp_ID');
    }

    public function campus()
    {
        return $this->belongsTo(Campus::class, 'camp_id');
    }

    public function office()
    {
        return $this->belongsTo(Office::class, 'emp_dept');
    }

    // First, middle, last name and suffix, skipping the empty parts.
    public function fullName(): string
    {
        return collect([$this->fname, $this->mname, $this->lname, $this->suffix])
            ->map(fn ($part) => trim((string) $part))
            ->filter()
            ->implode(' ');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($employee) {
            $employee->password = Hash::make($employee->password);
        });
    }

    public function getAuthIdentifierName()
    {
        return 'username';
    }

    public function getAuthPassword()
    {
        return $this->password;
    }
}
