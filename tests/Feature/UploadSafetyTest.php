<?php

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->actingAs(User::factory()->create());
    $this->album = Page::create(['title' => 'Bruiloft', 'content' => 'Test', 'password' => 'geheim123']);
});

/** Echte afbeelding met een eigen kleur, zodat elke kleur een ander bestand geeft. */
function fotoInhoud(int $red = 200, string $type = 'jpeg'): string
{
    $image = imagecreatetruecolor(40, 30);
    imagefill($image, 0, 0, imagecolorallocate($image, $red, 80, 40));
    ob_start();
    "image{$type}"($image);

    return ob_get_clean();
}

/**
 * Een echt bestand op schijf. UploadedFile::fake() raadt het type uit de naam,
 * en dan zou de controle op de werkelijke inhoud niet getest worden.
 */
function bestand(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function uploadNaar(Page $page, UploadedFile ...$files)
{
    return test()->postJson('/images', ['page_id' => $page->id, 'image' => $files]);
}

test('dezelfde foto kan niet twee keer in een collectie, ook niet onder een andere naam', function () {
    uploadNaar($this->album, bestand('a.jpg', fotoInhoud()))->assertOk();

    uploadNaar($this->album, bestand('kopie.jpg', fotoInhoud()))
        ->assertStatus(422)
        ->assertJsonPath('errors.image.0', 'staat al in deze collectie.');

    expect(Product::count())->toBe(1)
        ->and(Storage::files('page-content'))->toHaveCount(1);
});

test('dezelfde foto mag wel in een andere collectie', function () {
    $other = Page::create(['title' => 'Ander', 'content' => 'Test', 'password' => 'geheim123']);

    uploadNaar($this->album, bestand('a.jpg', fotoInhoud()))->assertOk();
    uploadNaar($other, bestand('a.jpg', fotoInhoud()))->assertOk();
});

test('een verwijderde foto mag opnieuw worden toegevoegd', function () {
    uploadNaar($this->album, bestand('a.jpg', fotoInhoud()))->assertOk();
    $this->post(route('images.bulkDelete'), ['selected_images' => [Product::first()->id]]);

    uploadNaar($this->album, bestand('a.jpg', fotoInhoud()))->assertOk();
});

test('een dubbele foto houdt de rest van de upload niet tegen', function () {
    $this->from(route('images.page', $this->album))
        ->followingRedirects()
        ->post('/images', ['page_id' => $this->album->id, 'image' => [
            bestand('a.jpg', fotoInhoud(10)),
            bestand('b.jpg', fotoInhoud(10)),
            bestand('c.jpg', fotoInhoud(250)),
            bestand('d.jpg', fotoInhoud(250)),
        ]])
        ->assertSee('b.jpg: staat al in deze collectie.')
        ->assertSee('d.jpg: staat al in deze collectie.');

    expect(Product::count())->toBe(2);
});

test('de migratie herkent foto\'s die er al stonden', function () {
    $migration = require database_path('migrations/2026_12_25_170000_add_image_hash_to_products_table.php');
    $migration->down();
    expect(Schema::hasColumn('products', 'image_hash'))->toBeFalse();

    Storage::put('page-content/oud.jpg', fotoInhoud());
    // Oude dubbele foto's en ontbrekende bestanden mogen de migratie niet laten stuklopen.
    foreach (['page-content/oud.jpg', 'page-content/oud.jpg', 'page-content/weg.jpg'] as $path) {
        $product = new Product();
        $product->page_id = $this->album->id;
        $product->image = $path;
        $product->save();
    }

    $migration->up();

    uploadNaar($this->album, bestand('nieuw.jpg', fotoInhoud()))->assertStatus(422);
    uploadNaar($this->album, bestand('anders.jpg', fotoInhoud(10)))->assertOk();
});

test('gewone foto\'s worden geaccepteerd', function (string $name, string $type) {
    uploadNaar($this->album, bestand($name, fotoInhoud(200, $type)))->assertOk();
})->with([['a.jpg', 'jpeg'], ['A.JPEG', 'jpeg'], ['a.png', 'png'], ['a.gif', 'gif']]);

test('schadelijke of onechte bestanden worden geweigerd', function (string $name, Closure $content) {
    uploadNaar($this->album, bestand($name, $content()))->assertStatus(422);

    expect(Product::count())->toBe(0)->and(Storage::allFiles())->toBe([]);
})->with([
    'php-script' => ['shell.php', fn () => '<?php system($_GET["c"]);'],
    'php-script met foto-extensie' => ['foto.jpg', fn () => '<?php system($_GET["c"]);'],
    'windows-programma met foto-extensie' => ['foto.jpg', fn () => "MZ\x90\x00".str_repeat("\0", 200)],
    'svg met script' => ['foto.svg', fn () => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'html met foto-extensie' => ['foto.png', fn () => '<html><script>alert(1)</script></html>'],
    'echte foto met programma-extensie' => ['foto.exe', fn () => fotoInhoud()],
    'echte foto met php-code erachter' => ['foto.jpg', fn () => fotoInhoud().'<?php system($_GET["c"]);'],
    'echte gif met script erachter' => ['foto.gif', fn () => fotoInhoud(200, 'gif').'<SCRIPT>alert(1)</SCRIPT>'],
    'alleen het begin van een png' => ['foto.png', fn () => substr(fotoInhoud(200, 'png'), 0, 40)],
]);

test('een kleine png die uitpakt tot een reusachtige afbeelding wordt geweigerd', function () {
    // Alleen de afmetingen in de kop aanpassen: breedte en hoogte 50.000 pixels.
    $png = substr_replace(fotoInhoud(200, 'png'), pack('NN', 50000, 50000), 16, 8);
    $png = substr_replace($png, pack('N', crc32(substr($png, 12, 17))), 29, 4);

    $response = uploadNaar($this->album, bestand('bom.png', $png))->assertStatus(422);

    expect($response->json('errors')['image.0'][0])->toContain('megapixel');
});

test('de browser mag een foto nooit als iets anders uitvoeren', function () {
    uploadNaar($this->album, bestand('a.jpg', fotoInhoud()))->assertOk();

    $this->get(route('media.show', Product::first()))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});
