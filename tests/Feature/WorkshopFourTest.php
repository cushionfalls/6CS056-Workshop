<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkshopFourTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data_and_receives_default_student_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Student Alice',
            'email' => 'alice@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Secret@123', $user->password);
        $this->assertTrue(Hash::check('Secret@123', $user->password));
    }

    public function test_registration_rejects_self_assigned_admin_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('courses.index'));
        $user = User::where('email', 'sneaky@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
    }

    public function test_registration_validation_errors(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        // Missing fields
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        // Invalid email and mismatched password confirmation
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'Secret@123',
            'password_confirmation' => 'Different@123',
        ])->assertSessionHasErrors(['email', 'password']);

        // Duplicate email
        $this->post('/register', [
            'name' => 'Duplicate User',
            'email' => 'taken@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'email' => 'bob@example.com',
            'password' => 'Secret@123',
            'role' => 'student',
        ]);

        $this->get('/login')->assertStatus(200);
        $initialSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'bob@example.com',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($initialSessionId, session()->getId());
    }

    public function test_invalid_login_is_rejected_without_leaking_user_existence(): void
    {
        User::factory()->create([
            'email' => 'bob@example.com',
            'password' => 'Secret@123',
        ]);

        $wrongPassword = $this->post('/login', [
            'email' => 'bob@example.com',
            'password' => 'WrongPassword',
        ]);
        $wrongPassword->assertSessionHasErrors('email');
        $this->assertGuest();
        $msgWrongPass = session('errors')->first('email');

        $unknownEmail = $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'WrongPassword',
        ]);
        $unknownEmail->assertSessionHasErrors('email');
        $this->assertGuest();
        $msgUnknownEmail = session('errors')->first('email');

        $this->assertSame($msgWrongPass, $msgUnknownEmail);
    }

    public function test_protected_routes_require_authentication(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $admin->courses()->create([
            'name' => 'Protected Course',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $student = Student::create([
            'name' => 'Protected Student',
            'email' => 'student.prot@example.com',
            'phone' => '9800000000',
        ]);

        $protectedGets = [
            '/courses',
            '/courses/create',
            "/courses/{$course->id}",
            "/courses/{$course->id}/edit",
            '/students',
            '/students/create',
            "/students/{$student->id}",
            "/students/{$student->id}/edit",
        ];

        foreach ($protectedGets as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }

        $this->post('/courses', [])->assertRedirect(route('login'));
        $this->put("/courses/{$course->id}", [])->assertRedirect(route('login'));
        $this->delete("/courses/{$course->id}")->assertRedirect(route('login'));
        $this->post('/students', [])->assertRedirect(route('login'));
        $this->put("/students/{$student->id}", [])->assertRedirect(route('login'));
        $this->delete("/students/{$student->id}")->assertRedirect(route('login'));
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_logout_invalidates_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create([
            'password' => 'Secret@123',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Secret@123',
        ])->assertRedirect(route('courses.index'));

        $oldSessionId = session()->getId();

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/students')->assertRedirect(route('login'));
    }

    public function test_navbar_displays_correct_links_for_guest_and_authenticated_users(): void
    {
        // Guest sees Register and Login, not Courses / Students / Log Out
        $guestResponse = $this->get('/');
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee('Register');
        $guestResponse->assertSee('Login');
        $guestResponse->assertDontSee('Log Out');
        $guestResponse->assertDontSee(route('courses.index'));

        // Authenticated user sees Courses, Students, role label, and POST Log Out form
        $user = User::factory()->create(['role' => 'student']);
        $authResponse = $this->actingAs($user)->get('/');
        $authResponse->assertStatus(200);
        $authResponse->assertSee('Courses');
        $authResponse->assertSee('Students');
        $authResponse->assertSee('(student)');
        $authResponse->assertSee('Log Out');
        $authResponse->assertSee(route('logout'));
        $authResponse->assertDontSee(route('login'));
        $authResponse->assertDontSee(route('register'));
    }

    public function test_course_owner_id_is_set_from_authenticated_admin_not_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($admin)->post('/courses', [
            'name' => 'Laravel Security',
            'description' => 'Gates and auth',
            'duration' => 6,
            'fee' => 250.00,
            'difficulty' => 'Medium',
            'is_active' => '1',
            'user_id' => $studentUser->id, // spoofed user_id must be ignored
        ]);

        $response->assertRedirect(route('courses.index'));
        $course = Course::where('name', 'Laravel Security')->firstOrFail();
        $this->assertSame($admin->id, $course->user_id);
    }

    public function test_student_has_read_only_access_to_courses_and_cannot_mutate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        $course = $admin->courses()->create([
            'name' => 'Admin Published Course',
            'duration' => 5,
            'fee' => 200,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        // Student can view course list and details without Create/Edit/Delete UI
        $listResponse = $this->actingAs($studentUser)->get('/courses');
        $listResponse->assertStatus(200)
            ->assertSee('Admin Published Course')
            ->assertDontSee('Create Course')
            ->assertDontSee(route('courses.edit', $course));

        $this->actingAs($studentUser)->get("/courses/{$course->id}")
            ->assertStatus(200)
            ->assertSee('Admin Published Course')
            ->assertDontSee('Edit Course');

        // Student is blocked (403) from creating, editing, updating, or deleting courses
        $this->actingAs($studentUser)->get('/courses/create')->assertStatus(403);
        $this->actingAs($studentUser)->post('/courses', [
            'name' => 'Unauthorized Course',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ])->assertStatus(403);
        $this->actingAs($studentUser)->get("/courses/{$course->id}/edit")->assertStatus(403);
        $this->actingAs($studentUser)->put("/courses/{$course->id}", [
            'name' => 'Hijacked',
            'duration' => 1,
            'fee' => 10,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ])->assertStatus(403);
        $this->actingAs($studentUser)->delete("/courses/{$course->id}")->assertStatus(403);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Admin Published Course',
        ]);
        $this->assertDatabaseMissing('courses', [
            'name' => 'Unauthorized Course',
        ]);
    }

    public function test_student_has_read_only_access_to_students_and_cannot_mutate(): void
    {
        $studentUser = User::factory()->create(['role' => 'student']);
        $record = Student::create([
            'name' => 'Enrolled Student',
            'email' => 'enrolled@example.com',
            'phone' => '9811111111',
        ]);

        // Student can view student pages without Create/Edit controls
        $this->actingAs($studentUser)->get('/students')
            ->assertStatus(200)
            ->assertDontSee('Create Student');
        $this->actingAs($studentUser)->getJson('/students/data')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Enrolled Student']);
        $this->actingAs($studentUser)->get("/students/{$record->id}")
            ->assertStatus(200)
            ->assertSee('Enrolled Student')
            ->assertDontSee('Edit Student');

        // Student is blocked (403) from creating, editing, updating, or deleting student records
        $this->actingAs($studentUser)->get('/students/create')->assertStatus(403);
        $this->actingAs($studentUser)->post('/students', [
            'name' => 'Unauthorized Student',
            'email' => 'unauth.student@example.com',
            'phone' => '9822222222',
        ])->assertStatus(403);
        $this->actingAs($studentUser)->get("/students/{$record->id}/edit")->assertStatus(403);
        $this->actingAs($studentUser)->put("/students/{$record->id}", [
            'name' => 'Modified Name',
            'email' => 'enrolled@example.com',
            'phone' => '9899999999',
        ])->assertStatus(403);
        $this->actingAs($studentUser)->delete("/students/{$record->id}")->assertStatus(403);

        $this->assertDatabaseHas('students', [
            'id' => $record->id,
            'name' => 'Enrolled Student',
        ]);
    }

    public function test_admin_seeder_and_admin_full_access(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class); // Idempotent

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));

        $course = $admin->courses()->create([
            'name' => 'Course Alpha',
            'duration' => 6,
            'fee' => 350,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        // Admin has full CRUD on courses
        $this->actingAs($admin)->get('/courses')
            ->assertStatus(200)
            ->assertSee('Course Alpha')
            ->assertSee('Create Course');
        $this->actingAs($admin)->get("/courses/{$course->id}")->assertStatus(200)->assertSee('Edit Course');
        $this->actingAs($admin)->get("/courses/{$course->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->put("/courses/{$course->id}", [
            'name' => 'Course Updated By Admin',
            'duration' => 9,
            'fee' => 400,
            'difficulty' => 'Hard',
            'is_active' => '1',
        ])->assertRedirect(route('courses.show', $course));
        $this->actingAs($admin)->delete("/courses/{$course->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);

        // Admin has full CRUD on students
        $this->actingAs($admin)->get('/students')
            ->assertStatus(200)
            ->assertSee('Create Student');
        $this->actingAs($admin)->post('/students', [
            'name' => 'Admin Managed Student',
            'email' => 'admin.student@example.com',
            'phone' => '9812345678',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('email', 'admin.student@example.com')->firstOrFail();
        $this->actingAs($admin)->get("/students/{$student->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->delete("/students/{$student->id}")->assertRedirect(route('students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
