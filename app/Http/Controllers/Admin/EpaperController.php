<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadEpaperRequest;
use App\Models\Admin;
use App\Models\EpaperEdition;
use App\Models\EpaperFile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EpaperController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('epaper.manage'), 403);

        $editions = EpaperEdition::query()
            ->with('files')
            ->latest('edition_date')
            ->latest('id')
            ->paginate(15);

        return view('admin.epaper.index', compact('editions'));
    }

    public function store(UploadEpaperRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedFile = $request->file('file');

        if (! $uploadedFile instanceof UploadedFile) {
            throw new RuntimeException('The validated e-paper PDF is unavailable.');
        }

        $filePath = $uploadedFile->storeAs('epaper', Str::uuid().'.pdf', 'local');

        if (! is_string($filePath)) {
            throw new RuntimeException('Unable to store the private e-paper PDF.');
        }

        try {
            DB::transaction(function () use ($validated, $uploadedFile, $filePath): void {
                $edition = EpaperEdition::create([
                    'title' => $validated['title'],
                    'slug' => $this->uniqueSlug($validated['title']),
                    'edition_name' => $validated['edition_name'] ?? null,
                    'edition_date' => $validated['edition_date'],
                    'region' => $validated['region'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => 'draft',
                ]);

                $edition->files()->create([
                    'original_filename' => Str::limit(
                        basename(str_replace('\\', '/', $uploadedFile->getClientOriginalName())),
                        255,
                        '',
                    ),
                    'disk' => 'local',
                    'path' => $filePath,
                    'mime_type' => $uploadedFile->getMimeType() ?: 'application/pdf',
                    'file_size' => (int) $uploadedFile->getSize(),
                    'type' => 'pdf',
                    'status' => 'uploaded',
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($filePath);

            throw $exception;
        }

        return redirect()
            ->route('admin.epaper.index')
            ->with('status', 'E-paper PDF uploaded as a draft edition.');
    }

    public function publish(EpaperEdition $edition): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('epaper.manage'), 403);
        $pdf = $edition->files()->where('type', 'pdf')->first();
        abort_unless(
            $pdf instanceof EpaperFile && Storage::disk($pdf->disk)->exists($pdf->path),
            422,
        );

        $edition->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return redirect()
            ->route('admin.epaper.index')
            ->with('status', 'E-paper edition published on the public site.');
    }

    public function download(EpaperFile $file): StreamedResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('epaper.manage'), 403);
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_filename);
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: (string) Str::uuid();
        $slug = $baseSlug;
        $suffix = 2;

        while (EpaperEdition::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
