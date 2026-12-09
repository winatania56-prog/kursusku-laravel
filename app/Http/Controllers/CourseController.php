<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $courses = app(ReportData::class)->query('courses', $request)->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return view('courses.partials.table', compact('courses'));
        }

        return view('courses.index', compact('courses'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        return view('courses.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourseRequest $request)
    {
        abort_unless($request->user()?->isStaff(), 403);

        Course::create($request->validated());

        return to_route('courses.index')->with('success', 'Kursus berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Course $course)
    {
        return view('courses.show', compact('course'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Course $course)
    {
        abort_unless(Auth::user()?->isStaff(), 403);

        return view('courses.edit', compact('course'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourseRequest $request, Course $course)
    {
        abort_unless($request->user()?->isStaff(), 403);

        $course->update($request->validated());

        return to_route('courses.show', $course)->with('success', 'Kursus berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Course $course)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $course->enrollments()->get()->each->delete();
        $course->delete();

        return to_route('courses.index')->with('success', 'Kursus berhasil dihapus.');
    }
}
