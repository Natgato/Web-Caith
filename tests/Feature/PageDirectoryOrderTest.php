<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PageDirectoryOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_explore_orders_published_pages_by_number_then_title(): void
    {
        $this->page('Ficha Zeta', 2);
        $this->page('Ficha Beta', 1);
        $this->page('Ficha Alfa', 1);
        $this->page('Ficha Primero', 0);
        $this->page('Ficha Privada', 0)->update(['status' => 'draft']);
        $this->page('Ficha Oculta', 0)->update(['status' => 'hidden']);

        $this->get('/explorar')->assertOk()
            ->assertSeeInOrder(['Ficha Primero', 'Ficha Alfa', 'Ficha Beta', 'Ficha Zeta'])
            ->assertDontSee('Ficha Privada')->assertDontSee('Ficha Oculta');
    }

    public function test_changing_order_in_admin_moves_the_page_in_explore(): void
    {
        $first = $this->page('Ficha Anterior', 1);
        $moved = $this->page('Ficha Movida', 5);
        $this->get('/explorar')->assertOk()->assertSeeInOrder([$first->title, $moved->title]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put('/admin/contenidos/paginas/'.$moved->id, [
                'title' => $moved->title, 'slug' => $moved->slug,
                'body' => $moved->body, 'source' => $moved->source,
                'status' => 'published', 'publication_reviewed' => 1,
                'is_provisional' => 0, 'sort_order' => 0,
            ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(0, (int) $moved->fresh()->sort_order);
        $this->get('/explorar')->assertOk()->assertSeeInOrder([$moved->title, $first->title]);
    }

    private function page(string $title, int $order): Page
    {
        $page = new Page;
        $page->forceFill([
            'title' => $title, 'slug' => Str::slug($title),
            'body' => 'Contenido ficticio para comprobar la posición de las páginas.',
            'source' => 'Prueba automatizada con datos ficticios.',
            'sort_order' => $order, 'is_provisional' => false,
            'status' => 'published', 'reviewed_at' => now(), 'published_at' => now(),
        ])->save();

        return $page;
    }
}
