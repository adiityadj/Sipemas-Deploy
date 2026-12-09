<section class="panel staff-panel staff-stack" data-motion-reveal>
    <div class="staff-between">
        <span class="staff-ticket staff-ticket-label">{{ $selected->ticket }}</span>
        @include('staff.partials.status', ['value' => $selected->status])
    </div>
    @if ($primaryDetail ?? false)
        <h1>{{ $selected->title }}</h1>
    @else
        <h2>{{ $selected->title }}</h2>
    @endif
    @if ($staff->role === 'admin' && in_array($selected->status, ['ditugaskan', 'sedang_ditangani', 'menunggu_pemeriksaan', 'selesai'], true))
        <div>
            <button class="btn staff-assignment-switch" type="button" role="switch" aria-checked="true" disabled>
                <span class="staff-assignment-track" aria-hidden="true"></span>
                Sudah Dikonfirmasi ke Petugas
            </button>
        </div>
    @endif
    <dl class="staff-definitions">
        <div>
            <dt>Kategori</dt>
            <dd>{{ $selected->categoryLabel() }}</dd>
        </div>
        @if ($subcategoryLabel = $selected->subcategoryLabel())
            <div><dt>Subkategori</dt><dd>{{ $subcategoryLabel }}</dd></div>
        @endif
        <div><dt>Pelapor</dt><dd>{{ $selected->user?->name ?? 'Akun dihapus' }}</dd></div>
        <div>
            <dt><x-ui-icon name="pin" /> Lokasi kejadian</dt>
            <dd>{{ $selected->location }}</dd>
        </div>
        <div>
            <dt><x-ui-icon name="calendar" /> Tanggal laporan</dt>
            <dd><time datetime="{{ $selected->created_at->toAtomString() }}">{{ $selected->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</time></dd>
        </div>
        @if ($selected->officer)
            <div><dt>Petugas</dt><dd>{{ $selected->officer->name }}</dd></div>
        @endif
    </dl>
    <div class="staff-report-brief">
        <h3>Deskripsi Pengaduan</h3>
        <p class="staff-preserve">{{ $selected->description }}</p>
    </div>
    @include('staff.partials.attachment-preview', [
        'attachmentPath' => $selected->attachment_path,
        'attachmentUrl' => route('reports.attachment', $selected),
        'photoLabel' => 'foto bukti pengaduan',
        'missingLabel' => 'bukti kronologi',
    ])
    @if ($staff->role === 'kades' || ($staff->role === 'admin' && $selected->status === 'menunggu_verifikasi'))
        @include('staff.partials.history', ['inside' => true])
    @endif
</section>
