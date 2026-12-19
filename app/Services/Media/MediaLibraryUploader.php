<?php

namespace App\Services\Media;

use App\Models\Admin;
use App\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class MediaLibraryUploader
{
    public function __construct(private MediaImageProcessor $processor) {}

    public function upload(
        UploadedFile $file,
        Admin $admin,
        string $altText,
        ?string $credit = null,
        ?string $creditUrl = null,
    ): Media {
        $uuid = (string) Str::uuid();
        $extension = Str::lower($file->getClientOriginalExtension());
        $originalPath = $file->storeAs('media/originals', "{$uuid}.{$extension}", 'local');

        if (! is_string($originalPath)) {
            throw new RuntimeException('Unable to store the private original image.');
        }

        try {
            $converted = $this->processor->process($file, $uuid);
            $originalFilename = basename(str_replace('\\', '/', $file->getClientOriginalName()));

            return DB::transaction(fn (): Media => Media::create([
                'uuid' => $uuid,
                'original_filename' => Str::limit($originalFilename, 255, ''),
                'disk' => 'public',
                'path' => $converted['path'],
                'mime_type' => 'image/webp',
                'file_size' => (int) $file->getSize(),
                'width' => $converted['width'],
                'height' => $converted['height'],
                'alt_text' => $altText,
                'credit' => $credit,
                'credit_url' => $creditUrl,
                'responsive_paths' => $converted['responsive_paths'],
                'original_disk' => 'local',
                'original_path' => $originalPath,
                'uploaded_by' => $admin->id,
            ]));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($originalPath);

            if (isset($converted['responsive_paths'])) {
                Storage::disk('public')->delete(array_values($converted['responsive_paths']));
            }

            throw $exception;
        }
    }
}
