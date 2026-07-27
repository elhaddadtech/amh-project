<?php

namespace App\Support\GoogleDrive;

use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Uraymr\GoogleDrive\Helpers\PathResolver;

class SharedDrivePathResolver extends PathResolver
{
    public function __construct(
        protected Drive $service,
        protected string $rootFolderId = 'root'
    ) {
        parent::__construct($service, $rootFolderId);
    }

    public function findFileByPath(string $path): ?DriveFile
    {
        $segments = array_filter(explode('/', trim($path, '/')));
        $parentId = $this->rootFolderId;

        foreach ($segments as $segment) {
            $response = $this->service->files->listFiles($this->withSharedDriveList([
                'q' => sprintf(
                    "name = '%s' and '%s' in parents and trashed = false",
                    addslashes($segment),
                    $parentId
                ),
                'fields' => 'files(id, name, mimeType, size, modifiedTime, parents)',
                'pageSize' => 1,
            ]));

            $file = $response->getFiles()[0] ?? null;
            if (! $file) {
                return null;
            }

            $parentId = $file->id;
        }

        return $file;
    }

    public function resolveParentId(string $path, bool $createIfMissing = true): string
    {
        $directoryPath = trim(dirname($path), '/');
        if ($directoryPath === '' || $directoryPath === '.') {
            return $this->rootFolderId;
        }

        $segments = explode('/', $directoryPath);
        $parentId = $this->rootFolderId;

        foreach ($segments as $segment) {
            $response = $this->service->files->listFiles($this->withSharedDriveList([
                'q' => sprintf(
                    "name = '%s' and '%s' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
                    addslashes($segment),
                    $parentId
                ),
                'fields' => 'files(id)',
                'pageSize' => 1,
            ]));

            $folder = $response->getFiles()[0] ?? null;

            if (! $folder && $createIfMissing) {
                $folder = $this->service->files->create(new DriveFile([
                    'name' => $segment,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => [$parentId],
                ]), $this->withSharedDrive());
            }

            if (! $folder) {
                throw new \RuntimeException("Folder '{$segment}' not found and auto-create disabled.");
            }

            $parentId = $folder->id;
        }

        return $parentId;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function withSharedDrive(array $params = []): array
    {
        return $params + [
            'supportsAllDrives' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function withSharedDriveList(array $params = []): array
    {
        return $this->withSharedDrive($params) + [
            'includeItemsFromAllDrives' => true,
        ];
    }
}
