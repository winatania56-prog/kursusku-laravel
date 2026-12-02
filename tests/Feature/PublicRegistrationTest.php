<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_pendaftaran_with_only_open_courses_and_guest_badge(): void
    {
        Course::create([
            'code' => 'OPN-01',
            'name' => 'Kursus Terbuka',
            'fee' => 100000,
            'quota' => 20,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        Course::create([
            'code' => 'CLS-01',
            'name' => 'Kursus Ditutup',
            'fee' => 100000,
            'quota' => 20,
            'start_date' => '2026-12-20',
            'status' => 'closed',
        ]);

        $response = $this->get(route('pendaftaran.create'));

        $response->assertStatus(200);
        $response->assertSee('Pengunjung');
        $response->assertSee('Kursus Terbuka');
        $response->assertDontSee('Kursus Ditutup');
    }

    public function test_guest_can_register_without_login_and_stores_participant_photo_and_enrollment(): void
    {
        Storage::fake('public');

        $course = Course::create([
            'code' => 'PUB-01',
            'name' => 'Laravel Dasar',
            'fee' => 200000,
            'quota' => 10,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        $photo = UploadedFile::fake()->image('peserta.jpg', 300, 300);

        $response = $this->post(route('pendaftaran.store'), [
            'course_id' => $course->id,
            'name' => 'Andi Wijaya',
            'email' => 'Andi.Wijaya@Example.COM',
            'phone' => '08123456789',
            'photo' => $photo,
        ]);

        $response->assertRedirect(route('pendaftaran.create'));
        $response->assertSessionHas('registration_success');

        $participant = Participant::where('email', 'andi.wijaya@example.com')->first();
        $this->assertNotNull($participant);
        $this->assertEquals('Andi Wijaya', $participant->name);
        $this->assertNotNull($participant->photo);
        Storage::disk('public')->assertExists($participant->photo);

        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);
    }

    public function test_guest_registration_rejects_invalid_inputs_and_disallowed_photo_format(): void
    {
        Storage::fake('public');

        $openCourse = Course::create([
            'code' => 'PUB-02',
            'name' => 'UI Design',
            'fee' => 150000,
            'quota' => 10,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        $closedCourse = Course::create([
            'code' => 'PUB-03',
            'name' => 'Closed Course',
            'fee' => 150000,
            'quota' => 10,
            'start_date' => '2026-12-20',
            'status' => 'closed',
        ]);

        // Empty name & invalid email
        $this->post(route('pendaftaran.store'), [
            'course_id' => $openCourse->id,
            'name' => '',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors(['name', 'email']);

        // Non-existent course
        $this->post(route('pendaftaran.store'), [
            'course_id' => 99999,
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
        ])->assertSessionHasErrors(['course_id']);

        // Closed course
        $this->post(route('pendaftaran.store'), [
            'course_id' => $closedCourse->id,
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
        ])->assertSessionHasErrors(['course_id']);

        // Disallowed file format
        $badFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->post(route('pendaftaran.store'), [
            'course_id' => $openCourse->id,
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
            'photo' => $badFile,
        ])->assertSessionHasErrors(['photo']);

        $this->assertDatabaseCount('participants', 0);
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_existing_participant_is_reused_prevents_duplicate_enrollment_and_allows_other_course(): void
    {
        $course1 = Course::create([
            'code' => 'C-101',
            'name' => 'Course Satu',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        $course2 = Course::create([
            'code' => 'C-102',
            'name' => 'Course Dua',
            'fee' => 120000,
            'quota' => 10,
            'start_date' => '2026-12-21',
            'status' => 'open',
        ]);

        $existing = Participant::create([
            'name' => 'Rina Existing',
            'email' => 'rina@example.com',
            'phone' => '08111111111',
        ]);

        // First registration on course1 with uppercase email
        $this->post(route('pendaftaran.store'), [
            'course_id' => $course1->id,
            'name' => 'Nama Baru Diabaikan',
            'email' => 'RINA@EXAMPLE.COM',
        ])->assertRedirect(route('pendaftaran.create'));

        $this->assertDatabaseCount('participants', 1);
        $this->assertEquals('Rina Existing', $existing->fresh()->name);
        $this->assertDatabaseCount('enrollments', 1);

        // Duplicate registration on same course1 must be rejected
        $this->post(route('pendaftaran.store'), [
            'course_id' => $course1->id,
            'name' => 'Rina Existing',
            'email' => 'rina@example.com',
        ])->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('enrollments', 1);

        // Registration on different course2 must succeed
        $this->post(route('pendaftaran.store'), [
            'course_id' => $course2->id,
            'name' => 'Rina Existing',
            'email' => 'rina@example.com',
        ])->assertRedirect(route('pendaftaran.create'));

        $this->assertDatabaseCount('participants', 1);
        $this->assertDatabaseCount('enrollments', 2);
    }

    public function test_transaction_rolls_back_participant_if_enrollment_creation_fails(): void
    {
        Storage::fake('public');

        $course = Course::create([
            'code' => 'TX-01',
            'name' => 'Atomic Course',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        Enrollment::creating(function () {
            throw new \RuntimeException('Simulated enrollment failure');
        });

        try {
            $response = $this->post(route('pendaftaran.store'), [
                'course_id' => $course->id,
                'name' => 'Rollback User',
                'email' => 'rollback@example.com',
                'photo' => UploadedFile::fake()->image('avatar.png'),
            ]);
            $response->assertStatus(500);
        } finally {
            Enrollment::flushEventListeners();
        }

        $this->assertDatabaseMissing('participants', ['email' => 'rollback@example.com']);
        $this->assertDatabaseCount('enrollments', 0);
    }
}
