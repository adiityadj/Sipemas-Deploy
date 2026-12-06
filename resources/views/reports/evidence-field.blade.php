<div class="field">
    <label class="field-label" for="attachment">{{ $existingEvidence ? 'Ganti foto bukti pendukung (opsional)' : 'Unggah bukti pendukung *' }}</label>
    <div class="report-upload">
        <input id="attachment" name="attachment" type="file"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @unless ($existingEvidence) required @endunless
            aria-describedby="attachment-hint{{ $errors->has('attachment') ? ' attachment-error' : '' }}"
            @error('attachment') aria-invalid="true" @enderror>
        <p class="field-hint" id="attachment-hint">Foto JPG, PNG, atau WebP. Maksimal 5 MB.</p>
        @if ($existingEvidence)
            <p class="field-hint">Biarkan kosong untuk memakai <a class="report-back" href="{{ $existingEvidence }}">foto yang sudah diunggah</a>.</p>
        @endif
    </div>
    @error('attachment') <p class="field-error" id="attachment-error">{{ $message }}</p> @enderror
</div>
