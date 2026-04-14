<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');
        return response()->json($settings);
    }

    public function store(Request $request)
    {
        $key = $request->input('key');
        $value = $request->input('value');
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        return response()->json(['success' => true]);
    }
}
