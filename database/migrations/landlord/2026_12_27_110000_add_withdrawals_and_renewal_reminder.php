<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Online erklärte Widerrufe (§ 13a FAGG); bleiben auch ohne Verein erhalten.
        Schema::create('contract_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('name', 150);
            $table->string('email', 150);
            $table->string('club', 150);
            $table->text('contract');
            $table->dateTime('received_at');
            $table->dateTime('processed_at')->nullable()->index();
            $table->timestamps();
        });

        // Laufzeitende, an dessen Verlängerung schon erinnert wurde
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dateTime('renewal_reminded_for')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('renewal_reminded_for');
        });

        Schema::dropIfExists('contract_withdrawals');
    }
};
