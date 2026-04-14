<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        return response()->json(Staff::with('wagePayments')->get());
    }

    public function store(Request $request)
    {
        return response()->json(Staff::create($request->all()), 201);
    }

    public function update(Request $request, $id)
    {
        $s = Staff::findOrFail($id);
        $s->update($request->all());
        return response()->json($s);
    }

    public function destroy($id)
    {
        Staff::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }
}
