@php($mime = \App\Support\ReportEvidence::mimeType($attachmentPath))
@if ($mime && str_starts_with($mime, 'image/'))
    <figure class="staff-proof">
        <a href="{{ $attachmentUrl }}">
            <img src="{{ $attachmentUrl }}" alt="" loading="lazy" decoding="async">
            <span><x-ui-icon name="photo" /> Buka {{ $photoLabel }}</span>
        </a>
    </figure>
@elseif ($mime)
    <a class="staff-inline-link" href="{{ $attachmentUrl }}">
        Unduh bukti kronologi ({{ strtoupper(pathinfo($attachmentPath, PATHINFO_EXTENSION)) }})
    </a>
@else
    <p class="staff-muted">{{ ucfirst($missingLabel) }} tidak tersedia.</p>
@endif
