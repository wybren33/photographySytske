<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('homepage staat op / en /home stuurt door', function () {
    $this->get('/')->assertOk()->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    $this->get('/home')->assertRedirect('/')->assertStatus(301);
});

test('gestructureerde data is geldige JSON', function () {
    $html = $this->get('/')->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    expect(json_decode($matches[1] ?? '', true))->toMatchArray(['@type' => 'ProfessionalService']);
});

test('seeder maakt lokaal het testaccount aan', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post('/login', ['email' => 'test@example.com', 'password' => 'admin'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();
});

test('seeder maakt in productie geen testaccount aan', function () {
    $this->app['env'] = 'production';

    (new DatabaseSeeder)->run();

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('upload maakt een verkleinde thumbnail', function () {
    Storage::fake();
    $page = Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => Hash::make('geheim123')]);

    $this->actingAs(User::factory()->create())
        ->post('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('groot.jpg', 3000, 2000)]])
        ->assertRedirect(route('images.page', $page->id));

    $product = Product::first();
    expect($product->thumbnail)->not->toBeNull();
    Storage::assertExists($product->thumbnail);

    [$width, $height] = getimagesizefromstring(Storage::get($product->thumbnail));
    expect($width)->toBe(1200)->and($height)->toBe(800);
});

test('privéfoto\'s vereisen het wachtwoord', function () {
    Storage::fake();
    Storage::put('page-content/foto.jpg', UploadedFile::fake()->image('foto.jpg')->getContent());
    $page = Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => Hash::make('geheim123')]);
    $product = new Product();
    $product->page_id = $page->id;
    $product->image = 'page-content/foto.jpg';
    $product->save();

    $this->get(route('media.thumb', $product))->assertRedirect(route('template.show', $page->id));

    $this->post(route('template.verify', $page->id), ['password' => 'geheim123']);

    $this->get(route('media.thumb', $product))->assertOk()->assertHeader('Cache-Control', 'no-cache, private');
    $this->get(route('template.show', $page->id))->assertOk()->assertSee(route('media.thumb', $product), false);
});

test('foutmeldingen zijn in het Nederlands', function () {
    User::factory()->create(['email' => 'test@example.com']);

    $this->from('/login')->post('/login', ['email' => 'test@example.com', 'password' => 'fout'])
        ->assertSessionHasErrors(['email' => 'Deze combinatie van e-mailadres en wachtwoord is niet bij ons bekend.']);

    $this->actingAs(User::first())->from('/pages/create')->post('/pages', ['title' => 'x', 'password' => '123'])
        ->assertSessionHasErrors([
            'content' => 'Omschrijving is verplicht.',
            'password' => 'Wachtwoord moet minimaal 6 tekens lang zijn.',
        ]);
});

test('nieuwe collectie gaat direct door naar foto\'s toevoegen', function () {
    $this->actingAs(User::factory()->create())
        ->post('/pages', ['title' => 'Bruiloft', 'content' => 'Mooi', 'password' => 'geheim123'])
        ->assertRedirect(route('images.create.page', Page::first()));
});

test('onbekende pagina toont eigen 404', function () {
    $this->get('/page/999')->assertNotFound()->assertSee('Pagina niet gevonden');
});

test('foto zonder bestand geeft een 404 en is te verwijderen', function () {
    Storage::fake();
    $page = Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => Hash::make('geheim123')]);
    $product = new Product();
    $product->page_id = $page->id;
    $product->save();

    $this->actingAs(User::factory()->create());

    $this->get(route('media.show', $product))->assertNotFound();
    $this->get(route('media.thumb', $product))->assertNotFound();

    $this->post(route('images.bulkDelete'), ['selected_images' => [$product->id], 'page_id' => $page->id])
        ->assertRedirect(route('images.page', $page->id));
    expect(Product::count())->toBe(0);
});

test('mislukte opslag geeft een foutmelding en geen lege foto', function () {
    $page = Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => Hash::make('geheim123')]);
    $disk = Mockery::mock(Storage::fake())->makePartial();
    $disk->shouldReceive('putFileAs')->andReturn(false);
    Storage::set(config('filesystems.default'), $disk);

    $this->actingAs(User::factory()->create())
        ->postJson('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('foto.jpg')]])
        ->assertStatus(422)
        ->assertJsonValidationErrors('image');

    expect(Product::count())->toBe(0);
});

test('vloeiend scrollen is geladen op elke publieke pagina', function () {
    $page = Page::create(['title' => 'Test', 'content' => '', 'password' => Hash::make('geheim')]);

    foreach ([route('home'), route('example.collection'), route('template.show', $page)] as $url) {
        $this->get($url)->assertOk()->assertSee('assets/smooth-scroll', false);
    }

    $this->post(route('template.verify', $page->id), ['password' => 'geheim']);
    $this->get(route('template.show', $page))
        ->assertOk()
        ->assertSee('class="lightbox"', false)
        ->assertSee('assets/smooth-scroll', false);
});
