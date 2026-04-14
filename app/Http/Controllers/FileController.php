<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function upload(Request $request, $stockId, $subfolder)
    {
        $paths = [];
        $files = $request->file('files', []);
        if ($request->hasFile('file')) $files[] = $request->file('file');

        foreach ($files as $file) {
            $path = $file->storeAs(
                "private/cars/{$stockId}/{$subfolder}",
                $file->getClientOriginalName()
            );
            $paths[] = $path;
        }

        return response()->json(['paths' => $paths], 201);
    }

    public function listFiles($stockId, $subfolder)
    {
        $dir = "private/cars/{$stockId}/{$subfolder}";
        $files = Storage::files($dir);
        $result = [];
        foreach ($files as $file) {
            $result[] = [
                'name' => basename($file),
                'path' => $file,
                'size' => Storage::size($file),
                'url' => "/api/files/{$stockId}/{$subfolder}/" . basename($file),
            ];
        }
        return response()->json($result);
    }

    public function serve($stockId, $subfolder, $filename)
    {
        $path = "private/cars/{$stockId}/{$subfolder}/{$filename}";
        if (!Storage::exists($path)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        return Storage::response($path);
    }
}
