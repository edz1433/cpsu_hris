<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $casts = [
        'maintenance' => 'boolean',
        'sync_backups' => 'boolean',
        'seasonal_login' => 'boolean',
    ];

    protected $fillable = [
        'hr',
        'suc_pres',
        'vpaa',
        'vpaf',
        'dtr_acct',
        'hr_kiosk',
        'hrk_pw',
        'sync_backups',
        'te_rstrct_lvl',
        'records_office_email',
        'job_portal_email',
        'maintenance',
        'seasonal_login',
    ];

    public static function maintenanceModeEnabled(): bool
    {
        return (bool) static::query()->value('maintenance');
    }

    /**
     * Whether the login page shows holiday decorations. On when no settings row
     * exists yet; off if the column is missing (migration not run).
     */
    public static function seasonalLoginEnabled(): bool
    {
        try {
            $value = static::query()->value('seasonal_login');
        } catch (\Illuminate\Database\QueryException $e) {
            return false;
        }

        return $value === null ? true : (bool) $value;
    }
}
