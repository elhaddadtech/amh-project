<?php

namespace App\Support\GoogleDrive;

use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDriveService;
use Illuminate\Filesystem\FilesystemAdapter as LaravelFilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;

class GoogleDriveStorage
{
    public static function register(): void
    {
        Storage::extend('google', function ($app, array $config) {
            $client = self::createGoogleClient($config);
            $service = new GoogleDriveService($client);
            $folderId = $config['folder_id'] ?? 'root';
            $rootFolderId = ($folderId === null || $folderId === '' || $folderId === '/') ? 'root' : $folderId;
            $adapter = new SharedDriveAdapter($service, $rootFolderId);
            $operator = new Filesystem($adapter);

            return new LaravelFilesystemAdapter($operator, $adapter, array_merge([
                'visibility' => $config['visibility'] ?? 'private',
            ], $config));
        });
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function createGoogleClient(array $config): GoogleClient
    {
        $client = new GoogleClient();
        $client->setApplicationName($config['app_name'] ?? config('app.name', 'AMH'));
        $client->setScopes(GoogleDriveService::DRIVE);

        if (! empty($config['service_account'])) {
            $credentialsPath = (string) $config['service_account'];
            if (! file_exists($credentialsPath)) {
                throw new \RuntimeException("Service account file not found: {$credentialsPath}");
            }
            $client->setAuthConfig($credentialsPath);

            return $client;
        }

        if (! empty($config['client_id']) && ! empty($config['client_secret']) && ! empty($config['refresh_token'])) {
            $client->setClientId((string) $config['client_id']);
            $client->setClientSecret((string) $config['client_secret']);
            $client->setAccessType('offline');
            $client->setApprovalPrompt('force');

            $accessToken = $client->fetchAccessTokenWithRefreshToken((string) $config['refresh_token']);
            if (isset($accessToken['error'])) {
                throw new \RuntimeException('Failed to fetch access token: '.($accessToken['error_description'] ?? $accessToken['error']));
            }

            $client->setAccessToken($accessToken);
            if ($client->isAccessTokenExpired()) {
                $client->fetchAccessTokenWithRefreshToken((string) $config['refresh_token']);
            }

            return $client;
        }

        throw new \RuntimeException('Google Drive credentials are not properly configured.');
    }
}
