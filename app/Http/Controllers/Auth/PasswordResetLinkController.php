<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($request->only('email'));

        // Altijd dezelfde melding, zodat niemand kan uitvissen welk e-mailadres een account heeft.
        return back()->with('status', 'Als dit e-mailadres bij ons bekend is, krijg je binnen enkele minuten een e-mail met een link. Niets ontvangen? Kijk ook bij ongewenste e-mail.');
    }
}
