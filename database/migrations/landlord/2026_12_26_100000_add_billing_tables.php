<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Spalten von Laravel Cashier (trial_ends_at gibt es bereits).
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            // Beginn der Nachfrist nach einer fehlgeschlagenen Abbuchung
            $table->dateTime('payment_failed_at')->nullable()->index();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->string('plan', 30)->nullable();
            $table->string('billing_interval', 10)->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'stripe_status']);
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('stripe_id')->unique();
            $table->string('stripe_product');
            $table->string('stripe_price');
            $table->string('meter_id')->nullable();
            $table->integer('quantity')->nullable();
            $table->string('meter_event_name')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'stripe_price']);
        });

        // Bezahlte Beträge als Grundlage für die Rechnungen des Betreibers —
        // bleiben erhalten, wenn der Verein gelöscht wird.
        Schema::create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('stripe_invoice_id')->unique();
            $table->string('club_name');
            $table->json('details');
            $table->integer('net_cents');
            $table->integer('tax_cents');
            $table->integer('gross_cents');
            $table->dateTime('paid_at');
            $table->dateTime('emailed_at')->nullable();
            $table->timestamps();
        });

        // Verarbeitete Stripe-Meldungen, damit jede nur einmal wirkt.
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('billing_payments');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['stripe_id']);
            $table->dropIndex(['payment_failed_at']);
            $table->dropColumn(['stripe_id', 'pm_type', 'pm_last_four', 'payment_failed_at']);
        });
    }
};
