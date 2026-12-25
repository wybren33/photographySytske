<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Support\Thumbnailer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function album(): Page
{
    return Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => Hash::make('geheim123')]);
}

test('elke pagina heeft beveiligingsheaders, ook een foutpagina', function (string $url) {
    $response = $this->get($url)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'same-origin');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'none'")
        ->not->toContain("script-src 'self' 'unsafe-inline'");
})->with(['/', '/login', '/bestaat-niet']);

test('geen pagina gebruikt scripts die de browser door de headers blokkeert', function () {
    $page = album();
    Storage::fake();
    $this->actingAs(User::factory()->create())
        ->post('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('foto.jpg')]]);

    $urls = ['/', '/voorbeeldcollectie', '/dashboard', '/profile', '/pages/create', "/images/page/{$page->id}", "/pages/{$page->id}/edit", "/pages/{$page->id}/share", "/page/{$page->id}"];

    foreach ($urls as $url) {
        $response = $this->get($url)->assertOk();
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $nonce);
        preg_match_all('/<script(?![^>]*ld\+json)[^>]*>/', $response->getContent(), $scripts);

        foreach ($scripts[0] as $script) {
            expect($script)->toContain('nonce="'.$nonce[1].'"');
        }
        expect($response->getContent())->not->toMatch('/<[^>]+\son(click|change|submit|load|input)=/');
    }
});

test('HSTS staat alleen aan in productie via https', function () {
    $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

    $this->app['env'] = 'production';
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
});

test('openbare pagina\'s zetten geen cookies', function (string $url) {
    expect($this->get($url)->headers->getCookies())->toBe([]);
})->with(['/', '/voorbeeldcollectie', '/sitemap.xml', '/robots.txt']);

test('wachtwoord vergeten verraadt niet welk e-mailadres een account heeft', function () {
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
    $known = session('status');
    $this->post('/forgot-password', ['email' => 'onbekend@example.com'])->assertSessionHasNoErrors();

    expect(session('status'))->toBe($known);
});

test('een nieuw wachtwoord logt andere apparaten uit', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/dashboard')->assertOk();

    // Alsof het wachtwoord op een ander apparaat is gewijzigd.
    User::find($user->id)->update(['password' => 'een-heel-nieuw-wachtwoord']);
    $this->app['auth']->forgetGuards();

    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('zelf het wachtwoord wijzigen houdt je op dit apparaat ingelogd', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->put('/password', [
        'current_password' => 'password',
        'password' => 'nieuw-wachtwoord',
        'password_confirmation' => 'nieuw-wachtwoord',
    ])->assertSessionHasNoErrors();
    $this->app['auth']->forgetGuards();

    $this->get('/dashboard')->assertOk();
});

test('een beheerderswachtwoord heeft minimaal 12 tekens', function () {
    $this->actingAs(User::factory()->create())->put('/password', [
        'current_password' => 'password',
        'password' => 'kort1234',
        'password_confirmation' => 'kort1234',
    ])->assertSessionHasErrorsIn('updatePassword', 'password');
});

test('de galerij kent de maten van elke foto, ook na de migratie', function () {
    Storage::fake();
    $page = album();
    $this->actingAs(User::factory()->create())
        ->post('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('foto.jpg', 3000, 2000)]]);

    $this->get(route('template.show', $page))->assertSee('width="1200" height="800"', false);

    $migration = require database_path('migrations/2026_12_25_190000_add_dimensions_to_products_table.php');
    $migration->down();
    $migration->up();

    expect(Product::first())->width->toBe(1200)->height->toBe(800);
});

test('een bekende foto wordt niet opnieuw uit de opslag gehaald', function () {
    Storage::fake();
    $page = album();
    $this->actingAs(User::factory()->create())
        ->post('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('foto.jpg')]]);
    $url = route('media.thumb', Product::first());
    $etag = $this->get($url)->assertOk()->headers->get('ETag');

    Storage::shouldReceive('disk')->never();
    $this->withHeader('If-None-Match', $etag)->get($url)->assertStatus(304);
});

test('thumbnails opnieuw maken geeft browsers de nieuwe versie', function () {
    Storage::fake();
    $page = album();
    $this->actingAs(User::factory()->create())
        ->post('/images', ['page_id' => $page->id, 'image' => [UploadedFile::fake()->image('foto.jpg')]]);
    $url = route('media.thumb', Product::first());
    $etag = $this->get($url)->headers->get('ETag');

    $this->travel(1)->minutes();
    $this->artisan('media:thumbnails --force')->assertSuccessful();

    $this->withHeader('If-None-Match', $etag)->get($url)->assertOk();
});

test('een staande cameraopname wordt rechtop verkleind', function () {
    Storage::fake();
    ob_start();
    imagejpeg(imagecreatetruecolor(300, 200));
    $jpeg = ob_get_clean();
    // Kleinste EXIF-blok met alleen Orientation = 6 (een kwartslag draaien).
    $tiff = "MM\0\x2a\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
    $exif = "\xff\xe1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff;
    Storage::put('page-content/staand.jpg', substr($jpeg, 0, 2).$exif.substr($jpeg, 2));

    expect(app(Thumbnailer::class)->make('page-content/staand.jpg'))->toMatchArray(['width' => 200, 'height' => 300]);
});
