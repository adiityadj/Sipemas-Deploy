<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->string('ticket', 32)->unique();
            $table->string('title', 160);
            $table->string('category', 64);
            $table->text('description');
            $table->string('location', 255);
            $table->string('attachment_path')->nullable();
            $table->string('status', 32)->default('menunggu_verifikasi')->index();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('report_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('status', 32);
            $table->string('kind', 32)->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_updates');
        Schema::dropIfExists('reports');
    }
};
