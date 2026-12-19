<?php

namespace Tests\Feature;

use App\Models\EpaperEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicEpaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_e_paper_is_listed_readable_and_downloadable(): void
    {
        Storage::fake('local');
        $edition = $this->createEdition('published');

        $this->get(route('epaper.index'))
            ->assertOk()
            ->assertSee($edition->title);

        $this->get(route('epaper.show', $edition))
            ->assertOk()
            ->assertSee($edition->title)
            ->assertSee('The Aryavarth Express');

        $this->get(route('epaper.pdf', $edition))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename='.$edition->slug.'.pdf');

        $this->get(route('epaper.download', $edition))
            ->assertDownload('published-edition.pdf');
    }

    public function test_draft_e_paper_is_not_visible_on_public_routes(): void
    {
        Storage::fake('local');
        $edition = $this->createEdition('draft');

        $this->get(route('epaper.index'))
            ->assertOk()
            ->assertDontSee($edition->title);

        $this->get(route('epaper.show', $edition))->assertNotFound();
        $this->get(route('epaper.pdf', $edition))->assertNotFound();
        $this->get(route('epaper.download', $edition))->assertNotFound();
    }

    public function test_download_is_hidden_when_the_edition_disallows_pdf_downloads(): void
    {
        Storage::fake('local');
        $edition = $this->createEdition('published', false);

        $this->get(route('epaper.show', $edition))
            ->assertOk()
            ->assertDontSee(route('epaper.download', $edition), false);

        $this->get(route('epaper.download', $edition))->assertNotFound();
    }

    private function createEdition(string $status, bool $allowPdfDownload = true): EpaperEdition
    {
        $edition = EpaperEdition::create([
            'title' => 'Published Daily Edition',
            'slug' => 'published-daily-edition',
            'edition_date' => '2026-12-15',
            'status' => $status,
            'published_at' => $status === 'published' ? now()->subMinute() : null,
            'allow_pdf_download' => $allowPdfDownload,
        ]);
        Storage::disk('local')->put('epaper/published-edition.pdf', "%PDF-1.7\nSample PDF content");
        $edition->files()->create([
            'original_filename' => 'published-edition.pdf',
            'disk' => 'local',
            'path' => 'epaper/published-edition.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 28,
            'type' => 'pdf',
            'status' => 'uploaded',
        ]);

        return $edition;
    }
}
