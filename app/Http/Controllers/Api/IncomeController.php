<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncomeRequest;
use App\Http\Requests\UpdateIncomeRequest;
use App\Http\Resources\IncomeResource;
use App\Models\Income;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IncomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Income::query()->with('user');

        if ($request->has('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        $incomes = $query->orderBy('transaction_at', 'desc')->paginate($request->integer('per_page', 15));

        return IncomeResource::collection($incomes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreIncomeRequest $request): JsonResponse
    {
        $income = Income::create($request->validated());

        return (new IncomeResource($income))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Income $income): IncomeResource
    {
        return new IncomeResource($income);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateIncomeRequest $request, Income $income): IncomeResource
    {
        $income->update($request->validated());

        return new IncomeResource($income->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Income $income): Response
    {
        $income->delete();

        return response()->noContent();
    }
}
