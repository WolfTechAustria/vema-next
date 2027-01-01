<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Darstellung des Betreffs in Beitragsschreiben, leer = Standard.
        Schema::table('tb_templates', function (Blueprint $table) {
            $table->json('subject_style')->nullable()->after('subject');
        });
    }

    public function down(): void
    {
        Schema::table('tb_templates', function (Blueprint $table) {
            $table->dropColumn('subject_style');
        });
    }
};
