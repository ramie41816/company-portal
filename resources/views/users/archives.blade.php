@extends('layouts.user')

@section('user_content')
    <div class="page-head mb-4 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-archive"></i> Archived Users</h2>
            <div class="sub">View and manage inactive or archived system user accounts.</div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="background: var(--card); border-radius: 0.75rem;">
        <div class="card-body">
            <form action="{{ route('users.archives') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md">
                    <label class="form-label small fw-semibold text-muted">Search keyword</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control border-start-0"
                            placeholder="Name, email...">
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted">Role</label>
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        @foreach ($roles as $option)
                            <option value="{{ $option->name }}" @selected(($role ?? '') === $option->name)>{{ $option->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-filter">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                </div>
            </form>
            @if (request()->anyFilled(['search', 'role']))
                <div class="mt-2">
                    <a href="{{ route('users.archives') }}" class="small text-decoration-none text-danger">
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
                        <th>Name</th>
                        <th>Email</th>
                        <th class="d-none d-md-table-cell">Role</th>
                        <th>Status</th>
                        <th class="d-none d-lg-table-cell">Gender</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-semibold text-brand">{{ $user->userInfo?->full_name ?? '—' }}</td>
                            <td class="text-muted text-truncate" style="max-width: 150px;">{{ $user->email }}</td>
                            <td class="d-none d-md-table-cell">
                                @forelse ($user->roles as $userRole)
                                    <span class="badge bg-secondary" style="font-size: 0.7rem;">{{ $userRole->display_name }}</span>
                                @empty
                                    <span class="badge bg-secondary" style="font-size: 0.7rem;">No Role</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="badge bg-danger" style="font-size: 0.7rem;">Archived</span>
                            </td>
                            <td class="d-none d-lg-table-cell">{{ $user->userInfo?->gender ?? '—' }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-sm btn-outline-success" title="Restore User"
                                        data-bs-toggle="modal" data-bs-target="#restoreModal"
                                        data-action="{{ route('users.restore', $user->id) }}"
                                        data-name="{{ $user->userInfo?->full_name ?? $user->email }}">
                                        <i class="bi bi-arrow-counterclockwise"></i> Restore
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Permanently"
                                        data-bs-toggle="modal" data-bs-target="#forceDeleteModal"
                                        data-action="{{ route('users.force-delete', $user->id) }}"
                                        data-name="{{ $user->userInfo?->full_name ?? $user->email }}">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-archive fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-medium">No archived users found</div>
                                <div class="text-muted small">Inactive or disabled user accounts will appear here.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="restoreModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="restoreForm" class="modal-content shadow"
                style="background: var(--card); color: var(--ink); border: 1px solid var(--line); border-radius: 1rem;">
                @csrf
                @method('PUT')
                <div class="modal-body text-center p-4">
                    <div class="mx-auto mb-3"
                        style="width: 60px; height: 60px; border-radius: 50%; display: grid; place-items: center; font-size: 1.6rem; background: rgba(25, 135, 84, .15); color: #198754;">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </div>
                    <h5 class="fw-semibold mb-2">Restore user account?</h5>
                    <div class="fw-medium mb-2 text-muted" id="restoreName"></div>
                    <p class="text-muted small mb-4">This user will be restored to active status and regain portal access.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4">Yes, Restore</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="forceDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="forceDeleteForm" class="modal-content shadow"
                style="background: var(--card); color: var(--ink); border: 1px solid var(--line); border-radius: 1rem;">
                @csrf
                @method('DELETE')
                <div class="modal-body text-center p-4">
                    <div class="mx-auto mb-3 bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px;">
                        <i class="bi bi-trash fs-4"></i>
                    </div>
                    <h5 class="fw-semibold mb-2">Permanently delete user?</h5>
                    <div class="fw-medium mb-2 text-muted" id="forceDeleteName"></div>
                    <p class="text-muted small mb-4">This action is irreversible and will completely delete the user
                        profile and credentials from the database.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-trash me-1"></i> Delete Permanently
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="mt-3">{{ $users->links() }}</div>

    @push('scripts')
        <script>
            const restoreModal = document.getElementById('restoreModal');
            if (restoreModal) {
                restoreModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('restoreForm').action = button.getAttribute('data-action');
                    document.getElementById('restoreName').textContent = button.getAttribute('data-name');
                });
            }

            const forceDeleteModal = document.getElementById('forceDeleteModal');
            if (forceDeleteModal) {
                forceDeleteModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('forceDeleteForm').action = button.getAttribute('data-action');
                    document.getElementById('forceDeleteName').textContent = button.getAttribute('data-name');
                });
            }
        </script>
    @endpush
@endsection
