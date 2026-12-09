<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()?->isStaff(), 403);
        $logs = AuditLog::query()
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->query('action')))
            ->when(in_array($request->query('module'), ['Course', 'Participant', 'Enrollment'], true), fn ($q) => $q->where('module', $request->query('module')))
            ->when($request->filled('search'), fn ($q) => $q->where(function ($sub) use ($request) {
                $term = '%'.trim($request->query('search')).'%';
                $sub->where('user_name', 'like', $term)->orWhere('description', 'like', $term)->orWhere('record_id', 'like', $term);
            }))
            ->latest('created_at')->paginate(20)->withQueryString();
        return view('admin.audit-logs.index', compact('logs'));
    }
}
