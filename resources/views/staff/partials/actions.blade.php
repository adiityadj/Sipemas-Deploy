@php
    $expectedUpdate = $selected->updates->first()?->id ?? 0;
    $actionUrl = route('staff.update', $selected);
@endphp

@if ($staff->role === 'admin' && $selected->status === 'menunggu_verifikasi')
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <p class="staff-eyebrow">{{ $selected->ticket }}</p>
            <h2>Tindakan Verifikasi Admin</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <div class="field">
                <label class="field-label" for="verification-category">Tetapkan Kategori</label>
                <select class="input" name="category" id="verification-category" required>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $selected->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="verification-officer">Petugas Penanganan</label>
                <select class="input" name="assigned_to" id="verification-officer">
                    <option value="">Pilih petugas</option>
                    @foreach ($officers as $officer)
                        <option value="{{ $officer->id }}" @selected((string) old('assigned_to', $selected->assigned_to) === (string) $officer->id)>{{ $officer->name }}</option>
                    @endforeach
                </select>
                @if ($officers->isEmpty())
                    <p class="field-hint">Belum ada akun petugas yang dapat menerima penugasan.</p>
                @endif
            </div>
            <div class="field">
                <label class="field-label" for="verification-note">Instruksi Penanganan atau Catatan Perbaikan</label>
                <textarea class="input" name="note" id="verification-note" rows="4" maxlength="3000" required>{{ old('note') }}</textarea>
            </div>
            <div class="staff-action-buttons">
                <button class="btn btn-danger" type="submit" name="action" value="request_changes">Minta Perbaikan</button>
                <button class="btn btn-primary" type="submit" name="action" value="assign" @disabled($officers->isEmpty())>Verifikasi dan Tugaskan</button>
            </div>
        </div>
    </form>
@elseif ($staff->role === 'admin' && $selected->status === 'menunggu_pemeriksaan')
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <p class="staff-eyebrow">{{ $selected->ticket }}</p>
            <h2>Penetapan Status Akhir Laporan</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <div class="field">
                <label class="field-label" for="finish-note">Catatan Pemeriksaan Akhir</label>
                <textarea class="input" name="note" id="finish-note" rows="4" maxlength="3000" required>{{ old('note') }}</textarea>
            </div>
            <button class="btn btn-primary staff-full" type="submit" name="action" value="finish">Tetapkan Status Selesai</button>
        </div>
    </form>
@elseif ($staff->role === 'petugas' && $selected->status === 'ditugaskan')
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <h2>Terima Penugasan Lapangan</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <p class="staff-muted">Terima tugas untuk mulai mencatat progres lapangan.</p>
            <button class="btn btn-primary staff-full" type="submit" name="action" value="accept">Terima Penugasan</button>
        </div>
    </form>
@elseif ($staff->role === 'petugas' && $selected->status === 'sedang_ditangani')
    @php
        $latestProgress = $selected->updates->first(fn ($update) => $update->progress !== null)?->progress ?? 0;
    @endphp
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <h2>Pembaruan Progres Lapangan</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <div class="field">
                <label class="field-label" for="staff-percent">Persentase Pengerjaan</label>
                <input class="input" name="progress" id="staff-percent" type="number" min="{{ $latestProgress }}" max="99" value="{{ old('progress', $latestProgress) }}" required>
                <p class="field-hint">Progres menjadi 100% saat hasil dikirim untuk diperiksa admin.</p>
            </div>
            <div class="field">
                <label class="field-label" for="progress-note">Catatan Pemeriksaan atau Pengerjaan</label>
                <textarea class="input" name="note" id="progress-note" rows="4" maxlength="3000" required>{{ old('action') === 'progress' ? old('note') : '' }}</textarea>
            </div>
            <button class="btn btn-secondary staff-full" type="submit" name="action" value="progress">Simpan Progres</button>
        </div>
    </form>
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" enctype="multipart/form-data" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <h2>Hasil Penanganan &amp; Bukti Tindak Lanjut</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <div class="field">
                <label class="field-label" for="result-note">Hasil Penanganan Lapangan</label>
                <textarea class="input" name="note" id="result-note" rows="4" maxlength="3000" required>{{ old('action') === 'submit_result' ? old('note') : '' }}</textarea>
            </div>
            <div class="field">
                <label class="field-label" for="result-photo">Bukti Foto Tindak Lanjut</label>
                <input class="input" name="attachment" id="result-photo" type="file" accept=".jpg,.jpeg,.png,.webp" required>
                <p class="field-hint">JPG, PNG, atau WebP, maksimal 5 MB.</p>
            </div>
            <button class="btn btn-primary staff-full" type="submit" name="action" value="submit_result">Kirim Hasil ke Admin</button>
        </div>
    </form>
@elseif ($staff->role === 'kades')
    <form class="panel staff-panel form-panel" method="post" action="{{ $actionUrl }}" data-motion-reveal>
        @csrf
        <input type="hidden" name="expected_update" value="{{ $expectedUpdate }}">
        <div class="form-panel-heading">
            <p class="staff-eyebrow">{{ $selected->ticket }}</p>
            <h2>Berikan Arahan Tindak Lanjut</h2>
        </div>
        <div class="form-panel-body staff-stack">
            <dl class="staff-definitions">
                <div>
                    <dt>Penerima Arahan</dt>
                    <dd>Admin Desa @if ($selected->officer) dan {{ $selected->officer->name }} @endif</dd>
                </div>
            </dl>
            <div class="field">
                <label class="field-label" for="guidance-note">Catatan Evaluasi &amp; Arahan</label>
                <textarea class="input" name="note" id="guidance-note" rows="4" maxlength="3000" required>{{ old('note') }}</textarea>
            </div>
            <button class="btn btn-primary staff-full" type="submit" name="action" value="guidance">Berikan Arahan</button>
        </div>
    </form>
@endif
