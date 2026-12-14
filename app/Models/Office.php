<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use HasFactory;

    protected $connection = 'payroll';
    protected $table = 'offices';

    protected $fillable = ['office_name', 'office_abbr', 'office_head_id', 'oic_id', 'group_by'];

    /**
     * The employee assigned as office head.
     *
     * Employees live in the HRIS database, so the connection is set explicitly;
     * a plain belongsTo() would look for them in the payroll database.
     */
    public function head()
    {
        $employee = (new Employee)->setConnection(config('database.default'));

        return $this->newBelongsTo($employee->newQuery(), $this, 'office_head_id', 'id', 'head');
    }

    /**
     * Get modified office_abbr with special rules.
     */
    public function getOfficeAbbrAttribute($value)
    {
        if ($this->id == '01') {
            return 'All Office';
        }

        if ($this->id == '02') {
            return 'All Employee';
        }

        return $value; // original office_abbr
    }
}
