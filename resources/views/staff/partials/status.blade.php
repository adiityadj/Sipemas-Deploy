@php
    $tone = match ($value) {
        'menunggu_verifikasi' => 'amber',
        'perlu_perbaikan' => 'rose',
        'sedang_ditangani' => 'blue',
        'menunggu_pemeriksaan' => 'purple',
        'ditugaskan', 'selesai' => 'emerald',
        default => 'neutral',
    };
@endphp
<span class="badge staff-tone-{{ $tone }}">{{ \App\Models\Report::STATUSES[$value] ?? $value }}</span>
