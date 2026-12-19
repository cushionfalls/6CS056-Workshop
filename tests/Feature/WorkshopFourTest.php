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

    public function test_user_can_register_with_valid_data_and_receives_default_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Staff Alice',
            'email' => 'alice@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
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
        $this->assertSame('user', $user->role);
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
            'role' => 'user',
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
        $user = User::factory()->create(['role' => 'user']);
        $course = $user->courses()->create([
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
        $user = User::factory()->create(['role' => 'user']);
        $authResponse = $this->actingAs($user)->get('/');
        $authResponse->assertStatus(200);
        $authResponse->assertSee('Courses');
        $authResponse->assertSee('Students');
        $authResponse->assertSee('(user)');
        $authResponse->assertSee('Log Out');
        $authResponse->assertSee(route('logout'));
        $authResponse->assertDontSee(route('login'));
        $authResponse->assertDontSee(route('register'));
    }

    public function test_course_owner_id_is_set_from_authenticated_user_not_request(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($userA)->post('/courses', [
            'name' => 'Laravel Security',
            'description' => 'Gates and auth',
            'duration' => 6,
            'fee' => 250.00,
            'difficulty' => 'Medium',
            'is_active' => '1',
            'user_id' => $userB->id, // spoofed user_id must be ignored
        ]);

        $response->assertRedirect(route('courses.index'));
        $course = Course::where('name', 'Laravel Security')->firstOrFail();
        $this->assertSame($userA->id, $course->user_id);
    }

    public function test_owner_isolation_and_own_course_crud_for_staff_users(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $courseA = $userA->courses()->create([
            'name' => 'User A Private Course',
            'duration' => 5,
            'fee' => 200,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $courseB = $userB->courses()->create([
            'name' => 'User B Private Course',
            'duration' => 8,
            'fee' => 300,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        // User B sees only User B's course and can view, edit, update, and delete it
        $this->actingAs($userB)->get('/courses')
            ->assertStatus(200)
            ->assertSee('Create Course')
            ->assertSee('User B Private Course')
            ->assertDontSee('User A Private Course');

        $this->actingAs($userB)->get("/courses/{$courseB->id}")
            ->assertStatus(200)
            ->assertSee('Edit Course');
        $this->actingAs($userB)->get("/courses/{$courseB->id}/edit")->assertStatus(200);
        $this->actingAs($userB)->put("/courses/{$courseB->id}", [
            'name' => 'User B Updated Course',
            'duration' => 10,
            'fee' => 350,
            'difficulty' => 'Medium',
            'is_active' => '1',
        ])->assertRedirect(route('courses.show', $courseB));

        // User B cannot view, edit, update, or delete User A's course
        $this->actingAs($userB)->get("/courses/{$courseA->id}")->assertStatus(403);
        $this->actingAs($userB)->get("/courses/{$courseA->id}/edit")->assertStatus(403);
        $this->actingAs($userB)->put("/courses/{$courseA->id}", [
            'name' => 'Hijacked',
            'duration' => 1,
            'fee' => 10,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ])->assertStatus(403);
        $this->actingAs($userB)->delete("/courses/{$courseA->id}")->assertStatus(403);

        $this->assertDatabaseHas('courses', [
            'id' => $courseA->id,
            'name' => 'User A Private Course',
        ]);

        // User B can delete User B's own course
        $this->actingAs($userB)->delete("/courses/{$courseB->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $courseB->id]);
    }

    public function test_admin_seeder_and_admin_full_access(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class); // Idempotent

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));

        $userA = User::factory()->create(['role' => 'user']);
        $courseA = $userA->courses()->create([
            'name' => 'Staff Course Alpha',
            'duration' => 6,
            'fee' => 350,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        // Admin can create courses and view all courses
        $this->actingAs($admin)->post('/courses', [
            'name' => 'Admin Created Course',
            'duration' => 4,
            'fee' => 200,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ])->assertRedirect(route('courses.index'));

        $this->actingAs($admin)->get('/courses')
            ->assertStatus(200)
            ->assertSee('Staff Course Alpha')
            ->assertSee('Admin Created Course')
            ->assertSee('Create Course');

        // Admin can view, edit, update, and delete any user's course
        $this->actingAs($admin)->get("/courses/{$courseA->id}")->assertStatus(200)->assertSee('Edit Course');
        $this->actingAs($admin)->get("/courses/{$courseA->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->put("/courses/{$courseA->id}", [
            'name' => 'Staff Course Updated By Admin',
            'duration' => 9,
            'fee' => 400,
            'difficulty' => 'Hard',
            'is_active' => '1',
        ])->assertRedirect(route('courses.show', $courseA));

        $this->assertDatabaseHas('courses', [
            'id' => $courseA->id,
            'name' => 'Staff Course Updated By Admin',
            'user_id' => $userA->id,
        ]);

        $this->actingAs($admin)->delete("/courses/{$courseA->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $courseA->id]);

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
        $this->actingAs($admin)->get("/students/{$student->id}")->assertStatus(200)->assertSee('Edit Student');
        $this->actingAs($admin)->get("/students/{$student->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->put("/students/{$student->id}", [
            'name' => 'Admin Updated Student',
            'email' => 'admin.student@example.com',
            'phone' => '9812345679',
        ])->assertRedirect(route('students.show', $student));
        $this->actingAs($admin)->delete("/students/{$student->id}")->assertRedirect(route('students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_students_are_shared_across_registered_users(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $this->actingAs($userA)->post('/students', [
            'name' => 'Shared Student',
            'email' => 'shared@example.com',
            'phone' => '9811111111',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('email', 'shared@example.com')->firstOrFail();

        // User B can view, edit, update, and delete the student created by User A
        $this->actingAs($userB)->get('/students')
            ->assertStatus(200)
            ->assertSee('Create Student');
        $this->actingAs($userB)->getJson('/students/data')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Shared Student']);
        $this->actingAs($userB)->get("/students/{$student->id}")
            ->assertStatus(200)
            ->assertSee('Shared Student')
            ->assertSee('Edit Student');
        $this->actingAs($userB)->get("/students/{$student->id}/edit")->assertStatus(200);
        $this->actingAs($userB)->put("/students/{$student->id}", [
            'name' => 'Shared Student Updated',
            'email' => 'shared@example.com',
            'phone' => '9822222222',
        ])->assertRedirect(route('students.show', $student));
        $this->actingAs($userB)->delete("/students/{$student->id}")->assertRedirect(route('students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
