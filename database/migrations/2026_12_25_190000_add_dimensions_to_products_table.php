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
        if (! Schema::hasColumn('products', 'width')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('width')->nullable()->after('thumbnail');
                $table->unsignedInteger('height')->nullable()->after('width');
            });
        }

        // Foto's zonder verkleinde versie krijgen hun maten bij `php artisan media:thumbnails`.
        DB::table('products')->whereNotNull('thumbnail')->whereNull('width')->orderBy('id')->select('id', 'thumbnail')
            ->chunkById(100, function ($products): void {
                foreach ($products as $product) {
                    $content = Storage::disk()->exists($product->thumbnail) ? Storage::disk()->get($product->thumbnail) : null;
                    $size = $content ? @getimagesizefromstring($content) : false;

                    if ($size) {
                        DB::table('products')->where('id', $product->id)->update(['width' => $size[0], 'height' => $size[1]]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'width')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn(['width', 'height']);
            });
        }
    }
};
