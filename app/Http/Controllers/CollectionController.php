<?php

namespace App\Http\Controllers;

use App\Models\CollectionDelivery;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index()
    {
        return response()->json(CollectionDelivery::orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $plate = strtoupper(str_replace(' ', '', $data['plate'] ?? ''));
        $data['plate'] = $plate;
        if ($plate && !isset($data['stock_id'])) {
            $v = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
            if ($v) $data['stock_id'] = $v->stock_id;
        }
        return response()->json(CollectionDelivery::create($data), 201);
    }

    public function update(Request $request, $id)
    {
        $item = CollectionDelivery::findOrFail($id);
        $item->update($request->all());
        return response()->json($item);
    }

    public function destroy($id)
    {
        CollectionDelivery::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
