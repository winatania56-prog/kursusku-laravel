<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-success" href="{{ route('reports.export', ['module' => $module, 'format' => 'csv'] + request()->except('page')) }}">Unduh CSV</a>
    <a class="btn btn-sm btn-outline-danger" href="{{ route('reports.export', ['module' => $module, 'format' => 'pdf'] + request()->except('page')) }}">Unduh PDF</a>
</div>
