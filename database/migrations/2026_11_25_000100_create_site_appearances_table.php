<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_appearances', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('subtitle', 120);
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->timestamps();
        });

        DB::table('site_appearances')->insert([
            'id' => 1,
            'name' => 'SIPEMAS Bojongsoang',
            'subtitle' => 'Sistem Pengaduan Masyarakat Desa Bojongsoang',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_appearances');
    }
};
