<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Investor;
use App\Models\Expense;
use App\Models\CollectionDelivery;
use App\Models\MonthlySummary;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stock = Vehicle::whereNotIn('status', ['Sold'])->with('investor')->get();
        $sold = Vehicle::where('status', 'Sold')->with('investor')->get();
        $investors = Investor::all();
        $monthly = MonthlySummary::orderBy('month')->get();
        $expenses = Expense::orderByDesc('created_at')->limit(50)->get();
        $collections = CollectionDelivery::all();

        $moneyInTotal = Expense::where('direction', 'in')->sum('amount');
        $moneyOutTotal = Expense::where('direction', 'out')->sum('amount');

        return response()->json([
            'total_stock' => $stock->count(),
            'total_sold' => $sold->count(),
            'total_invested' => $stock->sum('total_cost'),
            'total_revenue' => $sold->sum('sold_price'),
            'total_profit' => $sold->sum('profit'),
            'avg_days' => $sold->avg('days_in_stock') ?: 0,
            'investors' => $investors,
            'monthly' => $monthly,
            'stock' => $stock,
            'sold' => $sold,
            'recent_expenses' => $expenses,
            'collections' => $collections,
            'money_in_total' => $moneyInTotal,
            'money_out_total' => $moneyOutTotal,
        ]);
    }

    public function reports(Request $request)
    {
        $month = $request->query('month');
        $query = MonthlySummary::query();
        if ($month && $month !== 'all') {
            $query->where('month', $month);
        }
        $monthly = $query->orderBy('month')->get();

        $soldQuery = Vehicle::where('status', 'Sold');
        if ($month && $month !== 'all') {
            $soldQuery->where('month', $month);
        }
        $sold = $soldQuery->with('investor')->get();

        return response()->json([
            'monthly' => $monthly,
            'sold' => $sold,
            'total_sold' => $sold->count(),
            'total_revenue' => $sold->sum('sold_price'),
            'total_profit' => $sold->sum('profit'),
            'total_cost' => $sold->sum('total_cost'),
            'avg_days' => $sold->avg('days_in_stock') ?: 0,
        ]);
    }

    public function vat()
    {
        $sold = Vehicle::where('status', 'Sold')->get();
        $vatCollected = $sold->sum(function ($v) {
            return ($v->sold_price ?? 0) / 6;
        });
        $vatPaid = Expense::where('direction', 'out')->sum('amount') / 6;

        return response()->json([
            'vat_collected' => round($vatCollected, 2),
            'vat_paid' => round($vatPaid, 2),
            'vat_owed' => round($vatCollected - $vatPaid, 2),
            'sold' => $sold,
        ]);
    }
}
