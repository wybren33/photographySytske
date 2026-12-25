<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class TemplateController extends Controller
{
    /** Foute pogingen per collectie per uur, ongeacht vanaf welk ip-adres. */
    private const MAX_FAILED_ATTEMPTS = 50;

    public function show($pageId)
    {
        $page = Page::where('id', $pageId)->with(['products' => function ($query) {
            $query->orderBy('position')->orderBy('id');
        }])->firstOrFail();

        // Vraag het wachtwoord, behalve aan een ingelogde beheerder of als het al is ingevuld.
        if (! Auth::check() && ! $page->isUnlocked()) {
            // Redirect to the password entry form
            return view('password_entry', compact('page')); // Ensure you have a 'password_entry' view
        }

        // Niet bewaren in de browser, ook niet voor de terugknop.
        return response()->view('template.view', compact('page'))->header('Cache-Control', 'no-store, private');
    }

    public function verifyPassword(Request $request, $pageId)
    {
        $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        $page = Page::findOrFail($pageId);

        // Eerst tellen, dan pas controleren: zo tellen gelijktijdige pogingen ook mee.
        $limiterKey = 'collection-password:'.$page->id;
        abort_if(RateLimiter::hit($limiterKey, 3600) > self::MAX_FAILED_ATTEMPTS, 429);

        if ($page->password && Hash::check($request->password, $page->password)) {
            // Alleen foute pogingen tellen, zodat veel gasten elkaar niet buitensluiten.
            RateLimiter::decrement($limiterKey, 3600);

            $page->unlock();
            $request->session()->regenerate();

            // Password is correct, redirect to the page view
            return redirect()->action([TemplateController::class, 'show'], ['pageid' => $pageId]);
        } else {
            // Password is incorrect, redirect back with error
            return back()->withErrors(['password' => 'Het wachtwoord klopt niet.']);
        }
    }
}
