<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_event_categories', function (Blueprint $table) {
            $table->id('categoryID');
            $table->string('name', 100)->unique();

            // Suchbegriffe, nach denen Termine automatisch zugeordnet werden.
            $table->json('keywords');

            $table->timestamps();
        });

        Schema::table('tb_events', function (Blueprint $table) {
            // auto = nach Suchbegriffen, manual = im Termin selbst gewählt.
            $table->string('category_mode', 10)->default('auto');

            // CATEGORIES aus dem externen iCal-Kalender.
            $table->json('external_categories')->nullable();
        });

        Schema::create('tb_event_category_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eventID')->constrained('tb_events', 'eventID')->cascadeOnDelete();
            $table->foreignId('categoryID')->constrained('tb_event_categories', 'categoryID')->cascadeOnDelete();

            $table->unique(['eventID', 'categoryID']);
        });

        /*
         * Gespeichert wird, was ein Mitglied abwählt. Neue Kategorien sind
         * dadurch zunächst für alle sichtbar.
         */
        Schema::create('tb_member_hidden_event_categories', function (Blueprint $table) {
            $table->id();
            $table->integer('memberID');
            $table->foreignId('categoryID')->constrained('tb_event_categories', 'categoryID')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['memberID', 'categoryID']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_member_hidden_event_categories');
        Schema::dropIfExists('tb_event_category_assignments');

        Schema::table('tb_events', function (Blueprint $table) {
            $table->dropColumn(['category_mode', 'external_categories']);
        });

        Schema::dropIfExists('tb_event_categories');
    }
};
