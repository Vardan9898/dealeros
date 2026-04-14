<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class FineController extends Controller
{
    public function index()
    {
        return response()->json(Fine::orderByDesc('created_at')->get());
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
        return response()->json(Fine::create($data), 201);
    }

    public function update(Request $request, $id)
    {
        $f = Fine::findOrFail($id);
        $f->update($request->all());
        return response()->json($f);
    }

    public function destroy($id)
    {
        Fine::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
