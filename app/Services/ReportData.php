<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReportData
{
    public function query(string $module, Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));

        return match ($module) {
            'courses' => Course::query()
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
                ->when(in_array($request->query('status'), ['open', 'closed', 'draft'], true), fn (Builder $q) => $q->where('status', $request->query('status')))
                ->latest('id'),
            'participants' => Participant::query()
                ->withCount('enrollments')
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->latest('id'),
            'enrollments' => Enrollment::query()
                ->with(['participant', 'course'])
                ->when($search !== '', fn (Builder $q) => $q->whereHas('participant', fn (Builder $p) => $p
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('course', fn (Builder $c) => $c
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")))
                ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->query('status')))
                ->latest('id'),
            default => throw new InvalidArgumentException('Jenis laporan tidak valid.'),
        };
    }

    public function headers(string $module): array
    {
        return match ($module) {
            'courses' => ['ID', 'Kode Kursus', 'Nama Kursus', 'Biaya (Rp)', 'Kuota', 'Tanggal Mulai', 'Status'],
            'participants' => ['ID', 'Nama Peserta', 'Email', 'Telepon', 'Jumlah Kursus', 'Tanggal Daftar'],
            'enrollments' => ['ID', 'Nama Peserta', 'Email Peserta', 'Nama Kursus', 'Kode Kursus', 'Status', 'Tanggal Enrollment'],
            default => [],
        };
    }

    public function row(string $module, object $record): array
    {
        return match ($module) {
            'courses' => [$record->id, $record->code, $record->name, $record->fee, $record->quota, $record->start_date?->format('Y-m-d'), $record->status],
            'participants' => [$record->id, $record->name, $record->email, $record->phone, $record->enrollments_count, $record->created_at?->format('Y-m-d H:i:s')],
            'enrollments' => [$record->id, $record->participant?->name, $record->participant?->email, $record->course?->name, $record->course?->code, $record->status, $record->created_at?->format('Y-m-d H:i:s')],
            default => [],
        };
    }

    public function filterSummary(string $module, Request $request): array
    {
        $summary = [];
        if ($request->filled('search')) $summary['Pencarian'] = trim((string) $request->query('search'));
        if ($module === 'courses') {
            $summary['Status kursus'] = match ($request->query('status')) {
                'open' => 'Dibuka', 'closed' => 'Ditutup', 'draft' => 'Draf', default => 'Semua status',
            };
        }
        if ($module === 'enrollments') {
            $summary['Status enrollment'] = $request->query('status') ?: 'Semua status';
        }
        return $summary ?: ['Filter' => 'Semua data'];
    }
}
