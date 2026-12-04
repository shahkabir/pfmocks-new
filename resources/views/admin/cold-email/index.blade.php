@extends('layouts.app')

@section('title', 'Cold Email')

@section('content')
<div class="container-fluid mt-3">

    @foreach(['success' => 'success', 'error' => 'danger'] as $key => $class)
        @if(session($key))
            <div class="alert alert-{{ $class }} alert-dismissible fade show">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    @if(session('import_errors'))
        <div class="alert alert-warning small">
            <strong>Rows that were skipped:</strong>
            <ul class="mb-0">
                @foreach(session('import_errors') as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        {{-- Sending switch --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-envelope-paper me-2"></i>Sending</h6></div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            Status:
                            @if($settings->is_enabled)
                                <span class="badge bg-success fs-6">ON</span>
                            @else
                                <span class="badge bg-secondary fs-6">OFF</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.cold-email.toggle') }}">
                            @csrf
                            <input type="hidden" name="enabled" value="{{ $settings->is_enabled ? 0 : 1 }}">
                            <button type="submit" class="btn btn-sm {{ $settings->is_enabled ? 'btn-outline-danger' : 'btn-success' }}"
                                    onclick="return confirm('{{ $settings->is_enabled ? 'Turn sending off?' : 'Turn sending on? Pending recipients will be emailed every 5 minutes.' }}');">
                                <i class="bi bi-power me-1"></i>{{ $settings->is_enabled ? 'Turn off' : 'Turn on' }}
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.cold-email.settings') }}" class="d-flex align-items-end gap-2">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label small mb-1">Emails per run (every 5 minutes)</label>
                            <input type="number" name="batch_size" min="1" max="500" class="form-control form-control-sm"
                                   value="{{ $settings->batch_size }}">
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                    <div class="small text-muted mt-2">
                        Up to {{ $settings->batch_size * 12 }} emails per hour. Check your mail provider's sending limits.
                    </div>
                </div>
            </div>
        </div>

        {{-- Upload --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-upload me-2"></i>Upload recipients</h6></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.cold-email.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="csv" accept=".csv,text/csv" class="form-control form-control-sm mb-2" required>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-cloud-upload me-1"></i>Upload CSV</button>
                        <a href="{{ route('admin.cold-email.sample') }}" class="btn btn-sm btn-link">Sample CSV</a>
                    </form>
                    <div class="small text-muted mt-2">
                        Headings: <code>email</code>, <code>password</code>, optional <code>name</code>.
                        Each new email is also created as a student who can sign in straight away.
                        Emails that already have an account are skipped, so existing passwords are never changed.
                    </div>
                </div>
            </div>
        </div>

        {{-- Totals and reset --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Totals</h6></div>
                <div class="card-body">
                    <div class="row text-center g-2 mb-3">
                        @foreach(['total' => ['Total', 'dark'], 'sent' => ['Sent', 'success'], 'pending' => ['Pending', 'warning'], 'failed' => ['Failed', 'danger'], 'unsubscribed' => ['Unsubscribed', 'secondary']] as $key => [$label, $color])
                            <div class="col">
                                <div class="fs-5 fw-bold text-{{ $color }}">{{ $stats[$key] }}</div>
                                <div class="small text-muted">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('admin.cold-email.reset') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-warning w-100"
                                onclick="return confirm('Set every recipient back to status 0? While sending is ON, everyone will be emailed again (except unsubscribed recipients).');">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Set all statuses to 0
                        </button>
                    </form>
                    <div class="small text-muted mt-2">
                        Failed means {{ \App\Models\ColdEmail\ColdEmailRecipient::MAX_ATTEMPTS }} unsuccessful attempts; resetting retries them.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Email list --}}
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Email list</h5>
            <select id="statusFilter" class="form-select form-select-sm" style="width:180px">
                <option value="">All</option>
                <option value="pending">Pending</option>
                <option value="sent">Sent</option>
                <option value="failed">Failed</option>
                <option value="unsubscribed">Unsubscribed</option>
            </select>
        </div>
        <div class="card-body">
            <table id="coldEmailTable" class="table table-striped table-bordered table-hover w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Processed status</th>
                        <th>Processed at</th>
                        <th>Created at</th>
                        <th>Last error</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<script>
$(function () {
    const table = $('#coldEmailTable').DataTable({
        serverSide: true,
        processing: true,
        order: [[0, 'desc']],
        ajax: {
            url: '{{ route("admin.cold-email.list") }}',
            data: function (d) { d.status = $('#statusFilter').val(); },
        },
        columns: [
            { data: 'id', name: 'id' },
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'processed_status', name: 'processed_status', searchable: false },
            { data: 'processed_at', name: 'processed_at', searchable: false },
            { data: 'created_at', name: 'created_at', searchable: false },
            { data: 'last_error', name: 'last_error', orderable: false, searchable: false },
        ],
    });

    $('#statusFilter').on('change', function () { table.ajax.reload(); });
});
</script>
@endsection
