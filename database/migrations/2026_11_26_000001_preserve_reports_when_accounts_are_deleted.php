<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['assigned_to']);
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('assigned_to')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('report_updates', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('report_updates', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('reports')->whereNull('user_id')->exists()
            || DB::table('report_updates')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Relasi akun yang sudah dihapus tidak bisa dipulihkan.');
        }

        Schema::table('report_updates', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('report_updates', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['assigned_to']);
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('assigned_to')->references('id')->on('users');
        });
    }
};
