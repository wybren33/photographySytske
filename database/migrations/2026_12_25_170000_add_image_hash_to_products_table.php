<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'image_hash')) {
            Schema::table('products', function (Blueprint $table) {
                // Niet uniek: in bestaande collecties kunnen al dubbele foto's staan.
                $table->string('image_hash', 64)->nullable()->after('image')->index();
            });
        }

        // Ook foto's die er al stonden moeten als dubbel herkend worden.
        DB::table('products')->whereNotNull('image')->orderBy('id')->each(function (object $product): void {
            $hash = $this->hash($product->image);

            if ($hash) {
                DB::table('products')->where('id', $product->id)->update(['image_hash' => $hash]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'image_hash')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['image_hash']);
                $table->dropColumn('image_hash');
            });
        }
    }

    private function hash(string $path): ?string
    {
        if (! Storage::disk()->exists($path)) {
            return is_file(public_path($path)) ? hash_file('sha256', public_path($path)) : null;
        }

        $stream = Storage::disk()->readStream($path);

        if (! $stream) {
            return null;
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }
};
