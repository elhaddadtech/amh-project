<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class NotificationSoundController extends Controller
{
    private string $notificationDir = 'notification';
    private string $filename = 'notification.mp3';

    public function show(): JsonResponse
    {
        $path = public_path($this->notificationDir.'/'.$this->filename);
        $exists = File::exists($path);
        $size = $exists ? File::size($path) : 0;

        return response()->json([
            'exists' => $exists,
            'filename' => $this->filename,
            'size_bytes' => $size,
            'url' => asset($this->notificationDir.'/'.$this->filename),
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:mp3', 'max:10240'],
        ]);

        $file = $request->file('file');
        $destDir = public_path($this->notificationDir);

        if (! File::isDirectory($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        $destPath = $destDir.'/'.$this->filename;
        $file->move($destDir, $this->filename);

        return response()->json([
            'message' => 'Son de notification mis à jour avec succès.',
            'filename' => $this->filename,
            'size_bytes' => File::size($destPath),
            'url' => asset($this->notificationDir.'/'.$this->filename),
        ]);
    }
}
