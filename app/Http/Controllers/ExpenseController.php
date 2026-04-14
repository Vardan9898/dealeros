<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::query();
        if ($request->has('stock_id')) $query->where('stock_id', $request->query('stock_id'));
        if ($request->has('category')) $query->where('category', $request->query('category'));
        if ($request->has('direction')) $query->where('direction', $request->query('direction'));
        if ($request->has('month')) $query->where('month', $request->query('month'));
        return response()->json($query->orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $plate = strtoupper(str_replace(' ', '', $data['plate'] ?? ''));
        $data['plate'] = $plate;
        $data['direction'] = $data['direction'] ?? 'out';

        if ($plate && !isset($data['stock_id'])) {
            $vehicle = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
            if ($vehicle) {
                $data['stock_id'] = $vehicle->stock_id;
                if ($data['direction'] === 'out') {
                    $vehicle->increment('total_cost', floatval($data['amount'] ?? 0));
                    $vehicle->increment('recon_cost', floatval($data['amount'] ?? 0));
                }
            }
        }

        $expense = Expense::create($data);
        return response()->json($expense, 201);
    }

    public function destroy($id)
    {
        $expense = Expense::findOrFail($id);
        if ($expense->stock_id && $expense->direction === 'out') {
            $vehicle = Vehicle::find($expense->stock_id);
            if ($vehicle) {
                $vehicle->decrement('total_cost', $expense->amount);
                $vehicle->decrement('recon_cost', $expense->amount);
            }
        }
        $expense->delete();
        return response()->json(['success' => true]);
    }
}
