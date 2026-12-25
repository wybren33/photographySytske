<?php

use App\Models\Product;
use App\Models\User;
use App\Support\Thumbnailer;
use Illuminate\Support\Facades\Artisan;

Artisan::command('admin:create {email} {--name=Beheerder} {--password= : Alleen gebruiken waar je niet interactief kunt typen}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Wachtwoord (minimaal 12 tekens)');

    if (! is_string($password) || mb_strlen($password) < 12) {
        $this->error('Wachtwoord is te kort; gebruik minimaal 12 tekens.');

        return 1;
    }

    $user = User::updateOrCreate(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => $password, 'email_verified_at' => now()],
    );

    $this->info("Account {$user->email} is klaar. Log in via /login.");

    return 0;
})->purpose('Maak een beheerdersaccount aan of zet het wachtwoord opnieuw');

Artisan::command('media:thumbnails {--force : Maak ook bestaande thumbnails opnieuw}', function (Thumbnailer $thumbnailer) {
    $made = 0;
    $failed = 0;

    Product::query()->orderBy('id')->each(function (Product $product) use ($thumbnailer, &$made, &$failed) {
        if ($product->thumbnail && $product->width && ! $this->option('force')) {
            return;
        }

        $thumbnail = $product->image ? $thumbnailer->make($product->image) : null;

        if ($thumbnail) {
            // De nieuwe datum laat browsers de vernieuwde thumbnail ophalen.
            $product->forceFill($thumbnail)->touch();
            $made++;
        } else {
            $failed++;
        }
    });

    $this->info("{$made} thumbnails gemaakt, {$failed} mislukt.");
})->purpose('Maak verkleinde versies van bestaande foto\'s voor de galerijen');
