<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Http\Resources\CourierResource;
use App\Models\Courier;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Courier::query();

        // 1. Search by name (multi-word match)
        if ($search = $request->query('search')) {
            $likeOperator = config('database.default') === 'pgsql' ? 'ilike' : 'like';
            $words = array_filter(explode(' ', preg_replace('/\s+/', ' ', trim($search))));
            foreach ($words as $word) {
                $query->where('name', $likeOperator, '%' . $word . '%');
            }
        }

        // 2. Filter by level (e.g. ?level=2,3)
        if ($levelParam = $request->query('level')) {
            $levels = array_filter(explode(',', $levelParam), function ($val) {
                return is_numeric($val) && $val >= 1 && $val <= 5;
            });
            if (!empty($levels)) {
                $query->whereIn('level', $levels);
            }
        }

        // 3. Sorting (default: name asc, override: created_at desc)
        $sortBy = $request->query('sort') === 'created_at' ? 'created_at' : 'name';
        $sortOrder = $sortBy === 'created_at' ? 'desc' : 'asc';
        $query->orderBy($sortBy, $sortOrder);

        // 4. Pagination
        $perPage = $request->query('per_page', 15);
        $couriers = $query->paginate($perPage)->withQueryString();

        return CourierResource::collection($couriers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourierRequest $request)
    {
        $courier = Courier::create($request->validated());

        return (new CourierResource($courier))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Courier $courier)
    {
        return new CourierResource($courier);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourierRequest $request, Courier $courier)
    {
        $courier->update($request->validated());

        return new CourierResource($courier);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Courier $courier)
    {
        $courier->delete();

        return response()->json([
            'message' => 'Courier deleted successfully.'
        ]);
    }
}
