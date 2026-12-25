<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake());

function collectie(?string $password = 'geheim123'): Page
{
    return Page::create([
        'title' => 'Bruiloft Jansen',
        'content' => 'Geheime omschrijving',
        'password' => $password === null ? null : Hash::make($password),
    ]);
}

function fotoIn(Page $page): Product
{
    $path = 'page-content/'.uniqid().'.jpg';
    Storage::put($path, UploadedFile::fake()->image('foto.jpg')->getContent());

    $product = new Product();
    $product->page_id = $page->id;
    $product->image = $path;
    $product->thumbnail = $path;
    $product->save();

    return $product;
}

test('zonder wachtwoord is er niets van de collectie te zien', function () {
    $page = collectie();
    $photo = fotoIn($page);

    $this->get(route('template.show', $page->id))
        ->assertOk()
        ->assertSee('Toegang tot je privécollectie')
        ->assertDontSee('Bruiloft Jansen')
        ->assertDontSee('Geheime omschrijving')
        ->assertDontSee('/media/');
    $this->get(route('media.show', $photo))->assertRedirect(route('template.show', $page->id));
    $this->get(route('media.thumb', $photo))->assertRedirect(route('template.show', $page->id));
});

test('een fout wachtwoord geeft geen toegang', function () {
    $page = collectie();
    $photo = fotoIn($page);

    $this->post(route('template.verify', $page->id), ['password' => 'fout'])->assertSessionHasErrors('password');

    $this->get(route('media.show', $photo))->assertRedirect();
});

test('een collectie zonder ingesteld wachtwoord blijft dicht', function () {
    $page = collectie(null);
    $photo = fotoIn($page);

    $this->get(route('template.show', $page->id))->assertOk()->assertDontSee('Bruiloft Jansen');
    $this->get(route('media.show', $photo))->assertRedirect(route('template.show', $page->id));
    $this->get(route('media.thumb', $photo))->assertRedirect(route('template.show', $page->id));
});

test('toegang tot de ene collectie geeft geen toegang tot een andere', function () {
    $own = collectie();
    $other = collectie('anders456');
    $photo = fotoIn($other);

    $this->post(route('template.verify', $own->id), ['password' => 'geheim123']);

    $this->get(route('template.show', $own->id))->assertSee('Bruiloft Jansen');
    $this->get(route('template.show', $other->id))->assertDontSee('Bruiloft Jansen');
    $this->get(route('media.show', $photo))->assertRedirect(route('template.show', $other->id));
});

test('een nieuw wachtwoord trekt eerder gegeven toegang in', function () {
    $page = collectie();
    $photo = fotoIn($page);
    $this->post(route('template.verify', $page->id), ['password' => 'geheim123']);
    $this->get(route('media.show', $photo))->assertOk();

    $page->update(['password' => Hash::make('nieuw-wachtwoord')]);

    $this->get(route('template.show', $page->id))->assertDontSee('Bruiloft Jansen');
    $this->get(route('media.show', $photo))->assertRedirect(route('template.show', $page->id));
});

test('de browser vraagt voor elke foto opnieuw of de bezoeker nog toegang heeft', function () {
    $page = collectie();
    $photo = fotoIn($page);
    $this->post(route('template.verify', $page->id), ['password' => 'geheim123']);

    expect($this->get(route('template.show', $page->id))->headers->get('Cache-Control'))->toContain('no-store');

    $response = $this->get(route('media.show', $photo))->assertOk()->assertHeader('Cache-Control', 'no-cache, private');
    $etag = $response->headers->get('ETag');
    expect($etag)->not->toBeNull();

    // Met toegang hoeft een ongewijzigde foto niet opnieuw gedownload te worden.
    $this->withHeader('If-None-Match', $etag)->get(route('media.show', $photo))->assertStatus(304);

    // Zonder toegang helpt een bekende ETag niet.
    $this->flushSession();
    $this->withHeader('If-None-Match', $etag)->get(route('media.show', $photo))->assertRedirect();
});

test('wachtwoorden raden vanaf wisselende ip-adressen wordt per collectie geblokkeerd', function () {
    $page = collectie();
    $attempt = fn (int $i, string $password, Page $target) => $this
        ->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
        ->post(route('template.verify', $target->id), ['password' => $password]);

    foreach (range(1, 50) as $i) {
        $attempt($i, 'fout', $page)->assertSessionHasErrors('password');
    }

    $attempt(51, 'geheim123', $page)->assertStatus(429);
    $this->get(route('template.show', $page->id))->assertDontSee('Bruiloft Jansen');

    // Andere collecties hebben er geen last van.
    $attempt(52, 'geheim123', collectie())->assertRedirect()->assertSessionHasNoErrors();
});

test('veel gasten met het juiste wachtwoord sluiten elkaar niet buiten', function () {
    $page = collectie();

    foreach (range(1, 60) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.1.{$i}"])
            ->post(route('template.verify', $page->id), ['password' => 'geheim123'])
            ->assertRedirect(route('template.show', $page->id));
    }
});

test('een foto zonder collectie is niet op te vragen', function () {
    $photo = fotoIn(collectie());
    $photo->setRelation('page', null);

    // Een losse foto kan alleen bestaan als de database geen foreign keys afdwingt.
    expect(fn () => app(App\Http\Controllers\ImageController::class)->serve($photo))
        ->toThrow(Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
});

test('de resetlink voor het beheer wijst altijd naar de eigen site', function () {
    Notification::fake();
    config(['app.url' => 'https://sytske.test']);
    $user = User::factory()->create();

    $this->post('http://kwaadaardig.test/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        expect($notification->toMail($user)->actionUrl)->toStartWith('https://sytske.test/reset-password/');

        return true;
    });
});

test('beheerpagina\'s zijn zonder account niet te openen', function () {
    $page = collectie();

    foreach (['/dashboard', '/images', '/images/create', "/images/page/{$page->id}", '/pages/create', "/pages/{$page->id}/edit"] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    $this->put("/pages/{$page->id}", ['title' => 'x', 'content' => 'x', 'password' => 'gekaapt123'])->assertRedirect(route('login'));
    $this->get('/register')->assertNotFound();
});
