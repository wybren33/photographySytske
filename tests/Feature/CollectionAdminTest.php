<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function maakCollectie(string $titel = 'Bruiloft', int $fotos = 0): Page
{
    $page = Page::create(['title' => $titel, 'content' => 'Test', 'password' => Hash::make('geheim123')]);

    for ($i = 0; $i < $fotos; $i++) {
        $product = new Product();
        $product->page_id = $page->id;
        $product->image = "page-content/{$page->id}-{$i}.jpg";
        $product->save();
    }

    return $page;
}

test('dashboard toont elke collectie met omslagfoto, aantal en klantlink', function () {
    $vol = maakCollectie('Bruiloft', 2);
    $leeg = maakCollectie('Newborn');

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Newborn', '0 foto’s', 'Bruiloft', '2 foto’s'])
        ->assertSee(route('images.page', $leeg), false)
        ->assertSee(route('media.thumb', $vol->products()->oldest('id')->first()), false)
        ->assertSee('data-copy-link="'.route('template.show', $vol).'"', false)
        ->assertDontSee('data-copy-link="'.route('template.show', $leeg).'"', false);
});

test('dashboard zonder collecties wijst naar een nieuwe collectie', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertSee('Nog geen collecties')->assertSee(route('pages.create'), false);
});

test('foto\'s, delen en instellingen verwijzen naar elkaar', function (string $route) {
    $page = maakCollectie();

    $this->actingAs(User::factory()->create())->get(route($route, $page))
        ->assertOk()
        ->assertSee('Bruiloft')
        ->assertSee('href="'.route('images.page', $page).'"', false)
        ->assertSee('href="'.route('pages.share', $page).'"', false)
        ->assertSee('href="'.route('pages.edit', $page).'"', false)
        ->assertSee('data-copy-link="'.route('template.show', $page).'"', false);
})->with(['images.page', 'pages.share', 'pages.edit']);

test('beheerpagina\'s vereisen inloggen', function (string $route) {
    $this->get(route($route, maakCollectie()))->assertRedirect(route('login'));
})->with(['dashboard', 'images.page', 'pages.share', 'pages.edit']);

test('oude adressen sturen door', function () {
    $page = maakCollectie();
    $this->actingAs(User::factory()->create());

    $this->get('/images')->assertRedirect(route('dashboard'));
    $this->get('/images/create')->assertRedirect(route('dashboard'));
    $this->get("/images/page/{$page->id}/create")->assertRedirect(route('images.page', $page));
});

test('instellingen opslaan blijft bij de collectie', function () {
    $page = maakCollectie();

    $this->actingAs(User::factory()->create())
        ->put(route('pages.update', $page), ['title' => 'Nieuwe naam', 'content' => 'Test'])
        ->assertRedirect(route('pages.edit', $page));

    expect($page->fresh()->title)->toBe('Nieuwe naam')
        ->and(Hash::check('geheim123', $page->fresh()->password))->toBeTrue();
});

test('collectie verwijderen wist de foto\'s en gaat naar het overzicht', function () {
    Storage::fake();
    $page = maakCollectie('Bruiloft', 1);
    $pad = $page->products()->first()->image;
    Storage::put($pad, 'foto');

    $this->actingAs(User::factory()->create())->delete(route('pages.destroy', $page))
        ->assertRedirect(route('dashboard'));

    expect(Page::count())->toBe(0);
    Storage::assertMissing($pad);
});

test('beheerder bekijkt een collectie zonder klantwachtwoord, een bezoeker niet', function () {
    $page = maakCollectie();

    $this->get(route('template.show', $page))->assertOk()->assertViewIs('password_entry');
    $this->actingAs(User::factory()->create())->get(route('template.show', $page))
        ->assertOk()->assertViewIs('template.view');
});

test('alle foto\'s op een pagina zijn in één keer te verwijderen, de rest blijft staan', function () {
    Storage::fake();
    $page = maakCollectie('Bruiloft', 30);
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('images.page', $page))->assertSee('Alle 24 foto’s op deze pagina verwijderen');
    $ids = $response->viewData('images')->pluck('id')->all();

    $this->post(route('images.bulkDelete'), ['selected_images' => $ids, 'page_id' => $page->id])
        ->assertRedirect(route('images.page', $page));

    expect($page->products()->count())->toBe(6)
        ->and(Product::whereIn('id', $ids)->count())->toBe(0);
    $this->get(route('images.page', $page))->assertSee('Alle 6 foto’s verwijderen');
});
