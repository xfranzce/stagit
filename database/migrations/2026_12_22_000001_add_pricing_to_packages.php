<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            // Stagit price grid: [{"nights":1,"board":"Hotel B&B","price":142}, ...]
            $table->json('pricing')->nullable()->after('price_was');
            $table->boolean('best_seller')->default(false)->after('is_featured');
            $table->string('activity_url')->nullable()->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['pricing', 'best_seller', 'activity_url']);
        });
    }
};
