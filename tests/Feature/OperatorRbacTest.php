<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperatorRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_login_redirects_to_operational_dashboard_and_shows_role_badge(): void
    {
        $operator = User::factory()->create([
            'name' => 'Operator',
            'email' => 'operator@kursusku.test',
            'role' => 'operator',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => 'operator@kursusku.test',
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($operator);
        $response->assertRedirect(route('admin.dashboard'));

        $dashboard = $this->actingAs($operator)->get(route('admin.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Operator');
        $dashboard->assertDontSee('Manajemen Pengguna');
    }

    public function test_admin_navbar_shows_admin_role_badge_and_user_management_link(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Admin');
        $response->assertSee('Manajemen Pengguna');
    }

    public function test_operator_can_create_and_edit_course_but_cannot_delete_course(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get(route('courses.create'))->assertStatus(200);

        $store = $this->actingAs($operator)->post(route('courses.store'), [
            'code' => 'OP-101',
            'name' => 'Kursus Operasional',
            'description' => 'Deskripsi kursus',
            'fee' => 250000,
            'quota' => 20,
            'start_date' => '2026-12-15',
            'status' => 'open',
        ]);
        $store->assertRedirect(route('courses.index'));

        $course = Course::where('code', 'OP-101')->firstOrFail();

        $this->actingAs($operator)->get(route('courses.edit', $course))->assertStatus(200);
        $this->actingAs($operator)->put(route('courses.update', $course), [
            'code' => 'OP-101',
            'name' => 'Kursus Operasional Updated',
            'description' => 'Updated',
            'fee' => 300000,
            'quota' => 25,
            'start_date' => '2026-12-15',
            'status' => 'open',
        ])->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Kursus Operasional Updated']);

        // Direct DELETE request by Operator must be 403 Forbidden
        $this->actingAs($operator)->delete(route('courses.destroy', $course))->assertForbidden();
        $this->assertDatabaseHas('courses', ['id' => $course->id]);

        // Course UI hides Hapus button for Operator
        $index = $this->actingAs($operator)->get(route('courses.index'));
        $index->assertSee('Edit');
        $index->assertDontSee('Hapus</button>', false);
    }

    public function test_operator_can_crud_participant_except_delete(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get(route('admin.participants.create'))->assertStatus(200);

        $this->actingAs($operator)->post(route('admin.participants.store'), [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081234567890',
        ])->assertRedirect(route('admin.participants.index'));

        $participant = Participant::where('email', 'siti@example.com')->firstOrFail();

        // Duplicate email rejected
        $this->actingAs($operator)->post(route('admin.participants.store'), [
            'name' => 'Siti Duplikat',
            'email' => 'siti@example.com',
        ])->assertSessionHasErrors('email');

        // Operator can edit participant
        $this->actingAs($operator)->get(route('admin.participants.edit', $participant))->assertStatus(200);
        $this->actingAs($operator)->put(route('admin.participants.update', $participant), [
            'name' => 'Siti Aminah Updated',
            'email' => 'siti@example.com',
            'phone' => '089876543210',
        ])->assertRedirect(route('admin.participants.index'));

        $this->assertDatabaseHas('participants', ['id' => $participant->id, 'name' => 'Siti Aminah Updated']);

        // Operator cannot delete participant
        $this->actingAs($operator)->delete(route('admin.participants.destroy', $participant))->assertForbidden();
        $this->assertDatabaseHas('participants', ['id' => $participant->id]);
    }

    public function test_admin_can_delete_course_and_participant(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::create([
            'code' => 'ADM-01',
            'name' => 'Admin Course',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-10',
            'status' => 'open',
        ]);
        $participant = Participant::create([
            'name' => 'Peserta Test',
            'email' => 'peserta.test@example.com',
        ]);

        $this->actingAs($admin)->delete(route('courses.destroy', $course))->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);

        $this->actingAs($admin)->delete(route('admin.participants.destroy', $participant))->assertRedirect(route('admin.participants.index'));
        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
    }

    public function test_operator_can_view_and_create_enrollment(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $course = Course::create([
            'code' => 'ENR-01',
            'name' => 'Enrollment Course',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-10',
            'status' => 'open',
        ]);
        $participant = Participant::create([
            'name' => 'Peserta Enr',
            'email' => 'enr@example.com',
        ]);

        $this->actingAs($operator)->get(route('enrollments.index'))->assertStatus(200);
        $this->actingAs($operator)->get(route('enrollments.create'))->assertStatus(200);

        $this->actingAs($operator)->post(route('enrollments.store'), [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
        ])->assertRedirect(route('enrollments.index'));

        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_operator_cannot_access_admin_user_management_routes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($operator)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($operator)->post(route('admin.users.store'), [
            'name' => 'Fake Admin',
            'email' => 'fake@example.com',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertForbidden();
        $this->actingAs($operator)->patch(route('admin.users.role', $target), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($operator)->delete(route('admin.users.destroy', $target))->assertForbidden();
    }

    public function test_admin_can_create_and_manage_staff_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Staff Baru',
            'email' => 'staff.baru@kursusku.test',
            'role' => 'operator',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
        ])->assertRedirect();

        $staff = User::where('email', 'staff.baru@kursusku.test')->firstOrFail();
        $this->assertEquals('operator', $staff->role);
        $this->assertTrue(Hash::check('StaffPass123!', $staff->password));

        $this->actingAs($admin)->patch(route('admin.users.role', $staff), [
            'role' => 'admin',
        ])->assertRedirect();
        $this->assertEquals('admin', $staff->fresh()->role);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $staff))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_operator_can_update_own_profile_and_password(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'password' => Hash::make('OldOpPass123!'),
        ]);

        $this->actingAs($operator)->put(route('profile.update'), [
            'name' => 'Operator Updated',
            'email' => $operator->email,
        ])->assertRedirect();

        $this->assertEquals('Operator Updated', $operator->fresh()->name);

        $this->actingAs($operator)->put(route('profile.password.update'), [
            'current_password' => 'OldOpPass123!',
            'password' => 'NewOpPass123!',
            'password_confirmation' => 'NewOpPass123!',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('NewOpPass123!', $operator->fresh()->password));
    }
}
