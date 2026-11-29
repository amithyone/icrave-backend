<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'restaurant_ids')) {
                $table->json('restaurant_ids')->nullable();
            }
            if (! Schema::hasColumn('categories', 'is_shared')) {
                $table->boolean('is_shared')->default(false);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['restaurant_ids', 'is_shared'],
                fn ($c) => Schema::hasColumn('categories', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
