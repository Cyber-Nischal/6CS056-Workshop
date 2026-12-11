<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop1CrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_crud_routes_work(): void
    {
        $this->get('/students')->assertOk();
        $this->get('/students/create')->assertOk();

        $this->post('/student', [
            'name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'phone' => '9800000001',
            'address' => 'Kathmandu',
            'date_of_birth' => '2002-03-14',
        ])->assertRedirect('/students');

        $student = Student::where('email', 'aarav@example.com')->firstOrFail();

        $this->get('/students')
            ->assertOk()
            ->assertSee('Aarav Sharma');

        $this->get('/students/'.$student->id)
            ->assertOk()
            ->assertSee('Aarav Sharma');

        $this->get('/students/'.$student->id.'/edit')
            ->assertOk();

        $this->put('/students/'.$student->id, [
            'name' => 'Aarav Updated',
            'email' => 'aarav@example.com',
            'phone' => '9800000002',
            'address' => 'Lalitpur',
            'date_of_birth' => '2002-03-14',
        ])->assertRedirect('/students/'.$student->id);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Aarav Updated',
        ]);

        $this->delete('/students/'.$student->id)
            ->assertRedirect('/students');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_course_crud_routes_work(): void
    {
        $this->get('/courses')->assertOk();
        $this->get('/courses/create')->assertOk();

        $this->post('/courses', [
            'name' => 'Web Development',
            'description' => 'Laravel fundamentals',
            'duration' => 12,
            'fee' => 350.00,
            'difficulty' => 'Medium',
            'is_active' => '1',
        ])->assertRedirect('/courses');

        $course = Course::where('name', 'Web Development')->firstOrFail();

        $this->get('/courses')
            ->assertOk()
            ->assertSee('Web Development');

        $this->get('/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Web Development');

        $this->get('/courses/'.$course->id.'/edit')
            ->assertOk();

        $this->put('/courses/'.$course->id, [
            'name' => 'Advanced Web Development',
            'description' => 'Updated syllabus',
            'duration' => 14,
            'fee' => 400.00,
            'difficulty' => 'Hard',
        ])->assertRedirect('/courses/'.$course->id);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Advanced Web Development',
            'is_active' => 0,
        ]);

        $this->delete('/courses/'.$course->id)
            ->assertRedirect('/courses');

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
