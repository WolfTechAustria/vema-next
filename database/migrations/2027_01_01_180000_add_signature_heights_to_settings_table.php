<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Höhe der Unterschriftenbilder auf Briefen in Millimetern, leer = Standard.
        Schema::table('tb_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('signatory_1_image_height')->nullable()->after('signatory_1_image_path');
            $table->unsignedTinyInteger('signatory_2_image_height')->nullable()->after('signatory_2_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('tb_settings', function (Blueprint $table) {
            $table->dropColumn(['signatory_1_image_height', 'signatory_2_image_height']);
        });
    }
};
