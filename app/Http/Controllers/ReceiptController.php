<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\Expense;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReceiptController extends Controller
{
    public function index()
    {
        return response()->json(Receipt::orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $plate = strtoupper(str_replace(' ', '', $data['plate'] ?? ''));
        $data['plate'] = $plate;
        $stockId = null;

        if ($plate) {
            $v = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
            if ($v) {
                $stockId = $v->stock_id;
                $data['stock_id'] = $stockId;
            }
        }

        if ($request->hasFile('image')) {
            $path = $stockId
                ? $request->file('image')->store("private/cars/{$stockId}/Documents")
                : $request->file('image')->store('private/receipts');
            $data['image_path'] = $path;
        }

        $receipt = Receipt::create($data);

        // Also create expense entry
        if (floatval($data['amount'] ?? 0) > 0) {
            Expense::create([
                'stock_id' => $stockId,
                'plate' => $plate,
                'date' => date('Y-m-d'),
                'category' => $data['category'] ?? 'Other',
                'description' => 'Receipt: ' . ($data['notes'] ?? ''),
                'amount' => floatval($data['amount']),
                'direction' => 'out',
            ]);
            if ($stockId) {
                Vehicle::where('stock_id', $stockId)->increment('total_cost', floatval($data['amount']));
                Vehicle::where('stock_id', $stockId)->increment('recon_cost', floatval($data['amount']));
            }
        }

        return response()->json($receipt, 201);
    }

    public function destroy($id)
    {
        $r = Receipt::findOrFail($id);
        if ($r->image_path) Storage::delete($r->image_path);
        $r->delete();
        return response()->json(['success' => true]);
    }
}
