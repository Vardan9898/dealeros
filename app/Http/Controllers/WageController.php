<?php

namespace App\Http\Controllers;

use App\Models\WagePayment;
use App\Models\Staff;
use Illuminate\Http\Request;

class WageController extends Controller
{
    public function index()
    {
        return response()->json(WagePayment::with('staff')->orderByDesc('created_at')->get());
    }

    public function store(Request $request)
    {
        $payment = WagePayment::create($request->all());
        $staff = Staff::find($request->input('staff_id'));
        if ($staff) {
            $staff->increment('paid', floatval($request->input('amount', 0)));
            $staff->decrement('owed', floatval($request->input('amount', 0)));
        }
        return response()->json($payment, 201);
    }
}
