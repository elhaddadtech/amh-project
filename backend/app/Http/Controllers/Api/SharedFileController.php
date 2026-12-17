<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SharedFileController extends Controller
{
    protected string $disk = 'public';

    protected string $baseDir = 'shared';

    public function index(): JsonResponse
    {
        $disk = Storage::disk($this->disk);
        if (! $disk->exists($this->baseDir)) {
            $disk->makeDirectory($this->baseDir);
        }

        $files = [];
        foreach ($disk->allFiles($this->baseDir) as $relativePath) {
            $files[] = [
                'name' => basename($relativePath),
                'path' => $relativePath,
                'url' => url('/storage/' . ltrim($relativePath, '/')),
                'size' => $disk->size($relativePath),
                'modified' => $disk->lastModified($relativePath),
                'extension' => strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)),
                'version' => $this->extractVersion(basename($relativePath)),
            ];
        }

        usort($files, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return response()->json([
            'directory' => $this->baseDir,
            'files' => $files,
            'latest' => [
                'android' => $this->latestFor($files, ['apk']),
                'windows' => $this->latestFor($files, ['exe', 'msi', 'zip']),
            ],
        ]);
    }

    protected function latestFor(array $files, array $extensions): ?array
    {
        $candidates = array_values(array_filter($files, fn ($f) => in_array($f['extension'], $extensions, true)));
        if (empty($candidates)) {
            return null;
        }

        usort($candidates, function ($a, $b) {
            if ($a['version'] && $b['version']) {
                $cmp = version_compare($b['version'], $a['version']);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }
            if ($a['version'] && ! $b['version']) {
                return -1;
            }
            if (! $a['version'] && $b['version']) {
                return 1;
            }

            return $b['modified'] <=> $a['modified'];
        });

        return $candidates[0];
    }

    protected function extractVersion(string $name): ?string
    {
        if (preg_match('/(\d+\.\d+\.\d+)/', $name, $matches)) {
            return $matches[1];
        }

        return null;
    }
}