<div class="field">
    <label class="field-label" for="attachment">{{ $existingEvidence ? 'Ganti bukti kronologi (opsional)' : 'Unggah bukti kronologi *' }}</label>
    <div class="report-upload">
        <input id="attachment" name="attachment" type="file"
            accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,image/jpeg,image/png,image/webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
            @unless ($existingEvidence) required @endunless
            aria-describedby="attachment-hint{{ $errors->has('attachment') ? ' attachment-error' : '' }}"
            @error('attachment') aria-invalid="true" @enderror>
        <p class="field-hint" id="attachment-hint">JPG, PNG, WebP, PDF, atau Word (.doc dan .docx). Maksimal 5 MB.</p>
        @if ($existingEvidence)
            <p class="field-hint">Biarkan kosong untuk memakai <a class="report-back" href="{{ $existingEvidence }}">bukti yang sudah diunggah</a>.</p>
        @endif
    </div>
    @error('attachment') <p class="field-error" id="attachment-error">{{ $message }}</p> @enderror
</div>
