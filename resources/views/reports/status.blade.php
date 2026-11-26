<span class="report-status report-status--{{ $status }}">
    {{ \App\Models\Report::STATUSES[$status] ?? $status }}
</span>
