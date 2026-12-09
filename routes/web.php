<?php

use App\Http\Controllers\Admin\ParticipantController as AdminParticipantController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\UserDashboardController;
use App\Models\Course;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Guest, User, Admin)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show')->whereNumber('course');

Route::get('/courses/{course}/availability', function ($course) {
    if (!is_numeric($course)) {
        abort(404, 'Kursus tidak ditemukan.');
    }

    $courseModel = Course::find((int) $course);

    if (!$courseModel) {
        abort(404, 'Kursus tidak ditemukan.');
    }

    return response()->json([
        'id' => $courseModel->id,
        'code' => $courseModel->code,
        'name' => $courseModel->name,
        'quota' => (int) $courseModel->quota,
        'status' => $courseModel->status,
    ]);
})->name('courses.availability');

Route::get('/pendaftaran', [PublicRegistrationController::class, 'create'])->name('pendaftaran.create');
Route::post('/pendaftaran', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pendaftaran.store');

Route::get('/reports/{module}/export/{format}', [ReportExportController::class, 'export'])
    ->whereIn('module', ['courses', 'participants', 'enrollments'])
    ->whereIn('format', ['csv', 'pdf'])
    ->middleware(['auth', 'role:admin,operator'])
    ->name('reports.export');

/*
|--------------------------------------------------------------------------
| Guest Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes (All Logged-In Users)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/my-enrollments', [UserDashboardController::class, 'enrollments'])->name('user.enrollments');
});

/*
|--------------------------------------------------------------------------
| User-Only Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Operational Staff Routes (Admin & Operator)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,operator'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');

    // Manajemen Kursus (Create, Store, Edit, Update)
    Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
    Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');

    // Manajemen Enrollment (Laporan & Tambah Relasi)
    Route::resource('enrollments', EnrollmentController::class)->only(['index', 'create', 'store']);
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

    // Manajemen Peserta (Index, Create, Store, Edit, Update)
    Route::get('/admin/participants', [AdminParticipantController::class, 'index'])->name('admin.participants.index');
    Route::get('/admin/participants/create', [AdminParticipantController::class, 'create'])->name('admin.participants.create');
    Route::post('/admin/participants', [AdminParticipantController::class, 'store'])->name('admin.participants.store');
    Route::get('/admin/participants/{participant}/edit', [AdminParticipantController::class, 'edit'])->name('admin.participants.edit');
    Route::put('/admin/participants/{participant}', [AdminParticipantController::class, 'update'])->name('admin.participants.update');
});

/*
|--------------------------------------------------------------------------
| Admin-Only Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->group(function () {
    // Penghapusan Kursus & Peserta khusus Admin
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');
    Route::delete('/admin/participants/{participant}', [AdminParticipantController::class, 'destroy'])->name('admin.participants.destroy');

    // Manajemen Pengguna (Admin & Operator)
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::patch('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
    Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
});
