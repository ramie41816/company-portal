@extends('layouts.schedule')

@section('schedule_content')
    <div
        class="page-head d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Schedules</h2>
            <div class="sub">View and manage every active schedule in one place.</div>
        </div>
        <div class="d-flex flex-column flex-sm-row align-items-center gap-2">
            @if (auth()->user()->hasPermission('schedules.add'))
                <a href="{{ route('schedules.create') }}" class="btn btn-primary btn-sm w-100 w-sm-auto text-nowrap">
                    <i class="bi bi-plus-lg me-1"></i> New Schedule
                </a>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="background: var(--card); border-radius: 0.75rem;">
        <div class="card-body">
            <form action="{{ route('schedules.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md">
                    <label class="form-label small fw-semibold text-muted">Search keyword</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control border-start-0"
                            placeholder="Schedule #, client, company, project...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="form-control">
                </div>
                <div class="col-12 col-md-auto d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-filter">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                </div>
            </form>
            @if (request()->anyFilled(['search', 'date_from', 'date_to']))
                <div class="mt-2">
                    <a href="{{ route('schedules.index') }}" class="small text-decoration-none text-danger">
                        <i class="bi bi-x-circle me-1"></i> Clear filters
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="panel">
        <div class="table-responsive">
            <table class="table table-elegant align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th class="d-none d-md-table-cell">Date</th>
                        <th>To</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $s)
                        <tr>
                            <td class="fw-semibold text-brand">{{ $s->schedule_number }}</td>
                            <td class="d-none d-md-table-cell">{{ $s->schedule_date->format('M d, Y') }}</td>
                            <td>
                                <div class="fw-medium text-truncate" style="max-width: 150px;">{{ $s->quoted_to }}</div>
                                @if ($s->client_company)
                                    <div class="text-muted small text-truncate" style="max-width: 150px;">
                                        {{ $s->client_company }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $badgeColors = [
                                        'scheduled' => 'bg-primary text-white',
                                        'ongoing' => 'bg-warning text-dark',
                                        'completed' => 'bg-success text-white',
                                        'cancelled' => 'bg-danger text-white',
                                    ];
                                @endphp
                                <span
                                    class="badge {{ $badgeColors[$s->status] ?? 'bg-secondary text-white' }} text-uppercase px-2 py-1"
                                    style="font-size: 0.7rem;">
                                    {{ $s->status }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold">@money($s->total)</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm" role="group">
                                    @if (auth()->user()->hasPermission('schedules.view'))
                                        <a href="{{ route('schedules.show', $s) }}" class="btn btn-outline-secondary"
                                            title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                    @if (auth()->user()->hasPermission('schedules.update'))
                                        <a href="{{ route('schedules.edit', $s) }}" class="btn btn-outline-primary"
                                            title="Update">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger" title="Archive"
                                            data-bs-toggle="modal" data-bs-target="#archiveModal"
                                            data-action="{{ route('schedules.destroy', $s) }}"
                                            data-name="{{ $s->schedule_number }} &ndash; {{ $s->scheduled_to }}">
                                            <i class="bi bi-archive"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-medium">No schedules found</div>
                                <div class="text-muted small">Try adjusting your search query or filters.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $schedules->links() }}</div>

    <div class="modal fade" id="archiveModal" tabindex="-1" aria-labelledby="archiveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="archiveForm" class="modal-content shadow"
                style="background: var(--card); color: var(--ink); border: 1px solid var(--line); border-radius: 1rem;">
                @csrf
                @method('DELETE')
                <div class="modal-body text-center p-4">
                    <div class="mx-auto mb-3 bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px;">
                        <i class="bi bi-archive fs-4"></i>
                    </div>
                    <h5 class="fw-semibold mb-2" id="archiveModalLabel">Archive Schedule?</h5>
                    <div class="fw-medium mb-2" id="archiveName"></div>
                    <p class="text-muted small mb-4">This schedule will be moved to the archive list. Are you sure?</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-archive me-1"></i> Yes, Archive
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('archiveModal').addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                document.getElementById('archiveForm').action = button.dataset.action;
                document.getElementById('archiveName').textContent = button.dataset.name;
            });
        </script>
    @endpush
@endsection
