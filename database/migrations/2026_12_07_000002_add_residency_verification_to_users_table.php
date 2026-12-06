<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('residency_status', 16)->nullable();
            $table->unsignedInteger('residency_version')->default(0);
            $table->timestamp('residency_reviewed_at')->nullable();
            $table->foreignId('residency_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('residency_note', 500)->nullable();
            $table->index(['role', 'residency_status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('residency_reviewed_by');
            $table->dropIndex(['role', 'residency_status']);
            $table->dropColumn(['residency_status', 'residency_version', 'residency_reviewed_at', 'residency_note']);
        });
    }
};
