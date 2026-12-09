<section class="panel report-panel report-history" aria-labelledby="history-title" data-motion-reveal>
    <h2 id="history-title">Riwayat Penanganan</h2>
    <ol>
        @forelse ($report->updates as $update)
            <li class="report-history-entry report-history-entry--{{ $update->status }}">
                <div class="report-history-meta">
                    @include('reports.status', ['status' => $update->status])
                    <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->translatedFormat('d M Y, H:i') }} WIB</time>
                </div>
                @if ($update->user)
                    <p>{{ $update->user->name }}</p>
                @endif
                @if ($update->note)
                    <p class="report-copy">{{ $update->note }}</p>
                @endif
                @if ($update->progress !== null)
                    <p>Progres penanganan: {{ $update->progress }}%</p>
                @endif
                @if (\App\Support\ReportEvidence::isAvailable($update->attachment_path))
                    <a href="{{ route('reports.updates.attachment', [$report, $update]) }}">Unduh bukti pendukung</a>
                @elseif ($update->attachment_path)
                    <p>Lampiran tidak tersedia.</p>
                @endif
            </li>
        @empty
            <li>Belum ada pembaruan penanganan.</li>
        @endforelse
    </ol>
</section>
