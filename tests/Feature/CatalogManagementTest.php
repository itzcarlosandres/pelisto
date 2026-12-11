<?php

namespace Tests\Feature;

use App\Filament\Resources\Genres\Pages\CreateGenre;
use App\Filament\Resources\Genres\Pages\EditGenre;
use App\Filament\Resources\Genres\Pages\ListGenres;
use App\Filament\Resources\Qualities\Pages\CreateQuality;
use App\Filament\Resources\Qualities\Pages\EditQuality;
use App\Filament\Resources\Qualities\Pages\ListQualities;
use App\Models\Genre;
use App\Models\Quality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_view_genres_list_with_badges(): void
    {
        Genre::create([
            'name' => 'Ciencia Ficción',
            'slug' => 'ciencia-ficcion',
            'badge_color' => 'purple',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListGenres::class)
            ->assertSuccessful()
            ->assertSee('Ciencia Ficción');
    }

    public function test_admin_can_create_genre_with_custom_badge_color(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateGenre::class)
            ->fillForm([
                'name' => 'Animación Japonesa',
                'slug' => 'animacion-japonesa',
                'badge_color' => 'rose',
                'description' => 'Películas de anime y animación.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('genres', [
            'name' => 'Animación Japonesa',
            'slug' => 'animacion-japonesa',
            'badge_color' => 'rose',
        ]);
    }

    public function test_admin_can_edit_genre(): void
    {
        $genre = Genre::create([
            'name' => 'Terror',
            'slug' => 'terror',
            'badge_color' => 'danger',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(EditGenre::class, ['record' => $genre->id])
            ->assertSee('Vista Previa en Vivo')
            ->assertSee('Insignia Oficial')
            ->fillForm([
                'name' => 'Terror / Suspenso',
                'badge_color' => 'warning',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => 'Terror / Suspenso',
            'badge_color' => 'warning',
        ]);
    }

    public function test_admin_can_view_qualities_list(): void
    {
        Quality::create([
            'name' => '2160p 4K HDR',
            'slug' => '2160p-4k-hdr',
            'badge_color' => 'warning',
            'resolution' => '3840x2160',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListQualities::class)
            ->assertSuccessful()
            ->assertSee('2160p 4K HDR');
    }

    public function test_admin_can_create_quality_with_badge(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateQuality::class)
            ->fillForm([
                'name' => 'IMAX Enhanced',
                'slug' => 'imax-enhanced',
                'badge_color' => 'purple',
                'resolution' => '3840x2160',
                'sort_order' => 5,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('qualities', [
            'name' => 'IMAX Enhanced',
            'slug' => 'imax-enhanced',
            'badge_color' => 'purple',
        ]);
    }

    public function test_admin_can_edit_quality(): void
    {
        $quality = Quality::create([
            'name' => '1080p Web',
            'slug' => '1080p-web',
            'badge_color' => 'info',
            'resolution' => '1920x1080',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(EditQuality::class, ['record' => $quality->id])
            ->assertSee('Vista Previa del Formato')
            ->assertSee('Badge Oficial')
            ->fillForm([
                'badge_color' => 'success',
                'resolution' => '1920x1080 FHD',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('qualities', [
            'id' => $quality->id,
            'badge_color' => 'success',
            'resolution' => '1920x1080 FHD',
        ]);
    }
}
