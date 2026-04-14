<?php

namespace App\Http\Controllers;

use App\Models\Viewing;
use Illuminate\Http\Request;

class ViewingController extends Controller
{
    public function index(Request $request)
    {
        $query = Viewing::query();
        if ($request->has('month')) $query->where('date', 'LIKE', $request->query('month') . '%');
        return response()->json($query->orderByDesc('date')->get());
    }

    public function store(Request $request)
    {
        return response()->json(Viewing::create($request->all()), 201);
    }

    public function update(Request $request, $id)
    {
        $v = Viewing::findOrFail($id);
        $v->update($request->all());
        return response()->json($v);
    }

    public function destroy($id)
    {
        Viewing::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
