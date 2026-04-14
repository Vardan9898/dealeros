<?php

namespace App\Http\Controllers;

use App\Models\SavedInvoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index()
    {
        return response()->json(SavedInvoice::orderByDesc('created_at')->get());
    }

    public function show($id)
    {
        return response()->json(SavedInvoice::findOrFail($id));
    }

    public function store(Request $request)
    {
        return response()->json(SavedInvoice::create($request->all()), 201);
    }
}
