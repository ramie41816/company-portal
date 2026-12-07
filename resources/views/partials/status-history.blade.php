{{--
    Status timeline for any model using HasStatusHistory.
    Usage: @include('partials.status-history', ['model' => $quotation])
--}}
@php
    $histories = $model->loadMissing('statusHistories.changedBy.userInfo')->statusHistories;

    // Same colours each module already uses for its status badges
    $palette = match (true) {
        $model instanceof \App\Models\Schedule => [
            'scheduled' => 'text-bg-primary', 'ongoing' => 'text-bg-warning',
            'completed' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
        ],
        $model instanceof \App\Models\Inquiry => [
            'pending' => 'text-bg-warning', 'facilitated' => 'text-bg-success',
            'completed' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
        ],
        default => [
            'draft' => 'text-bg-secondary', 'pending' => 'text-bg-warning', 'emailed' => 'text-bg-info',
            'approved' => 'text-bg-success', 'rejected' => 'text-bg-danger', 'ongoing' => 'text-bg-primary',
            'completed' => 'text-bg-success', 'cancelled' => 'text-bg-danger',
        ],
    };

    $badge = fn (?string $status) => $palette[strtolower((string) $status)] ?? 'text-bg-secondary';
@endphp

<div class="panel mt-4 d-print-none">
    <div class="p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="text-uppercase small text-muted fw-semibold mb-0" style="letter-spacing: .08em;">
                <i class="bi bi-clock-history me-1 text-primary"></i> Status History
            </h6>
            <span class="small text-muted">{{ $histories->count() }} {{ Str::plural('change', $histories->count()) }}</span>
        </div>

        @if ($histories->isEmpty())
            <div class="text-muted small">No status changes recorded yet.</div>
        @else
            <ol class="status-timeline">
                @foreach ($histories as $entry)
                    <li class="status-timeline-item">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($entry->from_status)
                                <span class="badge {{ $badge($entry->from_status) }} text-uppercase">{{ $entry->from_status }}</span>
                                <i class="bi bi-arrow-right text-muted small"></i>
                            @else
                                <span class="small text-muted">Created as</span>
                            @endif
                            <span class="badge {{ $badge($entry->to_status) }} text-uppercase">{{ $entry->to_status }}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            {{ $entry->changedBy?->userInfo?->full_name ?: ($entry->changedBy?->email ?? 'System') }}
                            &middot;
                            <time datetime="{{ $entry->created_at->toIso8601String() }}"
                                title="{{ $entry->created_at->format('M d, Y h:i A') }}">
                                {{ $entry->created_at->format('M d, Y h:i A') }}
                            </time>
                        </div>
                        @if ($entry->note)
                            <div class="small mt-1">{{ $entry->note }}</div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
