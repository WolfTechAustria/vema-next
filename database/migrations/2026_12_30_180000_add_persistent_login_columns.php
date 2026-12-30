<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // „Angemeldet bleiben“ für Funktionäre.
        Schema::table('tb_user', function (Blueprint $table) {
            $table->rememberToken();
        });

        // Code zum Eintippen, wenn der Login-Link in einem anderen Browser
        // aufgeht als die App am Home-Bildschirm.
        Schema::table('tb_member_login_tokens', function (Blueprint $table) {
            $table->string('code_hash')->nullable()->after('token_hash');
            $table->unsignedTinyInteger('code_attempts')->default(0)->after('code_hash');
        });
    }

    public function down(): void
    {
        Schema::table('tb_member_login_tokens', function (Blueprint $table) {
            $table->dropColumn(['code_hash', 'code_attempts']);
        });

        Schema::table('tb_user', function (Blueprint $table) {
            $table->dropRememberToken();
        });
    }
};
