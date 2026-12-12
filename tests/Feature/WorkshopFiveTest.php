<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkshopFiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_ajax_endpoints_require_authentication(): void
    {
        $this->get('/courses/search')->assertRedirect(route('login'));
        $this->get('/students/data')->assertRedirect(route('login'));

        $this->getJson('/courses/search')->assertStatus(401);
        $this->getJson('/students/data')->assertStatus(401);
    }

    public function test_course_list_page_contains_search_ui_csrf_and_role_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        $admin->courses()->create([
            'name' => 'Laravel Fundamentals',
            'duration' => 6,
            'fee' => 250,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        // Admin sees search UI and write permissions enabled
        $adminResponse = $this->actingAs($admin)->get(route('courses.index'));
        $adminResponse->assertStatus(200)
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false)
            ->assertSee('id="course-search-error"', false)
            ->assertSee('name="csrf-token"', false)
            ->assertSee('js/app.js')
            ->assertSee('Create Course')
            ->assertSee('const canManageCourses = true;', false)
            ->assertSee('Laravel Fundamentals');

        // Student sees search UI and courses, but no write controls
        $studentResponse = $this->actingAs($studentUser)->get(route('courses.index'));
        $studentResponse->assertStatus(200)
            ->assertSee('id="course-search"', false)
            ->assertSee('const canManageCourses = false;', false)
            ->assertSee('Laravel Fundamentals')
            ->assertDontSee('Create Course');
    }

    public function test_course_search_filters_clears_and_handles_no_results(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->courses()->create([
            'name' => 'Laravel Basics',
            'duration' => 4,
            'fee' => 150,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $admin->courses()->create([
            'name' => 'Python Data Science',
            'duration' => 8,
            'fee' => 300,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        // Matching search (case-insensitive partial match)
        $matchResponse = $this->actingAs($admin)->getJson('/courses/search?search=laravel');
        $matchResponse->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Basics'])
            ->assertJsonMissing(['name' => 'Python Data Science']);

        // Returned JSON includes user relation for Owner column
        $payload = $matchResponse->json();
        $this->assertSame($admin->name, $payload[0]['user']['name']);

        // Non-matching search
        $emptyResponse = $this->actingAs($admin)->getJson('/courses/search?search=nonexistent');
        $emptyResponse->assertStatus(200)->assertExactJson([]);

        // Clearing search returns all courses
        $clearedResponse = $this->actingAs($admin)->getJson('/courses/search?search=');
        $clearedResponse->assertStatus(200)->assertJsonCount(2);
    }

    public function test_student_user_can_search_courses_but_cannot_mutate_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        $course = $admin->courses()->create([
            'name' => 'Laravel Alpha',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        // Student can search available courses via Fetch endpoint
        $this->actingAs($studentUser)->getJson('/courses/search?search=Laravel')
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Alpha']);

        // Student cannot create, edit, update, or delete courses
        $this->actingAs($studentUser)->post('/courses', [
            'name' => 'Blocked Course',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
        ])->assertStatus(403);
        $this->actingAs($studentUser)->delete("/courses/{$course->id}")->assertStatus(403);
    }

    public function test_student_index_renders_shell_without_querying_students_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        Student::create([
            'name' => 'Hidden Initial Student',
            'email' => 'hidden.initial@example.com',
            'phone' => '9800000001',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($studentUser)->get(route('students.index'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertStatus(200)
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-pagination"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-page"', false)
            ->assertSee('id="student-next"', false)
            ->assertSee('const canManageStudents = false;', false)
            ->assertDontSee('Create Student')
            ->assertDontSee('Hidden Initial Student')
            ->assertDontSee('hidden.initial@example.com');

        foreach ($queries as $entry) {
            $this->assertStringNotContainsString(
                '"students"',
                strtolower($entry['query']),
                'StudentController@index must not query the students table.'
            );
            $this->assertStringNotContainsString(
                'from students',
                strtolower($entry['query']),
                'StudentController@index must not query the students table.'
            );
        }

        // Admin sees Create Student and write permission flag
        $this->actingAs($admin)->get(route('students.index'))
            ->assertStatus(200)
            ->assertSee('Create Student')
            ->assertSee('const canManageStudents = true;', false);
    }

    public function test_student_data_endpoint_handles_empty_table_and_read_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);

        // Empty state keeps last_page = 1 so Next stays disabled
        $emptyResponse = $this->actingAs($admin)->getJson('/students/data?page=1');
        $emptyResponse->assertStatus(200)
            ->assertExactJson([
                'students' => [],
                'current_page' => 1,
                'last_page' => 1,
            ]);

        Student::create([
            'name' => 'Shared Fetch Student',
            'email' => 'shared.fetch@example.com',
            'phone' => '9812345678',
        ]);

        // Student account can fetch read-only student data
        $this->actingAs($studentUser)->getJson('/students/data?page=1')
            ->assertStatus(200)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'Shared Fetch Student']);
    }

    public function test_student_data_endpoint_paginates_and_clamps_page_bounds(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        for ($i = 1; $i <= 25; $i++) {
            Student::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@example.com",
                'phone' => sprintf('980000%04d', $i),
            ]);
        }

        $page1 = $this->actingAs($user)->getJson('/students/data?page=1');
        $page1->assertStatus(200)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');
        $this->assertSame('Student 1', $page1->json('students.0.name'));
        $this->assertSame('Student 10', $page1->json('students.9.name'));

        $page2 = $this->actingAs($user)->getJson('/students/data?page=2');
        $page2->assertStatus(200)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');
        $this->assertSame('Student 11', $page2->json('students.0.name'));

        $page3 = $this->actingAs($user)->getJson('/students/data?page=3');
        $page3->assertStatus(200)
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(5, 'students');
        $this->assertSame('Student 25', $page3->json('students.4.name'));

        // Out-of-bounds pages clamp cleanly
        $this->actingAs($user)->getJson('/students/data?page=0')
            ->assertStatus(200)
            ->assertJsonPath('current_page', 1);

        $this->actingAs($user)->getJson('/students/data?page=99')
            ->assertStatus(200)
            ->assertJsonPath('current_page', 3)
            ->assertJsonCount(5, 'students');
    }

    public function test_student_data_endpoint_searches_and_paginates_filtered_results(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => "John Candidate {$i}",
                'email' => "john{$i}@example.com",
                'phone' => sprintf('981000%04d', $i),
            ]);
        }

        for ($i = 1; $i <= 5; $i++) {
            Student::create([
                'name' => "Jane Candidate {$i}",
                'email' => "jane{$i}@example.com",
                'phone' => sprintf('982000%04d', $i),
            ]);
        }

        $searchPage1 = $this->actingAs($user)->getJson('/students/data?search=john&page=1');
        $searchPage1->assertStatus(200)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(10, 'students');

        $searchPage2 = $this->actingAs($user)->getJson('/students/data?search=john&page=2');
        $searchPage2->assertStatus(200)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'students');

        $noMatch = $this->actingAs($user)->getJson('/students/data?search=nonexistent&page=1');
        $noMatch->assertStatus(200)
            ->assertExactJson([
                'students' => [],
                'current_page' => 1,
                'last_page' => 1,
            ]);
    }
}
