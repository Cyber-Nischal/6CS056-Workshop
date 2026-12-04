<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CourseOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_gate_allows_owner_and_admin_but_denies_other_users(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $course = $this->createCourseFor($owner, 'Owner Course');

        $this->assertTrue(Gate::forUser($owner)->allows('manage-course', $course));
        $this->assertFalse(Gate::forUser($otherUser)->allows('manage-course', $course));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-course', $course));
    }

    public function test_creating_course_assigns_authenticated_user_and_ignores_submitted_user_id(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($userA)->post(route('courses.store'), [
            'name' => 'Course Owned By A',
            'description' => 'Should ignore spoofed user_id',
            'duration' => 8,
            'fee' => 300.00,
            'difficulty' => 'Medium',
            'is_active' => 1,
            'user_id' => $userB->id,
        ]);

        $response->assertRedirect(route('courses.index'));

        $course = Course::where('name', 'Course Owned By A')->firstOrFail();

        $this->assertSame($userA->id, $course->user_id);
        $this->assertTrue($course->user->is($userA));
        $this->assertTrue($userA->courses->contains($course));
    }

    public function test_users_see_only_their_own_courses_while_admin_sees_all_courses(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createCourseFor($userA, 'User A Private Course');
        $this->createCourseFor($userB, 'User B Private Course');

        $this->actingAs($userA)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('User A Private Course')
            ->assertDontSee('User B Private Course');

        $this->actingAs($userB)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('User B Private Course')
            ->assertDontSee('User A Private Course');

        $this->actingAs($admin)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('User A Private Course')
            ->assertSee('User B Private Course');
    }

    public function test_regular_user_cannot_view_edit_update_or_delete_another_users_course(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $courseA = $this->createCourseFor($userA, 'Alpha Course');
        $courseB = $this->createCourseFor($userB, 'Beta Course');

        $this->actingAs($userA)->get(route('courses.show', $courseB))->assertForbidden();
        $this->actingAs($userA)->get(route('courses.edit', $courseB))->assertForbidden();
        $this->actingAs($userA)->put(route('courses.update', $courseB), [
            'name' => 'Hacked Beta',
            'description' => 'Should fail',
            'duration' => 4,
            'fee' => 100.00,
            'difficulty' => 'Easy',
            'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($userA)->delete(route('courses.destroy', $courseB))->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $courseB->id,
            'name' => 'Beta Course',
            'user_id' => $userB->id,
        ]);

        $this->actingAs($userB)->get(route('courses.show', $courseA))->assertForbidden();
        $this->actingAs($userB)->get(route('courses.edit', $courseA))->assertForbidden();
        $this->actingAs($userB)->put(route('courses.update', $courseA), [
            'name' => 'Hacked Alpha',
            'description' => 'Should fail',
            'duration' => 4,
            'fee' => 100.00,
            'difficulty' => 'Easy',
            'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($userB)->delete(route('courses.destroy', $courseA))->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $courseA->id,
            'name' => 'Alpha Course',
            'user_id' => $userA->id,
        ]);
    }

    public function test_owner_can_view_edit_update_and_delete_their_own_course(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $course = $this->createCourseFor($userA, 'My Course');

        $this->actingAs($userA)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('My Course');

        $this->actingAs($userA)
            ->get(route('courses.edit', $course))
            ->assertOk();

        $this->actingAs($userA)
            ->put(route('courses.update', $course), [
                'name' => 'My Updated Course',
                'description' => 'Updated description',
                'duration' => 10,
                'fee' => 450.00,
                'difficulty' => 'Hard',
                'is_active' => 1,
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'My Updated Course',
            'user_id' => $userA->id,
        ]);

        $this->actingAs($userA)
            ->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_admin_can_view_edit_update_and_delete_any_users_course(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $this->createCourseFor($userA, 'Staff Course');

        $this->actingAs($admin)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Staff Course');

        $this->actingAs($admin)
            ->get(route('courses.edit', $course))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('courses.update', $course), [
                'name' => 'Admin Updated Course',
                'description' => 'Updated by admin',
                'duration' => 12,
                'fee' => 500.00,
                'difficulty' => 'Hard',
                'is_active' => 1,
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Admin Updated Course',
            'user_id' => $userA->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    private function createCourseFor(User $user, string $name): Course
    {
        return $user->courses()->create([
            'name' => $name,
            'description' => 'Course description',
            'duration' => 6,
            'fee' => 200.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
    }
}
