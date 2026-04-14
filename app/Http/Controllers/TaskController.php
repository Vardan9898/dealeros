<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index()
    {
        return response()->json(Task::orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->all();
        if (!empty($data['plate'])) {
            $plate = strtoupper(str_replace(' ', '', $data['plate']));
            $data['plate'] = $plate;
            $v = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
            if ($v) $data['stock_id'] = $v->stock_id;
        }
        return response()->json(Task::create($data), 201);
    }

    public function update(Request $request, $id)
    {
        $t = Task::findOrFail($id);
        $t->update($request->all());
        return response()->json($t);
    }

    public function destroy($id)
    {
        Task::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
