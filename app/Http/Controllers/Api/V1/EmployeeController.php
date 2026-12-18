<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\Request;

// Does not extend the base Controller: its constructor runs the web sidebar queries.
class EmployeeController
{
    // Only what the response needs; the table also holds passwords, IDs and face data.
    private const COLUMNS = ['id', 'fname', 'mname', 'lname', 'suffix', 'camp_id', 'emp_dept', 'stat_1', 'org_email', 'sex', 'profile'];

    // POST /api/v1/employees/list  {"page": 1, "per_page": 25}
    public function index(Request $request)
    {
        $validated = $request->validate([
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
        ]);

        $employees = Employee::with(['campus', 'office'])
            ->orderBy('lname')
            ->orderBy('fname')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 25, self::COLUMNS);

        return EmployeeResource::collection($employees->getCollection())->additional(['meta' => [
            'current_page' => $employees->currentPage(),
            'last_page' => $employees->lastPage(),
            'per_page' => $employees->perPage(),
            'total' => $employees->total(),
        ]]);
    }

    /**
     * POST /api/v1/employees/check-email  {"org_email": "name@cpsu.edu.ph"}
     *
     * Asked by other systems before they sign someone in. "allowed" is true only when
     * exactly one employee has the email and that account is active.
     */
    public function checkEmail(Request $request)
    {
        $validated = $request->validate(['org_email' => 'required|string|email|max:255']);

        $matches = Employee::with(['campus', 'office'])
            ->whereRaw('LOWER(TRIM(org_email)) = ?', [mb_strtolower(trim($validated['org_email']))])
            ->limit(2)
            ->get(self::COLUMNS);

        $employee = $matches->first();
        $reason = match (true) {
            $matches->isEmpty() => 'not_found',
            $matches->count() > 1 => 'duplicate_email',
            (int) $employee->stat_1 !== 1 => 'suspended',
            default => null,
        };

        return response()->json([
            'allowed' => $reason === null,
            'reason' => $reason,
            'data' => $reason === null ? new EmployeeResource($employee) : null,
        ]);
    }

    // POST /api/v1/employees/{id}
    public function show(int $id)
    {
        return new EmployeeResource(Employee::with(['campus', 'office'])->findOrFail($id, self::COLUMNS));
    }
}
