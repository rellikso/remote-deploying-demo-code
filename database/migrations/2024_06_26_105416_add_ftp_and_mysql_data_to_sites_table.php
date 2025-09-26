<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table
                ->string('ftp_login')
                ->nullable()
                ->after('domain');

            $table
                ->string('ftp_password')
                ->nullable()
                ->after('ftp_login');

            $table
                ->string('db_login')
                ->nullable()
                ->after('ftp_password');

            $table
                ->string('db_password')
                ->nullable()
                ->after('db_login');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['ftp_login', 'ftp_password', 'db_login', 'db_password']);
        });
    }
};
