<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\OfficeResource;
use App\Models\Office;
use Illuminate\Http\Request;

// Does not extend the base Controller: its constructor runs the web sidebar queries.
class OfficeController
{
    // POST /api/v1/offices/list  {"page": 1, "per_page": 25}
    public function index(Request $request)
    {
        $validated = $request->validate([
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
        ]);

        $offices = Office::with('head')
            ->orderBy('office_name')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 25);

        // Page links are GET URLs, useless here, so only the page numbers are returned.
        return OfficeResource::collection($offices->getCollection())->additional(['meta' => [
            'current_page' => $offices->currentPage(),
            'last_page' => $offices->lastPage(),
            'per_page' => $offices->perPage(),
            'total' => $offices->total(),
        ]]);
    }

    // POST /api/v1/offices/{office}
    public function show(Office $office)
    {
        return new OfficeResource($office->load('head'));
    }
}
