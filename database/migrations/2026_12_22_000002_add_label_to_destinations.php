<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            // the label stagit.ie prints under the photo on its location indexes ("STAG PARTY ATHLONE", "Carrick On Shannon Stag Party")
            $table->string('label', 120)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
