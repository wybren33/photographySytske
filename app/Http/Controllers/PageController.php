<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PageController extends Controller
{
    public function index()
    {
        $pages = Page::with('cover')->withCount('products')->latest()->latest('id')->get();

        return view('dashboard', ['pages' => $pages]);
    }

    public function create()
    {
        return view('pages.create');
    }

    public function share(Page $page)
    {
        return view('pages.share', ['page' => $page]);
    }

    public function edit(Page $page)
    {
        return view('pages.edit', ['page' => $page]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
            'password' => 'required|string|min:6|max:72',
        ]);

        $page = new Page();
        $page->title = $request->title;
        $page->content = $request->content;
        $page->password = Hash::make($request->password);
        $page->save();

        return redirect()->route('images.page', $page)->with('success', "Collectie \"{$page->title}\" is aangemaakt. Voeg nu de foto's toe.");
    }

    public function update(Request $request, Page $page)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
            'password' => 'nullable|string|min:6|max:72',
        ]);

        $page->title = $validated['title'];
        $page->content = $validated['content'];

        if (! empty($validated['password'])) {
            $page->password = Hash::make($validated['password']);
        }

        $page->save();

        return redirect()->route('pages.edit', $page)->with('success', 'Collectie bijgewerkt.');
    }

    public function destroy(Page $page)
    {
        // Verwijder ook de fotobestanden, niet alleen de databaseregels.
        Product::deleteWithFiles($page->products);
        $page->delete();

        return redirect()->route('dashboard')->with('success', 'Collectie verwijderd.');
    }
}
