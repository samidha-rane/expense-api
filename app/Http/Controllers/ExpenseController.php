<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $expenses = $request->user()->expenses()
            ->with('category')
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->from, fn ($q, $d) => $q->whereDate('spent_on', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('spent_on', '<=', $d))
            ->latest('spent_on')
            ->paginate(min($request->integer('per_page', 15), 200));

        return ExpenseResource::collection($expenses);
    }

    public function store(ExpenseRequest $request)
    {
        $expense = $request->user()->expenses()->create($request->validated());

        return (new ExpenseResource($expense->load('category')))
            ->response()->setStatusCode(201);
    }

    public function show(Expense $expense)
    {
        Gate::authorize('view', $expense);

        return new ExpenseResource($expense->load('category'));
    }

    public function update(ExpenseRequest $request, Expense $expense)
    {
        Gate::authorize('update', $expense);
        $expense->update($request->validated());

        return new ExpenseResource($expense->load('category'));
    }

    public function destroy(Expense $expense)
    {
        Gate::authorize('delete', $expense);
        $expense->delete();

        return response()->noContent();
    }
}