<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5SearchAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_search_or_data_endpoints(): void
    {
        $this->get(route('courses.search'))->assertRedirect(route('login'));
        $this->get(route('students.data'))->assertRedirect(route('login'));

        $this->getJson(route('courses.search'))->assertUnauthorized();
        $this->getJson(route('students.data'))->assertUnauthorized();
    }

    public function test_courses_page_includes_search_elements_and_initial_courses(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createCourseFor($user, 'Laravel Basics');

        $this->actingAs($user)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('id="course-search"', false)
            ->assertSee('placeholder="Search by course name..."', false)
            ->assertSee('id="course-results"', false)
            ->assertSee('Laravel Basics');
    }

    public function test_regular_user_can_search_only_their_own_courses(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $this->createCourseFor($userA, 'Laravel Mastery');
        $this->createCourseFor($userA, 'Python Data Science');
        $this->createCourseFor($userB, 'Laravel Secret Course');

        $response = $this->actingAs($userA)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonFragment(['name' => 'Laravel Mastery'])
            ->assertJsonMissing(['name' => 'Python Data Science'])
            ->assertJsonMissing(['name' => 'Laravel Secret Course']);

        $this->assertCount(1, $response->json('courses'));

        $this->actingAs($userA)
            ->getJson(route('courses.search'))
            ->assertOk()
            ->assertJsonCount(2, 'courses')
            ->assertJsonMissing(['name' => 'Laravel Secret Course']);

        $this->actingAs($userA)
            ->getJson(route('courses.search', ['search' => 'NonExistentCourse']))
            ->assertOk()
            ->assertJsonCount(0, 'courses');
    }

    public function test_admin_can_search_across_all_users_courses(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createCourseFor($userA, 'Laravel Essentials');
        $this->createCourseFor($userB, 'Laravel Advanced');
        $this->createCourseFor($userB, 'Java Workshop');

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(2, 'courses')
            ->assertJsonFragment(['name' => 'Laravel Essentials'])
            ->assertJsonFragment(['name' => 'Laravel Advanced'])
            ->assertJsonMissing(['name' => 'Java Workshop']);
    }

    public function test_students_index_renders_empty_table_shell_with_pagination_controls(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Student::create([
            'name' => 'Hidden Initial Student',
            'email' => 'hidden@example.com',
            'phone' => '9800000999',
        ]);

        $this->actingAs($user)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('id="student-search"', false)
            ->assertSee('placeholder="Search students..."', false)
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-page"', false)
            ->assertSee('id="student-next"', false)
            ->assertDontSee('Hidden Initial Student');
    }

    public function test_student_data_endpoint_paginates_records_server_side(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($i = 1; $i <= 25; $i++) {
            Student::create([
                'name' => sprintf('Student %02d', $i),
                'email' => "student{$i}@example.com",
                'phone' => sprintf('980000%04d', $i),
            ]);
        }

        $pageOne = $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');

        $this->assertSame('Student 01', $pageOne->json('students.0.name'));
        $this->assertSame('Student 10', $pageOne->json('students.9.name'));

        $pageTwo = $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 2]))
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');

        $this->assertSame('Student 11', $pageTwo->json('students.0.name'));

        $pageThree = $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 3]))
            ->assertOk()
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(5, 'students');

        $this->assertSame('Student 25', $pageThree->json('students.4.name'));
    }

    public function test_student_data_endpoint_filters_by_name_email_or_phone_and_paginates(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => "John Candidate {$i}",
                'email' => "john{$i}@example.com",
                'phone' => sprintf('981111%04d', $i),
            ]);
        }

        Student::create([
            'name' => 'Sita Gurung',
            'email' => 'sita.unique@institute.test',
            'phone' => '9899887766',
        ]);

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'John', 'page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(10, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'John', 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'sita.unique@institute.test']))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'Sita Gurung']);

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => '9899887766']))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'Sita Gurung']);

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'NobodyMatchesThis']))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(0, 'students');
    }

    private function createCourseFor(User $user, string $name): Course
    {
        return $user->courses()->create([
            'name' => $name,
            'description' => 'Course description',
            'duration' => 6,
            'fee' => 200.00,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);
    }
}
