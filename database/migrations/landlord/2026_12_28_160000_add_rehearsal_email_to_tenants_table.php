<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Probekopie eines Umzugs: alle E-Mails gehen an diese Adresse.
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('rehearsal_email')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('rehearsal_email');
        });
    }
};
