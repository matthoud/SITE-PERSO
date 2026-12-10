<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentVisibility;
use App\Enums\PortfolioDocumentType;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Documentation;
use App\Models\Media;
use App\Models\PortfolioDocument;
use App\Models\User;
use App\Services\Media\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MediaAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(MediaStorage::PUBLIC_DISK);
        Storage::fake(MediaStorage::PRIVATE_DISK);
    }

    private function pdf(string $name = 'cv.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
    }

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function storedPdf(): Media
    {
        return app(MediaStorage::class)->store($this->pdf(), 'portfolio', null, 'file', private: true);
    }

    public function test_media_routes_are_protected_by_the_server(): void
    {
        $media = $this->storedPdf();
        $doc = Documentation::query()->create(['title' => 'Doc', 'body_md' => '', 'visibility' => Visibility::Public, 'status' => PublicationStatus::Draft]);
        $document = PortfolioDocument::query()->create(['title' => 'CV', 'type' => PortfolioDocumentType::Cv, 'visibility' => DocumentVisibility::Private]);
        $routes = [
            ['get', '/admin/medias'], ['post', '/admin/medias'], ['put', "/admin/medias/{$media->id}"], ['delete', "/admin/medias/{$media->id}"],
            ['post', "/admin/docs/{$doc->id}/fichiers"], ['delete', "/admin/docs/{$doc->id}/fichiers/{$media->id}"],
            ['get', '/admin/portfolio/documents'], ['post', '/admin/portfolio/documents'],
            ['post', "/admin/portfolio/documents/{$document->id}"], ['delete', "/admin/portfolio/documents/{$document->id}"],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->editor()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertModelExists($media);
        $this->assertModelExists($document);
    }

    public function test_images_are_reencoded_to_webp_with_smaller_widths(): void
    {
        $this->actingAs($this->admin())->post('/admin/medias', [
            'files' => [UploadedFile::fake()->image('Photo salle.JPG', 2400, 1600)],
            'folder' => 'salles',
        ])->assertSessionHasNoErrors();

        $media = Media::query()->sole();
        $this->assertSame(MediaStorage::PUBLIC_DISK, $media->disk);
        $this->assertSame('image/webp', $media->mime_type);
        $this->assertStringEndsWith('.webp', $media->path);
        $this->assertStringNotContainsString('Photo', $media->path);
        $this->assertSame('Photo salle.JPG', $media->original_name);
        $this->assertSame([2000, 1333], [$media->width, $media->height]);
        $this->assertSame([480, 960, 1600], array_keys($media->variants ?? []));
        Storage::disk(MediaStorage::PUBLIC_DISK)->assertExists([$media->path, ...array_values($media->variants ?? [])]);
        $this->assertSame('salles', $media->folder);
    }

    public function test_svg_and_disguised_files_are_refused(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/medias', ['files' => [UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]])
            ->assertSessionHasErrors('files.0');
        // Extension acceptée, contenu d'un autre type.
        $this->post('/admin/medias', ['files' => [UploadedFile::fake()->createWithContent('cv.pdf', "MZ\x90\x00\x03 programme")]])
            ->assertSessionHasErrors('files.0');
        $this->post('/admin/medias', ['files' => [UploadedFile::fake()->createWithContent('photo.png', 'pas une image')]])
            ->assertSessionHasErrors('files.0');

        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk(MediaStorage::PUBLIC_DISK)->allFiles());
        $this->assertSame([], Storage::disk(MediaStorage::PRIVATE_DISK)->allFiles());
    }

    public function test_documents_are_private_and_served_only_to_the_admin(): void
    {
        $this->actingAs($this->admin())->post('/admin/medias', ['files' => [$this->pdf()]])->assertSessionHasNoErrors();
        $media = Media::query()->sole();

        $this->assertSame(MediaStorage::PRIVATE_DISK, $media->disk);
        $this->assertFalse(Storage::disk(MediaStorage::PUBLIC_DISK)->exists($media->path));
        $this->get($media->downloadUrl())->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->app['auth']->forgetGuards();
        $this->get($media->downloadUrl())->assertNotFound();
        $this->actingAs(User::factory()->editor()->create())->get($media->downloadUrl())->assertNotFound();
    }

    public function test_portfolio_document_visibility_decides_who_can_download(): void
    {
        $this->actingAs($this->admin())->post('/admin/portfolio/documents', [
            'title' => 'CV', 'type' => 'cv', 'description' => '', 'visibility' => 'private', 'position' => '', 'file' => $this->pdf(),
        ])->assertSessionHasNoErrors();
        $document = PortfolioDocument::query()->sole();
        $file = $document->file;
        $this->assertNotNull($file);
        $this->assertSame(MediaStorage::PRIVATE_DISK, $file->disk);

        $this->app['auth']->forgetGuards();
        $this->get($file->downloadUrl())->assertNotFound();
        $this->get('/portfolio')->assertInertia(fn (Assert $page) => $page->has('documents', 0));

        $document->update(['visibility' => DocumentVisibility::Link]);
        $this->get($file->downloadUrl())->assertNotFound();
        $this->get($file->downloadUrl(signed: true))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/portfolio')->assertInertia(fn (Assert $page) => $page->has('documents', 0));

        $document->update(['visibility' => DocumentVisibility::Public]);
        $this->get($file->downloadUrl())->assertOk();
        $this->get('/portfolio')->assertInertia(fn (Assert $page) => $page
            ->where('documents.0.title', 'CV')
            ->where('documents.0.extension', 'PDF'));
    }

    public function test_replacing_or_deleting_a_portfolio_document_removes_its_file(): void
    {
        $this->actingAs($this->admin())->post('/admin/portfolio/documents', [
            'title' => 'CV', 'type' => 'cv', 'visibility' => 'public', 'file' => $this->pdf(),
        ])->assertSessionHasNoErrors();
        $document = PortfolioDocument::query()->sole();
        $first = $document->file;
        $this->assertNotNull($first);

        $this->post("/admin/portfolio/documents/{$document->id}", [
            'title' => 'CV 2026', 'type' => 'cv', 'visibility' => 'public', 'file' => $this->pdf('cv-2026.pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertModelMissing($first);
        Storage::disk(MediaStorage::PRIVATE_DISK)->assertMissing($first->path);

        $second = $document->refresh()->file;
        $this->assertNotNull($second);
        $this->assertSame('cv-2026.pdf', $second->original_name);

        $this->delete("/admin/portfolio/documents/{$document->id}")->assertRedirect();
        $this->assertModelMissing($second);
        $this->assertSame([], Storage::disk(MediaStorage::PRIVATE_DISK)->allFiles());
    }

    public function test_attachments_follow_the_visibility_of_their_documentation(): void
    {
        $doc = Documentation::query()->create(['title' => 'Proxmox', 'slug' => 'proxmox', 'body_md' => 'Texte', 'visibility' => Visibility::Public, 'status' => PublicationStatus::Published, 'published_at' => now()->subDay()]);
        $this->actingAs($this->admin())->post("/admin/docs/{$doc->id}/fichiers", [
            'files' => [$this->pdf('procedure.pdf'), UploadedFile::fake()->image('schema.png', 800, 600)],
        ])->assertSessionHasNoErrors();

        $attachments = $doc->media()->get();
        $this->assertCount(2, $attachments);
        $this->assertTrue($attachments->every(fn (Media $m): bool => $m->disk === MediaStorage::PRIVATE_DISK));

        $this->app['auth']->forgetGuards();
        foreach ($attachments as $media) {
            $this->get($media->url())->assertOk();
        }
        $this->get($doc->path())->assertInertia(fn (Assert $page) => $page->has('doc.attachments', 2));

        $doc->update(['visibility' => Visibility::Private]);
        foreach ($attachments as $media) {
            $this->get($media->url())->assertNotFound();
        }

        $this->actingAs($this->admin());
        $this->get($attachments[0]->url())->assertOk();
        $this->delete("/admin/docs/{$doc->id}/fichiers/{$attachments[0]->id}")->assertRedirect();
        $this->assertModelMissing($attachments[0]);
        Storage::disk(MediaStorage::PRIVATE_DISK)->assertMissing($attachments[0]->path);
    }

    public function test_a_media_in_use_is_not_deleted(): void
    {
        $media = $this->storedPdf();
        PortfolioDocument::query()->create(['title' => 'CV', 'type' => PortfolioDocumentType::Cv, 'visibility' => DocumentVisibility::Private, 'media_id' => $media->id]);

        $this->actingAs($this->admin());
        $this->delete("/admin/medias/{$media->id}")->assertRedirect();
        $this->assertModelExists($media);

        PortfolioDocument::query()->delete();
        $this->delete("/admin/medias/{$media->id}")->assertRedirect();
        $this->assertModelMissing($media);
        Storage::disk(MediaStorage::PRIVATE_DISK)->assertMissing($media->path);
    }

    public function test_an_image_can_be_described(): void
    {
        $this->actingAs($this->admin())->post('/admin/medias', ['files' => [UploadedFile::fake()->image('salle.png', 300, 200)]]);
        $media = Media::query()->sole();
        $this->assertNull($media->variants);

        $this->put("/admin/medias/{$media->id}", ['alt' => 'Salle réseau du lycée', 'title' => '', 'folder' => 'salles'])->assertSessionHasNoErrors();
        $this->get('/admin/medias?kind=image&folder=salles')->assertInertia(fn (Assert $page) => $page
            ->component('admin/media/index')
            ->where('media.data.0.alt', 'Salle réseau du lycée')
            ->where('folders', ['salles']));

        // Un signed URL ne sert à rien pour une image publique : servie directement.
        $this->assertStringNotContainsString('/fichiers/', $media->url());
        $this->get(URL::signedRoute('files.show', ['media' => $media->id]))->assertNotFound();
    }
}
