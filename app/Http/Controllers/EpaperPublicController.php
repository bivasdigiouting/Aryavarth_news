<?php

namespace App\Http\Controllers;

use App\Models\EpaperEdition;
use App\Models\EpaperFile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EpaperPublicController extends Controller
{
    public function index(): View
    {
        $editions = EpaperEdition::published()
            ->whereHas('files', fn (Builder $query): Builder => $query->where('type', 'pdf'))
            ->with(['files' => fn (HasMany $query): HasMany => $query->where('type', 'pdf')])
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('epaper.index', compact('editions'));
    }

    public function show(EpaperEdition $edition): View
    {
        abort_unless($edition->isPublished(), 404);

        $this->pdfFile($edition);

        return view('epaper.show', compact('edition'));
    }

    public function preview(EpaperEdition $edition): StreamedResponse
    {
        abort_unless($edition->isPublished(), 404);

        $pdf = $this->pdfFile($edition);
        $filename = Str::slug($edition->title) ?: 'epaper';

        return Storage::disk($pdf->disk)->response(
            $pdf->path,
            $filename.'.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function download(EpaperEdition $edition): StreamedResponse
    {
        abort_unless($edition->isPublished() && $edition->allow_pdf_download, 404);

        $pdf = $this->pdfFile($edition);

        return Storage::disk($pdf->disk)->download($pdf->path, $pdf->original_filename);
    }

    private function pdfFile(EpaperEdition $edition): EpaperFile
    {
        $pdf = $edition->files()->where('type', 'pdf')->firstOrFail();
        abort_unless(Storage::disk($pdf->disk)->exists($pdf->path), 404);

        return $pdf;
    }
}
