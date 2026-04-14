<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class InvestorController extends Controller
{
    public function index()
    {
        $investors = Investor::withCount(['vehicles as stock_count' => function ($q) {
            $q->where('status', 'In Stock');
        }, 'vehicles as sold_count' => function ($q) {
            $q->where('status', 'Sold');
        }])->get();

        return response()->json($investors);
    }

    public function show($id)
    {
        return response()->json(Investor::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $investor = Investor::findOrFail($id);
        $investor->update($request->all());
        return response()->json($investor);
    }

    public function vehicles($id)
    {
        return response()->json(Vehicle::where('investor_id', $id)->get());
    }
}
