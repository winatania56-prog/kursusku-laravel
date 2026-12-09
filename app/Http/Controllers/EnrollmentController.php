<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    /**
     * Display a listing of the enrollments.
     */
    public function index(Request $request)
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        $enrollments = app(ReportData::class)->query('enrollments', $request)->get();

        return view('enrollments.index', compact('enrollments'));
    }

    /**
     * Show the form for creating a new enrollment.
     */
    public function create()
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        $participants = Participant::orderBy('name')->get();
        $courses = Course::where('status', 'open')->orderBy('name')->get();

        return view('enrollments.create', compact('participants', 'courses'));
    }

    /**
     * Store a newly created enrollment in storage.
     */
    public function store(Request $request)
    {
        abort_unless($request->user()?->isStaff(), 403);
        $request->validate([
            'participant_id' => ['required', 'exists:participants,id'],
            'course_id' => [
                'required',
                'exists:courses,id',
                Rule::unique('enrollments', 'course_id')->where(function ($query) use ($request) {
                    return $query->where('participant_id', $request->participant_id);
                }),
            ],
        ], [
            'course_id.unique' => 'Participant ini sudah terdaftar pada course tersebut.',
        ]);

        Enrollment::create([
            'participant_id' => $request->participant_id,
            'course_id' => $request->course_id,
            'status' => 'registered',
        ]);

        return to_route('enrollments.index')->with('success', 'Enrollment berhasil disimpan.');
    }

    public function destroy(Enrollment $enrollment)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $enrollment->delete();
        return to_route('enrollments.index')->with('success', 'Enrollment berhasil dihapus.');
    }
}
