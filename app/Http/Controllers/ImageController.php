<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\Page;
use App\Rules\SafePhoto;
use App\Support\Thumbnailer;
use Symfony\Component\HttpFoundation\Response;

class ImageController extends Controller
{
    public function folder(Page $page)
    {
        $images = Product::where('page_id', $page->id)->orderByDesc('position')->orderByDesc('id')->paginate(24);

        return view('images.folder', [
            'page' => $page,
            'images' => $images,
        ]);
    }

    public function store(Request $request, Thumbnailer $thumbnailer)
    {
        $request->validate([
            'page_id' => 'required|integer|exists:pages,id',
            'image' => 'required|array|min:1',
            'position' => 'nullable|integer|min:0',
            'image.*' => ['bail', 'required', 'image', 'mimes:jpeg,png,jpg,gif', 'extensions:jpg,jpeg,png,gif', 'max:25600', new SafePhoto],
        ]);

        $errors = [];

        // Foto's komen tegelijk binnen, dus de volgorde van opslaan zegt niets.
        // Het uploadscherm stuurt daarom de gekozen volgorde mee.
        $position = $request->integer('position') ?: now()->getTimestampMs() * 1000;

        foreach (array_values($request->file('image')) as $index => $image) {
            $reason = $this->addToCollection((int) $request->page_id, $image, $position + $index, $thumbnailer);

            if ($reason) {
                // Het uploadscherm stuurt foto's één voor één en zet de naam er zelf voor.
                $errors[] = $request->expectsJson() ? $reason : "{$image->getClientOriginalName()}: {$reason}";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['image' => $errors]);
        }

        $redirectUrl = route('images.page', $request->page_id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', "Foto's geüpload.");
    }

    /** Geeft null als de foto is toegevoegd, anders de reden waarom niet. */
    private function addToCollection(int $pageId, UploadedFile $image, int $position, Thumbnailer $thumbnailer): ?string
    {
        $hash = hash_file('sha256', $image->getRealPath());

        // Het slot voorkomt dat twee gelijktijdige uploads allebei 'nog niet aanwezig' zien.
        return Cache::lock("upload:{$pageId}:{$hash}", 60)->block(30, function () use ($pageId, $hash, $image, $position, $thumbnailer) {
            if (Product::where('page_id', $pageId)->where('image_hash', $hash)->exists()) {
                return 'staat al in deze collectie.';
            }

            $imagePath = $image->store('page-content');

            // De disk gooit geen exception als opslaan mislukt, maar geeft false terug.
            if (! $imagePath) {
                return 'kon niet worden opgeslagen. Probeer het opnieuw.';
            }

            $thumbnail = $thumbnailer->make($imagePath, $image->getRealPath());

            // Lukt verkleinen niet terwijl GD er wel is, dan is het geen leesbare foto.
            if (! $thumbnail && function_exists('imagecreatefromstring')) {
                Storage::disk()->delete($imagePath);

                return 'kan niet als foto worden gelezen. Mogelijk is het bestand beschadigd.';
            }

            $product = new Product();
            $product->page_id = $pageId;
            $product->position = $position;
            $product->image = $imagePath;
            $product->image_hash = $hash;
            $product->thumbnail = $thumbnail;
            $product->save();

            return null;
        });
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'delete_all' => 'sometimes|accepted',
            'selected_images' => 'required_without:delete_all|array',
            'selected_images.*' => 'integer|exists:products,id',
            'page_id' => 'required_with:delete_all|nullable|integer|exists:pages,id',
        ]);

        // Met delete_all de hele collectie, anders alleen de aangevinkte foto's.
        $imagesQuery = $request->boolean('delete_all')
            ? Product::query()
            : Product::whereIn('id', $request->selected_images);

        if ($request->filled('page_id')) {
            $imagesQuery->where('page_id', $request->page_id);
        }

        $images = $imagesQuery->get();

        foreach ($images as $image) {
            Storage::disk()->delete(array_filter([$image->image, $image->thumbnail]));

            $legacyImagePath = public_path($image->image);
            if (is_file($legacyImagePath)) {
                unlink($legacyImagePath);
            }
            // Delete the product record from the database
            $image->delete();
        }

        if ($request->filled('page_id')) {
            return redirect()->route('images.page', $request->page_id)->with('success', "Geselecteerde foto's verwijderd.");
        }

        return redirect()->route('dashboard')->with('success', "Geselecteerde foto's verwijderd.");
    }

    public function serve(Product $product)
    {
        return $this->respondWithImage($product, $product->image);
    }

    public function serveThumbnail(Product $product)
    {
        $path = $product->thumbnail && Storage::disk()->exists($product->thumbnail)
            ? $product->thumbnail
            : $product->image;

        return $this->respondWithImage($product, $path);
    }

    private function respondWithImage(Product $product, ?string $path): Response
    {
        $page = $product->page;

        abort_unless($page, 404);

        if (! Auth::check() && ! $page->isUnlocked()) {
            return redirect()->route('template.show', $page->id);
        }

        abort_unless($path, 404);

        // Privéfoto's: de browser mag ze bewaren, maar moet elke keer opnieuw langs
        // de toegangscontrole hierboven (een ongewijzigde foto geeft dan een 304).
        // Met nosniff behandelt de browser het bestand nooit als iets anders dan een foto.
        $headers = ['Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff'];

        if (Storage::disk()->exists($path)) {
            $etag = '"'.hash('sha256', $path.'|'.Storage::lastModified($path)).'"';

            if (in_array($etag, request()->getETags(), true)) {
                return response('', 304, $headers + ['ETag' => $etag]);
            }

            return Storage::response($path, null, $headers + ['ETag' => $etag]);
        }

        $legacyImagePath = public_path($path);
        abort_unless(is_file($legacyImagePath), 404);

        return response()->file($legacyImagePath, $headers);
    }
}
