<span class="staff-entry">
    <span class="staff-entry-photo" aria-hidden="true">
        @php($mime = \App\Support\ReportEvidence::mimeType($entry->attachment_path))
        @if ($mime && str_starts_with($mime, 'image/'))
            <img src="{{ route('reports.attachment', $entry) }}" alt="" width="64" height="64" loading="lazy" decoding="async">
        @elseif ($mime)
            <small>{{ strtoupper(pathinfo($entry->attachment_path, PATHINFO_EXTENSION)) }}</small>
        @else
            <x-ui-icon name="photo" />
        @endif
    </span>
    <span class="staff-list-description">
        <span class="staff-ticket staff-ticket-link">{{ $entry->ticket }}</span>
        <strong>{{ $entry->title }}</strong>
        <span class="staff-entry-summary">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($entry->description), 100) }}</span>
        @if ($showCategory ?? false)
            <small>
                {{ $entry->categoryLabel() }}
                @if ($subcategoryLabel = $entry->subcategoryLabel())
                    · {{ $subcategoryLabel }}
                @endif
                @if ($staff->role === 'kades' && $entry->officer) · {{ $entry->officer->name }} @endif
            </small>
        @endif
        <span class="staff-entry-meta">
            <span><x-ui-icon name="pin" /> {{ $entry->location }}</span>
            <span><x-ui-icon name="calendar" />
                <time datetime="{{ $entry->created_at->toDateString() }}">{{ $entry->created_at->locale('id')->translatedFormat('d M Y') }}</time>
            </span>
        </span>
    </span>
</span>
