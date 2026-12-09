<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ParticipantController extends Controller
{
    /**
     * Display a listing of participants.
     */
    public function index(Request $request)
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        $participants = app(ReportData::class)->query('participants', $request)->paginate(10)->withQueryString();

        return view('admin.participants.index', compact('participants'));
    }

    /**
     * Show the form for creating a new participant.
     */
    public function create()
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        return view('admin.participants.create');
    }

    /**
     * Store a newly created participant in storage.
     */
    public function store(Request $request)
    {
        abort_unless($request->user()?->isStaff(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:120', Rule::unique('participants', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 120 karakter.',
            'email.unique' => 'Email peserta ini sudah terdaftar.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        Participant::create($validated);

        return to_route('admin.participants.index')->with('success', 'Peserta berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified participant.
     */
    public function edit(Participant $participant)
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        return view('admin.participants.edit', compact('participant'));
    }

    /**
     * Update the specified participant in storage.
     */
    public function update(Request $request, Participant $participant)
    {
        abort_unless($request->user()?->isStaff(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:120',
                Rule::unique('participants', 'email')->ignore($participant->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 120 karakter.',
            'email.unique' => 'Email peserta ini sudah terdaftar.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        $participant->update($validated);

        return to_route('admin.participants.index')->with('success', 'Data peserta berhasil diperbarui.');
    }

    /**
     * Remove the specified participant from storage.
     */
    public function destroy(Participant $participant)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $participant->enrollments()->get()->each->delete();
        $participant->delete();

        return to_route('admin.participants.index')->with('success', 'Peserta berhasil dihapus.');
    }
}
