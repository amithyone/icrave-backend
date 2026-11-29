<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['restaurant_ids', 'is_shared']);
        });
    }
};
