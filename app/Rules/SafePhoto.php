<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Weigert bestanden die wel een afbeelding zijn, maar toch schadelijk:
 * met verstopte programmacode, of zo groot dat uitpakken de server platlegt.
 * Het bestandstype zelf wordt gecontroleerd door de regels image en mimes.
 */
class SafePhoto implements ValidationRule
{
    public const MAX_MEGAPIXELS = 100;

    private const CODE_MARKERS = ['<?php', '<script', '__halt_compiler'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('validation.image')->translate();

            return;
        }

        $size = @getimagesize($value->getRealPath());

        if (! $size || $size[0] < 1 || $size[1] < 1) {
            $fail('Het bestand is beschadigd of geen echte foto.');

            return;
        }

        if ($size[0] * $size[1] > self::MAX_MEGAPIXELS * 1_000_000) {
            $fail('De foto is groter dan '.self::MAX_MEGAPIXELS.' megapixel.');

            return;
        }

        $content = file_get_contents($value->getRealPath());

        foreach (self::CODE_MARKERS as $marker) {
            if (stripos($content, $marker) !== false) {
                $fail('Het bestand bevat verborgen programmacode en is geweigerd.');

                return;
            }
        }
    }
}
