<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'prep_minutes')) {
                $table->unsignedSmallInteger('prep_minutes')->nullable()->after('pickup_time');
            }
            if (! Schema::hasColumn('orders', 'ready_at')) {
                $table->timestamp('ready_at')->nullable()->after('prep_minutes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'ready_at')) {
                $table->dropColumn('ready_at');
            }
            if (Schema::hasColumn('orders', 'prep_minutes')) {
                $table->dropColumn('prep_minutes');
            }
        });
    }
};
