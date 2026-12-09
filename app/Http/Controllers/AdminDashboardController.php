<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Display the Admin Dashboard.
     */
    public function index()
    {
        abort_unless(Auth::user()?->isStaff(), 403);
        $totalCourses = Course::count();
        $totalParticipants = Participant::count();
        $totalEnrollments = Enrollment::count();
        $totalUsers = User::count();
        $enrollmentsThisMonth = Enrollment::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $averageEnrollmentsPerCourse = $totalCourses > 0 ? round($totalEnrollments / $totalCourses, 1) : 0;
        $openSeats = (int) Course::where('status', 'open')->sum('quota');
        $occupiedSeats = (int) Enrollment::whereHas('course', fn ($query) => $query->where('status', 'open'))->count();
        $seatOccupancyRate = $openSeats > 0 ? min(100, round(($occupiedSeats / $openSeats) * 100)) : 0;

        $statusCounts = [
            'open' => Course::where('status', 'open')->count(),
            'closed' => Course::where('status', 'closed')->count(),
            'draft' => Course::where('status', 'draft')->count(),
        ];

        $recentEnrollments = Enrollment::with(['participant', 'course'])->latest()->take(5)->get();
        $recentCourses = Course::latest('id')->take(5)->get();

        $enrollmentsByCourse = Course::query()
            ->leftJoin('enrollments', 'courses.id', '=', 'enrollments.course_id')
            ->select('courses.name', 'courses.code')
            ->selectRaw('COUNT(enrollments.id) as enrollment_count')
            ->groupBy('courses.id', 'courses.name', 'courses.code')
            ->orderByDesc('enrollment_count')
            ->limit(8)
            ->get();

        $monthStarts = collect(range(5, 0))->map(fn ($monthsAgo) => now()->startOfMonth()->subMonths($monthsAgo));
        $enrollmentTrend = $monthStarts->map(fn (Carbon $month) => [
            'label' => $month->translatedFormat('M Y'),
            'count' => Enrollment::whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->count(),
        ]);
        $trendMax = max(1, (int) $enrollmentTrend->max('count'));
        $trendPoints = $enrollmentTrend->values()->map(fn ($point, $index) =>
            (20 + ($index * 68)).','. (145 - (min($point['count'], $trendMax) / $trendMax * 120))
        )->implode(' ');

        return view('admin.dashboard', compact(
            'totalCourses',
            'totalParticipants',
            'totalEnrollments',
            'totalUsers',
            'enrollmentsThisMonth',
            'averageEnrollmentsPerCourse',
            'seatOccupancyRate',
            'occupiedSeats',
            'openSeats',
            'statusCounts',
            'recentEnrollments',
            'recentCourses',
            'enrollmentsByCourse',
            'enrollmentTrend',
            'trendMax',
            'trendPoints'
        ));
    }
}
