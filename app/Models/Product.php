<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * Verwijder foto's uit de database, met de bestanden die erbij horen.
     *
     * @param  Collection<int, Product>  $products
     */
    public static function deleteWithFiles(Collection $products): void
    {
        foreach ($products->chunk(100) as $chunk) {
            foreach ($chunk as $product) {
                Storage::disk()->delete(array_filter([$product->image, $product->thumbnail]));

                // Foto's van vóór de privéopslag stonden in de map public.
                if ($product->image && is_file(public_path($product->image))) {
                    unlink(public_path($product->image));
                }
            }

            static::whereIn('id', $chunk->pluck('id'))->delete();
        }
    }
}
