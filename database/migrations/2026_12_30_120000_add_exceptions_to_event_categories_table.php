<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_event_categories', function (Blueprint $table) {
            // Suchbegriffe für Termine, die trotz Treffer nicht dazugehören.
            $table->json('exceptions')->nullable()->after('keywords');
        });
    }

    public function down(): void
    {
        Schema::table('tb_event_categories', function (Blueprint $table) {
            $table->dropColumn('exceptions');
        });
    }
};
