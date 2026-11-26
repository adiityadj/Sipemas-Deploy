@php
    $currentStage = match ($status) {
        'menunggu_verifikasi', 'perlu_perbaikan' => 1,
        'ditugaskan', 'sedang_ditangani' => 2,
        'menunggu_pemeriksaan' => 3,
        'selesai' => 4,
        default => null,
    };
    $stages = [
        ['Laporan diterima', 'Nomor tiket dibuat.', 'inbox', 'emerald'],
        ['Verifikasi laporan', $status === 'perlu_perbaikan' ? 'Admin Desa meminta perbaikan laporan.' : 'Admin Desa memeriksa kelengkapan laporan.', 'shield', $status === 'perlu_perbaikan' ? 'rose' : 'amber'],
        ['Penanganan', 'Petugas menindaklanjuti laporan.', 'tool', 'blue'],
        ['Pemeriksaan hasil', 'Admin Desa meninjau hasil penanganan.', 'clock', 'purple'],
        ['Selesai', 'Hasil akhir tersedia di detail pengaduan.', 'check', 'emerald'],
    ];
@endphp

<ol class="report-workflow">
    @foreach ($stages as $index => [$label, $description, $icon, $tone])
        @php
            $isCurrent = $currentStage === $index;
            $isComplete = $currentStage !== null && $index < $currentStage;
        @endphp
        <li @class([
            'report-workflow-step',
            'report-workflow-step--'.$tone,
            'report-workflow-current' => $isCurrent,
            'report-workflow-complete' => $isComplete,
        ]) @if ($isCurrent) aria-current="step" @endif>
            <span class="report-workflow-icon"><x-ui-icon :name="$isComplete ? 'check' : $icon" /></span>
            <div>
                <strong>{{ $label }}</strong>
                <p>{{ $description }}</p>
                @if ($isCurrent)
                    @include('reports.status', ['status' => $status])
                @endif
            </div>
        </li>
    @endforeach
</ol>
