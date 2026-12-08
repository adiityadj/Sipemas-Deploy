@if (\App\Support\ReportPhoto::isAvailable($photoPath))
    <figure class="staff-proof">
        <a href="{{ $photoUrl }}">
            <img src="{{ $photoUrl }}" alt="" loading="lazy" decoding="async">
            <span><x-ui-icon name="photo" /> Buka {{ $photoLabel }}</span>
        </a>
    </figure>
@else
    <p class="staff-muted">{{ ucfirst($photoLabel) }} tidak tersedia.</p>
@endif
