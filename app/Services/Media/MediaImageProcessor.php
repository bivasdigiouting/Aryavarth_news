<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Imagick;
use ImagickException;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class MediaImageProcessor
{
    private const VARIANTS = [
        'thumbnail' => 320,
        'medium' => 768,
        'large' => 1920,
    ];

    public function __construct(private readonly SvgSanitizer $svgSanitizer) {}

    /**
     * @return array{path: string, responsive_paths: array<string, string>, width: int, height: int}
     */
    public function process(UploadedFile $file, string $uuid): array
    {
        abort_unless(extension_loaded('imagick'), 503, 'The PHP Imagick extension is required for media conversion.');

        if (Imagick::queryFormats('WEBP') === []) {
            abort(503, 'The installed ImageMagick runtime does not include WebP support.');
        }

        $image = new Imagick;
        $storedPaths = [];

        try {
            $image->setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 268435456);
            $image->setResourceLimit(Imagick::RESOURCETYPE_MAP, 536870912);

            if (strtolower($file->getClientOriginalExtension()) === 'svg') {
                $image->setResolution(144, 144);
                $image->readImageBlob($this->svgSanitizer->sanitize($file->getContent()));
            } else {
                $image->readImage($file->getRealPath().'[0]');
            }

            $image->setIteratorIndex(0);
            $image->autoOrient();

            $width = $image->getImageWidth();
            $height = $image->getImageHeight();

            if ($width < 1 || $height < 1 || $width > 10000 || $height > 10000 || $width * $height > 40000000) {
                throw ValidationException::withMessages([
                    'image' => 'The uploaded image dimensions exceed the allowed limits.',
                ]);
            }

            $image->stripImage();
            $paths = [];

            foreach (self::VARIANTS as $variant => $maxDimension) {
                $derivative = clone $image;

                if (max($width, $height) > $maxDimension) {
                    $derivative->thumbnailImage($maxDimension, $maxDimension, true, true);
                }

                $derivative->setImageFormat('webp');
                $derivative->setImageCompressionQuality(82);
                $path = "media/{$uuid}/{$variant}.webp";

                if (! Storage::disk('public')->put($path, $derivative->getImageBlob())) {
                    throw new RuntimeException('Unable to write converted media to the public storage disk.');
                }

                $storedPaths[] = $path;
                $paths[$variant] = $path;
                $derivative->clear();
            }

            return [
                'path' => $paths['large'],
                'responsive_paths' => $paths,
                'width' => $width,
                'height' => $height,
            ];
        } catch (ImagickException) {
            Storage::disk('public')->delete($storedPaths);

            throw ValidationException::withMessages([
                'image' => 'ImageMagick could not decode this image. Confirm the required ImageMagick format delegate is installed.',
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        } finally {
            $image->clear();
        }
    }
}
