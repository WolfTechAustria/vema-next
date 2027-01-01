<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ausrichtung von Ort und Datum in Beitragsschreiben, leer = rechts.
        Schema::table('tb_templates', function (Blueprint $table) {
            $table->string('date_align', 10)->nullable()->after('subject_style');
        });
    }

    public function down(): void
    {
        Schema::table('tb_templates', function (Blueprint $table) {
            $table->dropColumn('date_align');
        });
    }
};
