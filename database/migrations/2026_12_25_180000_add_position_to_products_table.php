<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'position')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('position')->default(0)->after('page_id');
        });

        // Bestaande foto's houden hun volgorde en staan vóór alles wat nog komt.
        DB::table('products')->update(['position' => DB::raw('id')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'position')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('position');
            });
        }
    }
};
