<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_login_and_register_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Register')
            ->assertDontSee('Log Out');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Register')
            ->assertSee('Login')
            ->assertDontSee('Log Out');
    }

    public function test_user_can_register_with_valid_data_and_receives_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alice Staff',
            'email' => 'alice@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Alice Staff', $user->name);
        $this->assertSame('user', $user->role);
        $this->assertNotSame('Secret123!', $user->password);
        $this->assertTrue(Hash::check('Secret123!', $user->password));
    }

    public function test_registration_ignores_submitted_admin_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Mallory User',
            'email' => 'mallory@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('courses.index'));

        $user = User::where('email', 'mallory@example.com')->firstOrFail();

        $this->assertSame('user', $user->role);
    }

    public function test_registration_rejects_missing_required_fields(): void
    {
        $response = $this->from(route('register'))->post('/register', []);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_email_duplicate_email_and_password_mismatch(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $this->from(route('register'))
            ->post('/register', [
                'name' => 'Bad Email',
                'email' => 'not-an-email',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email']);

        $this->from(route('register'))
            ->post('/register', [
                'name' => 'Duplicate Email',
                'email' => 'existing@example.com',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email']);

        $this->from(route('register'))
            ->post('/register', [
                'name' => 'Mismatch Password',
                'email' => 'fresh@example.com',
                'password' => 'Secret123!',
                'password_confirmation' => 'Different123!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'fresh@example.com']);
    }

    public function test_user_can_login_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->get(route('login'))->assertOk();
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_invalid_login_returns_generic_error_without_revealing_email_existence(): void
    {
        User::factory()->create([
            'email' => 'staff@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $wrongPasswordResponse = $this->from(route('login'))->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'WrongPassword!',
        ]);

        $wrongEmailResponse = $this->from(route('login'))->post('/login', [
            'email' => 'unknown@example.com',
            'password' => 'WrongPassword!',
        ]);

        $wrongPasswordResponse
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);

        $wrongEmailResponse
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);

        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $oldSessionId = session()->getId();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get(route('courses.index'))->assertRedirect(route('login'));
        $this->get(route('students.index'))->assertRedirect(route('login'));
    }

    public function test_unauthenticated_users_cannot_access_courses_or_students_routes(): void
    {
        $owner = User::factory()->create();
        $course = $owner->courses()->create([
            'name' => 'Laravel Security',
            'description' => 'Gates and middleware',
            'duration' => 6,
            'fee' => 250.00,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $student = Student::create([
            'name' => 'Bob Student',
            'email' => 'bob@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'date_of_birth' => '2002-01-15',
        ]);

        $this->get(route('courses.index'))->assertRedirect(route('login'));
        $this->get(route('courses.create'))->assertRedirect(route('login'));
        $this->post(route('courses.store'), [])->assertRedirect(route('login'));
        $this->get(route('courses.show', $course))->assertRedirect(route('login'));
        $this->get(route('courses.edit', $course))->assertRedirect(route('login'));
        $this->put(route('courses.update', $course), [])->assertRedirect(route('login'));
        $this->delete(route('courses.destroy', $course))->assertRedirect(route('login'));

        $this->get(route('students.index'))->assertRedirect(route('login'));
        $this->get(route('students.create'))->assertRedirect(route('login'));
        $this->post(route('students.store'), [])->assertRedirect(route('login'));
        $this->get(route('students.show', $student))->assertRedirect(route('login'));
        $this->get(route('students.edit', $student))->assertRedirect(route('login'));
        $this->put(route('students.update', $student), [])->assertRedirect(route('login'));
        $this->delete(route('students.destroy', $student))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_protected_pages_and_are_redirected_from_guest_routes(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Doe',
            'role' => 'user',
        ]);

        $this->actingAs($user)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Students')
            ->assertSee('Courses')
            ->assertSee('Log Out')
            ->assertSee('Jane Doe');

        $this->actingAs($user)
            ->get(route('students.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect('/');

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect('/');
    }

    public function test_admin_seeder_creates_idempotent_admin_account(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@example.com')->count());

        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('Admin', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));
    }
}
