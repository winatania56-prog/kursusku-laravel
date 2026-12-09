<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditTrailObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'CREATE');
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'UPDATE');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'DELETE');
    }

    private function record(Model $model, string $action): void
    {
        $actor = Auth::user();

        if (! $actor || ! $actor->isStaff()) {
            return;
        }

        $module = class_basename($model);
        $identity = match ($module) {
            'Course' => $model->name ?? $model->getOriginal('name'),
            'Participant' => $model->name ?? $model->getOriginal('name'),
            'Enrollment' => 'Enrollment peserta #'.$model->participant_id.' pada kursus #'.$model->course_id,
            default => 'record #'.$model->getKey(),
        };

        $verb = match ($action) {
            'CREATE' => 'Membuat',
            'UPDATE' => 'Mengubah',
            default => 'Menghapus',
        };

        AuditLog::create([
            'user_id' => $actor->id,
            'user_name' => $actor->name,
            'user_role' => $actor->role,
            'action' => $action,
            'module' => $module,
            'record_id' => $model->getKey(),
            'description' => $verb.' '.$module.' '.$identity,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
