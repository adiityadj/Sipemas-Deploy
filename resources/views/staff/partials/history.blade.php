<section class="{{ ($inside ?? false) ? 'staff-history-inline' : 'panel staff-panel' }} staff-stack" @unless($inside ?? false) data-motion-reveal @endunless>
    <h2>Riwayat Pengaduan</h2>
    @if ($selected->updates->isEmpty())
        <p class="staff-muted">Belum ada pembaruan.</p>
    @else
        <ol class="staff-history">
            @foreach ($selected->updates as $update)
                <li>
                    <div class="staff-between">
                        @if ($update->kind === 'guidance')
                            <span class="badge staff-tone-emerald">Arahan Kepala Desa</span>
                        @elseif ($update->kind === 'progress')
                            <span class="badge staff-tone-blue">Progres {{ $update->progress }}%</span>
                        @else
                            @include('staff.partials.status', ['value' => $update->status])
                        @endif
                        <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</time>
                    </div>
                    @if ($update->user)
                        <strong>{{ $update->user->name }}</strong>
                    @endif
                    @if ($update->note)
                        <p class="staff-preserve">{{ $update->note }}</p>
                    @endif
                    @php($mime = \App\Support\ReportEvidence::mimeType($update->attachment_path))
                    @if ($mime)
                        <a class="staff-inline-link" href="{{ route('reports.updates.attachment', [$selected, $update]) }}">
                            {{ str_starts_with($mime, 'image/') ? 'Lihat lampiran' : 'Unduh lampiran' }}
                        </a>
                    @elseif ($update->attachment_path)
                        <p class="staff-muted">Lampiran tidak tersedia.</p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
