<?php

namespace App\Support\GoogleDrive;

use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;
use Throwable;
use Uraymr\GoogleDrive\Adapters\GoogleDriveAdapter;

class SharedDriveAdapter extends GoogleDriveAdapter
{
    public function __construct(Drive $service, string $rootFolderId = 'root')
    {
        parent::__construct($service, $rootFolderId);
        $this->pathResolver = new SharedDrivePathResolver($service, $rootFolderId);
    }

    public function write(string $path, string $contents, Config $config): void
    {
        try {
            $path = $this->pathResolver->normalizePath($path);
            $parentId = $this->pathResolver->resolveParentId($path);

            $fileMetadata = new DriveFile([
                'name' => basename($path),
                'parents' => [$parentId],
            ]);

            $this->service->files->create($fileMetadata, $this->sharedPathResolver()->withSharedDrive([
                'data' => $contents,
                'mimeType' => 'application/octet-stream',
                'uploadType' => 'media',
            ]));
        } catch (Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function delete(string $path): void
    {
        try {
            $file = $this->findFile($path);
            if (! $file) {
                throw UnableToDeleteFile::atLocation($path);
            }
            $this->service->files->delete($file->id, $this->sharedPathResolver()->withSharedDrive());
        } catch (Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function deleteDirectory(string $path): void
    {
        try {
            foreach ($this->listContents($path, true) as $item) {
                if ($item instanceof FileAttributes) {
                    $this->delete($item->path());
                } elseif ($item instanceof DirectoryAttributes) {
                    $this->deleteDirectory($item->path());
                }
            }

            $folder = $this->findFile($path);
            if ($folder && $folder->mimeType === 'application/vnd.google-apps.folder') {
                $this->service->files->delete($folder->id, $this->sharedPathResolver()->withSharedDrive());
            }
        } catch (Throwable $e) {
            throw UnableToDeleteDirectory::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        try {
            $path = $this->pathResolver->normalizePath($path);
            $parentId = $this->pathResolver->resolveParentId($path);
            $metadata = new DriveFile([
                'name' => basename($path),
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentId],
            ]);
            $this->service->files->create($metadata, $this->sharedPathResolver()->withSharedDrive());
        } catch (Throwable $e) {
            throw UnableToCreateDirectory::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $file = $this->findFile($source);
            if (! $file) {
                throw UnableToCopyFile::fromLocationTo($source, $destination);
            }

            $copied = new DriveFile(['name' => basename($destination)]);
            $this->service->files->copy($file->id, $copied, $this->sharedPathResolver()->withSharedDrive());
        } catch (Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $file = $this->findFile($source);
            if (! $file) {
                throw UnableToMoveFile::fromLocationTo($source, $destination);
            }

            $newParentId = $this->pathResolver->resolveParentId($destination);
            $previousParents = implode(',', $file->parents ?? []);

            $this->service->files->update($file->id, new DriveFile([
                'name' => basename($destination),
            ]), $this->sharedPathResolver()->withSharedDrive([
                'addParents' => $newParentId,
                'removeParents' => $previousParents,
            ]));
        } catch (Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $parentId = $path === '/' ? $this->rootFolderId : $this->findFile($path)?->id ?? $this->rootFolderId;
        $pageToken = null;

        do {
            $params = $this->sharedPathResolver()->withSharedDriveList([
                'q' => sprintf("'%s' in parents and trashed = false", $parentId),
                'fields' => 'nextPageToken, files(id, name, mimeType, size, modifiedTime, parents)',
            ]);

            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }

            $files = $this->service->files->listFiles($params);

            foreach ($files->getFiles() as $file) {
                $isDir = $file->mimeType === 'application/vnd.google-apps.folder';
                $currentPath = trim($path, '/');
                $fullPath = $currentPath === '' ? $file->name : $currentPath.'/'.$file->name;

                if ($isDir) {
                    yield new DirectoryAttributes($fullPath);
                    if ($deep) {
                        yield from $this->listContents($fullPath, true);
                    }
                } else {
                    yield new FileAttributes(
                        $fullPath,
                        (int) ($file->size ?? 0),
                        Visibility::PUBLIC,
                        strtotime($file->modifiedTime)
                    );
                }
            }

            $pageToken = $files->getNextPageToken();
        } while ($pageToken !== null);
    }

    public function read(string $path): string
    {
        try {
            $file = $this->findFile($path);
            if (! $file) {
                throw UnableToReadFile::fromLocation($path);
            }

            $response = $this->service->files->get($file->id, $this->sharedPathResolver()->withSharedDrive(['alt' => 'media']));

            return $response->getBody()->getContents();
        } catch (Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    protected function findFile(string $path): ?DriveFile
    {
        $path = $this->pathResolver->normalizePath($path);

        if (isset($this->cache[$path])) {
            return $this->cache[$path];
        }

        $parentId = $this->pathResolver->resolveParentId($path, false);
        $fileName = basename($path);

        $response = $this->service->files->listFiles($this->sharedPathResolver()->withSharedDriveList([
            'q' => sprintf("name = '%s' and '%s' in parents and trashed = false", addslashes($fileName), $parentId),
            'fields' => 'files(id, name, mimeType, size, modifiedTime, parents)',
        ]));

        return $this->cache[$path] = $response->getFiles()[0] ?? null;
    }

    private function sharedPathResolver(): SharedDrivePathResolver
    {
        if (! $this->pathResolver instanceof SharedDrivePathResolver) {
            $this->pathResolver = new SharedDrivePathResolver($this->service, $this->rootFolderId);
        }

        return $this->pathResolver;
    }
}
