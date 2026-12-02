<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PublicRegistrationController extends Controller
{
    /**
     * Show the public course registration form.
     */
    public function create()
    {
        $courses = Course::where('status', 'open')
            ->orderBy('id')
            ->get();

        return view('pendaftaran.create', compact('courses'));
    }

    /**
     * Store a public course registration (Participant + Enrollment) atomically.
     */
    public function store(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'course_id.required' => 'Kursus wajib dipilih.',
            'course_id.integer' => 'Pilihan kursus tidak valid.',
            'course_id.exists' => 'Kursus yang dipilih tidak ditemukan.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 120 karakter.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'photo.image' => 'File foto harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $course = Course::findOrFail($validated['course_id']);

        if ($course->status !== 'open') {
            throw ValidationException::withMessages([
                'course_id' => 'Kursus yang dipilih saat ini tidak dibuka untuk pendaftaran.',
            ]);
        }

        if ($course->enrollments()->count() >= $course->quota) {
            throw ValidationException::withMessages([
                'course_id' => 'Kuota peserta untuk kursus ini sudah penuh.',
            ]);
        }

        $normalizedEmail = $validated['email'];
        $uploadedPhotoPath = null;

        try {
            $result = DB::transaction(function () use ($request, $validated, $course, $normalizedEmail, &$uploadedPhotoPath) {
                $participant = Participant::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

                if ($participant) {
                    $alreadyEnrolled = $participant->enrollments()
                        ->where('course_id', $course->id)
                        ->exists();

                    if ($alreadyEnrolled) {
                        throw ValidationException::withMessages([
                            'email' => 'Email ini sudah terdaftar pada kursus yang dipilih.',
                        ]);
                    }
                } else {
                    if ($request->hasFile('photo')) {
                        $uploadedPhotoPath = $request->file('photo')->store('participants', 'public');
                    }

                    $participant = Participant::create([
                        'name' => trim($validated['name']),
                        'email' => $normalizedEmail,
                        'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                            ? trim($validated['phone'])
                            : null,
                        'photo' => $uploadedPhotoPath,
                    ]);
                }

                $enrollment = $participant->enrollments()->create([
                    'course_id' => $course->id,
                    'status' => 'registered',
                ]);

                return [
                    'participant' => $participant,
                    'enrollment' => $enrollment,
                ];
            });
        } catch (\Throwable $e) {
            if ($uploadedPhotoPath && Storage::disk('public')->exists($uploadedPhotoPath)) {
                Storage::disk('public')->delete($uploadedPhotoPath);
            }

            throw $e;
        }

        return redirect()
            ->route('pendaftaran.create')
            ->with('registration_success', [
                'participant_name' => $result['participant']->name,
                'course_name' => $course->name,
                'course_code' => $course->code,
                'status' => $result['enrollment']->status,
            ]);
    }
}
