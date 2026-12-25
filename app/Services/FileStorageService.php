<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public function storePrivateDocument(UploadedFile $file, string $directory): array
    {
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $safeName = Str::uuid()->toString() . '.' . strtolower($extension);
        $path = $file->storeAs($directory, $safeName, 'local');

        return [
            'file_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?? 0,
        ];
    }

    public function storePublicMedia(UploadedFile $file, string $directory, ?string $oldPath = null): string
    {
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg';
        $safeName = Str::uuid()->toString() . '.' . strtolower($extension);

        return $file->storeAs($directory, $safeName, 'public');
    }

    public function downloadPrivateDocument(string $path, ?string $downloadName = null): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404, 'Document not found.');

        return Storage::disk('local')->download($path, $downloadName ?: basename($path));
    }
}
