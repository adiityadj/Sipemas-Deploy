<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    public const CATEGORIES = [
        'infrastruktur' => 'Infrastruktur & Drainase',
        'fasilitas_umum' => 'Fasilitas Umum & Penerangan',
        'lingkungan' => 'Kebersihan & Lingkungan',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'ditugaskan' => 'Ditugaskan ke Petugas',
        'sedang_ditangani' => 'Sedang Ditangani',
        'menunggu_pemeriksaan' => 'Menunggu Pemeriksaan Hasil',
        'selesai' => 'Selesai',
    ];

    protected $attributes = ['status' => 'menunggu_verifikasi'];

    protected $fillable = [
        'user_id',
        'ticket',
        'title',
        'category',
        'description',
        'location',
        'attachment_path',
        'status',
        'assigned_to',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ReportUpdate::class);
    }
}
