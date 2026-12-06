@php
    $values = [];
    foreach (['title', 'category', 'subcategory', 'location', 'description'] as $field) {
        $value = old($field, $report?->{$field});
        $values[$field] = is_string($value) ? $value : '';
    }
    $categories = \App\Models\Report::CATEGORIES;
    $subcategories = \App\Models\Report::SUBCATEGORIES;
    $existingEvidence = $report?->attachment_path ? route('reports.attachment', $report) : null;
@endphp

@once
    @push('scripts')
        <script src="{{ asset('js/report-form.js') }}" defer></script>
    @endpush
@endonce

<div class="field">
    <label class="field-label" for="title">Judul pengaduan *</label>
    <input class="input" id="title" name="title" value="{{ $values['title'] }}" placeholder="Misalnya, saluran air tersumbat di RW 04" maxlength="150" required
        @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
    @error('title') <p class="field-error" id="title-error">{{ $message }}</p> @enderror
</div>

<div class="report-fields" data-report-taxonomy>
    <div class="field">
        <label class="field-label" for="category">Kategori *</label>
        <select class="input" id="category" name="category" required
            @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $value => $label)
                <option value="{{ $value }}" @selected($values['category'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('category') <p class="field-error" id="category-error">{{ $message }}</p> @enderror
    </div>
    <div class="field">
        <label class="field-label" for="subcategory">Subkategori *</label>
        <select class="input" id="subcategory" name="subcategory" required
            aria-describedby="subcategory-hint{{ $errors->has('subcategory') ? ' subcategory-error' : '' }}"
            @error('subcategory') aria-invalid="true" @enderror>
            <option value="">Pilih subkategori</option>
            @foreach ($subcategories as $category => $options)
                <optgroup label="{{ $categories[$category] }}" data-report-category="{{ $category }}">
                    @foreach ($options as $key => $option)
                        <option value="{{ $key }}" data-example="{{ $option['example'] }}"
                            @selected($values['subcategory'] === $key && $values['category'] === $category)>{{ $option['label'] }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="field-hint" id="subcategory-hint" data-report-example aria-live="polite">Pilih subkategori yang sesuai dengan kategori.</p>
        @error('subcategory') <p class="field-error" id="subcategory-error">{{ $message }}</p> @enderror
    </div>
</div>

<div class="field">
    <label class="field-label" for="location">Lokasi kejadian *</label>
    <input class="input" id="location" name="location" value="{{ $values['location'] }}" placeholder="Alamat, RT/RW, atau patokan" maxlength="255" required
        @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
    @error('location') <p class="field-error" id="location-error">{{ $message }}</p> @enderror
</div>

<div class="field">
    <label class="field-label" for="description">Kronologi kejadian *</label>
    <textarea class="input" id="description" name="description" rows="5" maxlength="5000" placeholder="Ceritakan kejadian, waktunya, dan dampaknya." required
        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ $values['description'] }}</textarea>
    @error('description') <p class="field-error" id="description-error">{{ $message }}</p> @enderror
</div>

@include('reports.evidence-field', ['existingEvidence' => $existingEvidence])
