<?php

namespace App\Http\Controllers;

use App\Models\VehiclePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotoController extends Controller
{
    public function index($stockId)
    {
        return response()->json(
            VehiclePhoto::where('stock_id', $stockId)->orderBy('sort_order')->get()
        );
    }

    public function store(Request $request, $stockId)
    {
        $photos = [];
        $files = $request->file('photos', []);
        if ($request->hasFile('photo')) $files[] = $request->file('photo');

        $maxOrder = VehiclePhoto::where('stock_id', $stockId)->max('sort_order') ?? -1;

        foreach ($files as $file) {
            $path = $file->store("private/cars/{$stockId}/Photos");
            $photos[] = VehiclePhoto::create([
                'stock_id' => $stockId,
                'file_path' => $path,
                'tag' => $request->input('tag', ''),
                'sort_order' => ++$maxOrder,
                'is_cover' => $maxOrder === 0,
            ]);
        }

        return response()->json($photos, 201);
    }

    public function update(Request $request, $id)
    {
        $photo = VehiclePhoto::findOrFail($id);
        if ($request->has('is_cover') && $request->input('is_cover')) {
            VehiclePhoto::where('stock_id', $photo->stock_id)->update(['is_cover' => false]);
        }
        $photo->update($request->all());
        return response()->json($photo);
    }

    public function destroy($id)
    {
        $photo = VehiclePhoto::findOrFail($id);
        Storage::delete($photo->file_path);
        $photo->delete();
        return response()->json(['success' => true]);
    }
}
