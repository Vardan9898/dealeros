<?php

namespace App\Http\Controllers;

use App\Models\ServiceRecord;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = ServiceRecord::query();
        if ($request->has('stock_id')) $query->where('stock_id', $request->query('stock_id'));
        return response()->json($query->orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $plate = strtoupper(str_replace(' ', '', $data['plate'] ?? ''));
        $data['plate'] = $plate;
        if ($plate && !isset($data['stock_id'])) {
            $v = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
            if ($v) {
                $data['stock_id'] = $v->stock_id;
                $data['model'] = $data['model'] ?? $v->model;
            }
        }
        $data['ref'] = $data['ref'] ?? ('SVC-' . str_pad(ServiceRecord::count() + 1, 4, '0', STR_PAD_LEFT));
        return response()->json(ServiceRecord::create($data), 201);
    }

    public function destroy($id)
    {
        ServiceRecord::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
