@extends('layouts.app')

@section('title', 'Audit Aktivitas — KursusKu')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="small text-decoration-none">&larr; Dashboard</a>
            <h1 class="h2 fw-bold mt-2 mb-1">Audit Aktivitas</h1>
            <p class="text-muted mb-0">Riwayat perubahan data Course, Participant, dan Enrollment oleh staf.</p>
        </div>
    </div>

    <form method="GET" class="card card-body border-0 shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="search">Pencarian</label><input id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Nama staf, deskripsi, atau ID record"></div>
            <div class="col-md-3"><label class="form-label" for="module">Modul</label><select id="module" name="module" class="form-select"><option value="">Semua modul</option>@foreach (['Course', 'Participant', 'Enrollment'] as $module)<option value="{{ $module }}" @selected(request('module') === $module)>{{ $module }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label" for="action">Aksi</label><select id="action" name="action" class="form-select"><option value="">Semua aksi</option>@foreach (['CREATE', 'UPDATE', 'DELETE'] as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Filter</button><a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Modul</th><th>Record</th><th>Deskripsi</th><th>IP Address</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr><td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $log->user_name }}</td><td>{{ ucfirst($log->user_role) }}</td><td><span class="badge {{ $log->action === 'DELETE' ? 'bg-danger' : ($log->action === 'CREATE' ? 'bg-success' : 'bg-primary') }}">{{ $log->action }}</span></td><td>{{ $log->module }}</td><td>#{{ $log->record_id ?? '-' }}</td><td>{{ $log->description }}</td><td>{{ $log->ip_address ?? '-' }}</td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-5">Belum ada aktivitas yang cocok dengan filter.</td></tr>
        @endforelse
        </tbody>
    </table></div><div class="card-footer bg-white">{{ $logs->links() }}</div></div>
</div>
@endsection
