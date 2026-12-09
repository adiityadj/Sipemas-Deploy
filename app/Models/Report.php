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
        'sosial' => 'Sosial',
    ];

    public const LEGACY_CATEGORIES = ['lainnya' => 'Lainnya'];

    public const SUBCATEGORIES = [
        'infrastruktur' => [
            'jalan_rusak' => ['label' => 'Jalan Rusak', 'example' => 'Jalan berlubang, aspal mengelupas, atau jalan retak.'],
            'jalan_rusak_berat' => ['label' => 'Jalan Rusak Berat', 'example' => 'Jalan amblas atau tidak dapat dilalui kendaraan.'],
            'drainase_tersumbat' => ['label' => 'Drainase Tersumbat', 'example' => 'Saluran air tersumbat sampah atau lumpur.'],
            'drainase_rusak' => ['label' => 'Drainase Rusak', 'example' => 'Saluran air retak, jebol, atau tidak berfungsi.'],
            'banjir_dan_genangan' => ['label' => 'Banjir dan Genangan', 'example' => 'Air menggenangi jalan atau permukiman.'],
            'jembatan_rusak' => ['label' => 'Jembatan Rusak', 'example' => 'Jembatan retak, berlubang, atau pagar pengaman rusak.'],
            'trotoar_dan_jalan_lingkungan' => ['label' => 'Trotoar dan Jalan Lingkungan', 'example' => 'Trotoar rusak atau akses jalan lingkungan terganggu.'],
        ],
        'fasilitas_umum' => [
            'lampu_jalan_mati' => ['label' => 'Lampu Jalan Mati', 'example' => 'Lampu penerangan jalan tidak menyala.'],
            'lampu_jalan_rusak' => ['label' => 'Lampu Jalan Rusak', 'example' => 'Tiang lampu miring atau instalasi rusak.'],
            'fasilitas_taman' => ['label' => 'Fasilitas Taman', 'example' => 'Taman desa tidak terawat atau fasilitas rusak.'],
            'balai_desa' => ['label' => 'Balai Desa', 'example' => 'Kerusakan bangunan atau fasilitas balai desa.'],
            'pos_ronda' => ['label' => 'Pos Ronda', 'example' => 'Pos ronda rusak atau tidak layak digunakan.'],
            'fasilitas_olahraga' => ['label' => 'Fasilitas Olahraga', 'example' => 'Lapangan atau sarana olahraga rusak.'],
            'fasilitas_umum_lainnya' => ['label' => 'Fasilitas Umum Lainnya', 'example' => 'Kerusakan fasilitas umum milik desa.'],
        ],
        'lingkungan' => [
            'sampah_menumpuk' => ['label' => 'Sampah Menumpuk', 'example' => 'Sampah menumpuk di pinggir jalan atau lingkungan warga.'],
            'residu_pemilahan_sampah' => ['label' => 'Residu Pemilahan Sampah', 'example' => 'Sisa sampah dari proses pemilahan yang perlu ditangani.'],
            'pembuangan_sampah_liar' => ['label' => 'Pembuangan Sampah Liar', 'example' => 'Pembuangan sampah di lokasi yang tidak semestinya.'],
            'pengangkutan_sampah' => ['label' => 'Pengangkutan Sampah', 'example' => 'Sampah tidak diangkut sesuai jadwal.'],
            'pembakaran_sampah' => ['label' => 'Pembakaran Sampah', 'example' => 'Pembakaran sampah yang mengganggu warga.'],
            'pencemaran_lingkungan' => ['label' => 'Pencemaran Lingkungan', 'example' => 'Pencemaran air, tanah, atau udara.'],
            'pohon_dan_vegetasi' => ['label' => 'Pohon dan Vegetasi', 'example' => 'Pohon tumbang atau dahan membahayakan pengguna jalan.'],
            'kebersihan_saluran_air' => ['label' => 'Kebersihan Saluran Air', 'example' => 'Saluran air kotor dan dipenuhi sampah.'],
        ],
        'sosial' => [
            'kesehatan' => ['label' => 'Kesehatan', 'example' => 'Keluhan pelayanan atau fasilitas kesehatan, atau kebutuhan layanan kesehatan masyarakat.'],
            'pendidikan' => ['label' => 'Pendidikan', 'example' => 'Permasalahan fasilitas, akses, atau kegiatan pendidikan masyarakat.'],
            'bantuan_sosial' => ['label' => 'Bantuan Sosial', 'example' => 'Ketidaksesuaian penerima bantuan atau bantuan sosial belum diterima.'],
            'kesejahteraan_masyarakat' => ['label' => 'Kesejahteraan Masyarakat', 'example' => 'Warga membutuhkan bantuan sosial atau pemberdayaan.'],
            'kegiatan_sosial' => ['label' => 'Kegiatan Sosial', 'example' => 'Permasalahan kegiatan kemasyarakatan atau pelayanan sosial.'],
            'konflik_sosial' => ['label' => 'Konflik Sosial', 'example' => 'Perselisihan antarwarga yang membutuhkan fasilitasi desa.'],
            'perlindungan_masyarakat' => ['label' => 'Perlindungan Masyarakat', 'example' => 'Laporan warga rentan yang membutuhkan perhatian atau perlindungan.'],
        ],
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
        'subcategory',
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

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? self::LEGACY_CATEGORIES[$this->category] ?? $this->category;
    }

    public function subcategoryLabel(): ?string
    {
        return self::SUBCATEGORIES[$this->category][$this->subcategory]['label'] ?? null;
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
