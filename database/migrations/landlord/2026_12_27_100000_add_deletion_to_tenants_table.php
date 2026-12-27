<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vom Verein beantragte Löschung mit Frist zur Wiederherstellung.
        Schema::table('tenants', function (Blueprint $table) {
            $table->dateTime('deletion_due_at')->nullable()->index();
            $table->string('restore_token', 64)->nullable()->unique();
            // Abos, die erst der Löschantrag gekündigt hat
            $table->json('deletion_canceled_subscriptions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['deletion_due_at']);
            $table->dropUnique(['restore_token']);
            $table->dropColumn(['deletion_due_at', 'restore_token', 'deletion_canceled_subscriptions']);
        });
    }
};
