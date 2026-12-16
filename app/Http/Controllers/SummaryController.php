<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SummaryController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $start = Carbon::createFromFormat('Y-m', $request->query('month', now()->format('Y-m')))
            ->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = $request->user()->expenses()
            ->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->whereDate('expenses.spent_on', '>=', $start->toDateString())
            ->whereDate('expenses.spent_on', '<=', $end->toDateString())
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('categories.id as category_id, categories.name, SUM(expenses.amount) as total')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'month'       => $start->format('Y-m'),
            'total'       => (int) $rows->sum('total'),
            'by_category' => $rows->map(fn ($r) => [
                'category_id' => $r->category_id,
                'name'        => $r->name,
                'total'       => (int) $r->total,
            ]),
        ]);
    }
}