<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_bank_transactions', function (Blueprint $table) {
            $table->bigIncrements('transactionID');
            $table->string('import_hash', 64)->unique();
            $table->date('booking_date');
            $table->decimal('amount', 10, 2);
            $table->string('debtor_name', 255)->nullable();
            $table->text('debtor_iban')->nullable();
            $table->string('debtor_iban_hash', 64)->nullable()->index();
            $table->text('remittance')->nullable();
            $table->string('status', 20)->default('open')->index();

            $table->unsignedInteger('entryID')->nullable();
            $table->foreign('entryID')
                ->references('entryID')
                ->on('tb_membership_fee_entries')
                ->nullOnDelete();

            $table->unsignedBigInteger('cashBookEntryID')->nullable();
            $table->foreign('cashBookEntryID')
                ->references('cashBookEntryID')
                ->on('tb_cash_book_entries')
                ->nullOnDelete();

            $table->integer('imported_by')->nullable();
            $table->foreign('imported_by')
                ->references('id')
                ->on('tb_user')
                ->nullOnDelete();

            $table->timestamps();
        });

        Schema::table('tb_membership_fee_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('cashBookEntryID')->nullable();
            $table->foreign('cashBookEntryID')
                ->references('cashBookEntryID')
                ->on('tb_cash_book_entries')
                ->nullOnDelete();
        });

        Schema::table('tb_settings', function (Blueprint $table) {
            $table->json('bank_csv_mapping')->nullable();
            $table->boolean('fee_manual_payments_to_cash_book')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tb_settings', function (Blueprint $table) {
            $table->dropColumn(['bank_csv_mapping', 'fee_manual_payments_to_cash_book']);
        });

        Schema::table('tb_membership_fee_entries', function (Blueprint $table) {
            $table->dropForeign(['cashBookEntryID']);
            $table->dropColumn('cashBookEntryID');
        });

        Schema::dropIfExists('tb_bank_transactions');
    }
};
