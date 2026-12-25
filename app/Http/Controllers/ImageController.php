<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\Page;
use App\Support\Thumbnailer;
use Symfony\Component\HttpFoundation\Response;

class ImageController extends Controller
{
    public function show()
    {
        $pages = Page::withCount('products')->orderBy('title')->get();

        return view('images.index', ['pages' => $pages]);
    }

    public function folder(Page $page)
    {
        $images = Product::where('page_id', $page->id)->latest()->paginate(24);

        return view('images.folder', [
            'page' => $page,
            'images' => $images,
        ]);
    }

    public function create(?Page $page = null)
    {
        $pages = Page::orderBy('title')->get();

        return view('images.create', [
            'pages' => $pages,
            'selectedPage' => $page,
        ]);
    }

    public function store(Request $request, Thumbnailer $thumbnailer)
    {
        $request->validate([
            'page_id' => 'required|integer|exists:pages,id',
            'image' => 'required|array|min:1',
            'image.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:25600',
        ]);

        foreach ($request->image as $image) {
            $imagePath = $image->store('page-content');

            // De disk gooit geen exception als opslaan mislukt, maar geeft false terug.
            if (! $imagePath) {
                throw ValidationException::withMessages([
                    'image' => "{$image->getClientOriginalName()} kon niet worden opgeslagen. Probeer het opnieuw.",
                ]);
            }

            $product = new Product();
            $product->page_id = $request->page_id;
            $product->image = $imagePath;
            $product->thumbnail = $thumbnailer->make($imagePath, $image->getRealPath());
            $product->save();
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

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'selected_images' => 'required|array',
            'selected_images.*' => 'integer|exists:products,id',
            'page_id' => 'nullable|integer|exists:pages,id',
        ]);

        $imagesQuery = Product::whereIn('id', $request->selected_images);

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

        return redirect()->route('images.show')->with('success', "Geselecteerde foto's verwijderd.");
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
        $headers = ['Cache-Control' => 'private, no-cache'];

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
