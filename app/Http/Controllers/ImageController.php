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
            $product->forceFill($thumbnail ?? []);
            $product->save();

            return null;
        });
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'delete_all' => 'sometimes|accepted',
            'selected_images' => 'required_without:delete_all|array',
            'selected_images.*' => 'integer',
            'page_id' => 'required_with:delete_all|nullable|integer|exists:pages,id',
        ]);

        // Met delete_all de hele collectie, anders alleen de aangevinkte foto's.
        $imagesQuery = $request->boolean('delete_all')
            ? Product::query()
            : Product::whereIn('id', $request->selected_images);

        if ($request->filled('page_id')) {
            $imagesQuery->where('page_id', $request->page_id);
        }

        Product::deleteWithFiles($imagesQuery->get());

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
        return $this->respondWithImage($product, $product->thumbnail, $product->image);
    }

    /** Stuurt het eerste pad waarvan het bestand bestaat. */
    private function respondWithImage(Product $product, ?string ...$paths): Response
    {
        $page = $product->page;

        abort_unless($page, 404);

        if (! Auth::check() && ! $page->isUnlocked()) {
            return redirect()->route('template.show', $page->id);
        }

        foreach (array_filter($paths) as $path) {
            // Bestanden houden hun naam en inhoud, dus het pad en de laatste wijziging in
            // de database zijn genoeg. Zo hoeft een bekende foto niet langs de opslag.
            $etag = '"'.hash('sha256', $path.'|'.$product->updated_at?->getTimestamp()).'"';

            // Privéfoto's: de browser mag ze bewaren, maar moet elke keer opnieuw langs
            // de toegangscontrole hierboven (een ongewijzigde foto geeft dan een 304).
            $headers = ['Cache-Control' => 'private, no-cache', 'ETag' => $etag];

            if (in_array($etag, request()->getETags(), true)) {
                return response('', 304, $headers);
            }

            if (Storage::disk()->exists($path)) {
                return Storage::response($path, null, $headers);
            }

            if (is_file(public_path($path))) {
                return response()->file(public_path($path), $headers);
            }
        }

        abort(404);
    }
}
