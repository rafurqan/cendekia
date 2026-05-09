<?php

namespace App\Http\Controllers\Ppdb;

use App\Models\PpdbRegistration;
use App\Services\RecordAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationFileController
{
    public function __invoke(
        Request $request,
        PpdbRegistration $registration,
        string $field,
        RecordAccessService $access,
    ): StreamedResponse {
        abort_unless($access->canViewPpdbRegistration($request->user(), $registration), 403);

        $fileMeta = data_get($registration->submitted_data ?? [], $field);
        abort_unless(is_array($fileMeta), 404);

        $path = data_get($fileMeta, 'path');
        abort_unless(filled($path), 404);

        $disk = (string) data_get(
            $fileMeta,
            'disk',
            config('cendekia.storage.ppdb_upload_disk', config('cendekia.storage.document_disk', 'minio')),
        );
        $storage = Storage::disk($disk);

        abort_unless($storage->exists((string) $path), 404);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
        ];

        $mimeType = data_get($fileMeta, 'mime_type');

        if (filled($mimeType)) {
            $headers['Content-Type'] = (string) $mimeType;
        }

        return $storage->response((string) $path, $this->safeFileName($fileMeta, (string) $path), $headers);
    }

    /**
     * @param  array<string, mixed>  $fileMeta
     */
    protected function safeFileName(array $fileMeta, string $path): string
    {
        $name = (string) data_get($fileMeta, 'original_name', basename($path));
        $name = basename(str_replace('\\', '/', $name));

        return trim($name) !== '' ? $name : basename($path);
    }
}
