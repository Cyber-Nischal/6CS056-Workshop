<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_are_shared_across_all_authenticated_regular_users(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $this->actingAs($userB)->post(route('students.store'), [
            'name' => 'Shared Student',
            'email' => 'shared@example.com',
            'phone' => '9811111111',
            'address' => 'Patan',
            'date_of_birth' => '2001-05-10',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('email', 'shared@example.com')->firstOrFail();

        $this->actingAs($userA)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('<tbody id="student-table-body"></tbody>', false);

        $this->actingAs($userA)
            ->getJson(route('students.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Shared Student']);

        $this->actingAs($userA)
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Shared Student');

        $this->actingAs($userA)
            ->get(route('students.edit', $student))
            ->assertOk();

        $this->actingAs($userA)
            ->put(route('students.update', $student), [
                'name' => 'Shared Student Updated',
                'email' => 'shared@example.com',
                'phone' => '9822222222',
                'address' => 'Lalitpur',
                'date_of_birth' => '2001-05-10',
            ])
            ->assertRedirect(route('students.show', $student));

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Shared Student Updated',
        ]);

        $this->actingAs($userA)
            ->delete(route('students.destroy', $student))
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_admin_can_perform_full_student_crud(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('students.store'), [
            'name' => 'Admin Managed Student',
            'email' => 'admin.student@example.com',
            'phone' => '9833333333',
            'address' => 'Bhaktapur',
            'date_of_birth' => '2003-08-20',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('email', 'admin.student@example.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('<tbody id="student-table-body"></tbody>', false);

        $this->actingAs($admin)
            ->getJson(route('students.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Admin Managed Student']);

        $this->actingAs($admin)
            ->get(route('students.show', $student))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('students.update', $student), [
                'name' => 'Admin Updated Student',
                'email' => 'admin.student@example.com',
                'phone' => '9844444444',
                'address' => 'Kathmandu',
                'date_of_birth' => '2003-08-20',
            ])
            ->assertRedirect(route('students.show', $student));

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Admin Updated Student',
        ]);

        $this->actingAs($admin)
            ->delete(route('students.destroy', $student))
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
