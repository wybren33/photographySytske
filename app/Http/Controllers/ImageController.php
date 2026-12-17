<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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

        return redirect($redirectUrl)->with('success', 'Images uploaded successfully.');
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
            if (file_exists($legacyImagePath)) {
                unlink($legacyImagePath);
            }
            // Delete the product record from the database
            $image->delete();
        }

        if ($request->filled('page_id')) {
            return redirect()->route('images.page', $request->page_id)->with('success', 'Selected images deleted successfully.');
        }

        return redirect()->route('images.show')->with('success', 'Selected images deleted successfully.');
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

    private function respondWithImage(Product $product, string $path): Response
    {
        $page = $product->page;

        if ($page->password && ! Auth::check() && ! session()->get('page_access_' . $page->id)) {
            return redirect()->route('template.show', $page->id);
        }

        // Privéfoto's: alleen in de browser cachen, niet in gedeelde caches.
        $headers = ['Cache-Control' => 'private, max-age=604800'];

        if (Storage::disk()->exists($path)) {
            return Storage::disk()->response($path, null, $headers);
        }

        $legacyImagePath = public_path($path);
        abort_unless(file_exists($legacyImagePath), 404);

        return response()->file($legacyImagePath, $headers);
    }
}
