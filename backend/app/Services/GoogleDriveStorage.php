<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class GoogleDriveStorage
{
    private Drive $drive;

    public function __construct()
    {
        if (!config('google_drive.enabled')) {
            throw new RuntimeException('Google Drive belum diaktifkan.');
        }

        $credentials = config('google_drive.credentials');

        if (!$credentials || !is_file($credentials)) {
            throw new RuntimeException('File kredensial Google Drive tidak ditemukan.');
        }

        $client = new Client();
        $client->setAuthConfig($credentials);
        $client->setScopes([config('google_drive.scope')]);
        $client->setSubject(config('google_drive.impersonate'));

        $this->drive = new Drive($client);
    }

    public function upload(UploadedFile $file, string $folderId, ?string $filename = null): array
    {
        $metadata = new DriveFile([
            'name' => $filename ?: $file->getClientOriginalName(),
            'parents' => [$folderId],
        ]);

        $created = $this->drive->files->create($metadata, [
            'data' => file_get_contents($file->getRealPath()),
            'mimeType' => $file->getMimeType() ?: 'application/octet-stream',
            'uploadType' => 'multipart',
            'supportsAllDrives' => true,
            'fields' => 'id,name,mimeType,size',
        ]);

        return [
            'id' => $created->getId(),
            'name' => $created->getName(),
            'mime_type' => $created->getMimeType(),
            'size' => (int) $created->getSize(),
        ];
    }

    public function download(string $fileId): array
    {
        $response = $this->drive->files->get($fileId, [
            'alt' => 'media',
            'supportsAllDrives' => true,
        ]);

        return [
            'stream' => $response->getBody()->getContents(),
        ];
    }

    public function trash(string $fileId): void
    {
        $metadata = new DriveFile([
            'trashed' => true,
        ]);

        $this->drive->files->update($fileId, $metadata, [
            'supportsAllDrives' => true,
        ]);
    }

    public function createFolder(string $name, ?string $parentId = null): string
    {
        $metadata = new DriveFile([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parentId ?: config('google_drive.shared_drive_id')],
        ]);

        $folder = $this->drive->files->create($metadata, [
            'supportsAllDrives' => true,
            'fields' => 'id,name',
        ]);

        return $folder->getId();
    }
}
