<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aufträge aus dem Plattform-Admin, ausgeführt vom Scheduler.
        Schema::create('platform_updates', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('status', 20)->index();
            $table->foreignId('platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->dateTime('scheduled_for');
            $table->boolean('forced')->default(false);
            $table->string('secret', 64)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->json('details')->nullable();
            $table->longText('log')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        // Letzte Aktivität je Konto, nur für die Anzeige „Gerade aktiv“.
        Schema::create('tenant_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('guard', 20);
            $table->unsignedBigInteger('account_id');
            $table->dateTime('last_seen_at')->index();

            $table->unique(['tenant_id', 'guard', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_activity');
        Schema::dropIfExists('platform_updates');
    }
};
