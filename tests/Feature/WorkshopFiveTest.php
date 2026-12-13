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

    public function test_course_list_page_contains_search_ui_and_csrf_meta(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $course = $user->courses()->create([
            'name' => 'Laravel Fundamentals',
            'duration' => 6,
            'fee' => 250,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('courses.index'));

        $response->assertStatus(200)
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false)
            ->assertSee('id="course-search-error"', false)
            ->assertSee('name="csrf-token"', false)
            ->assertSee('js/app.js')
            ->assertSee('Create Course')
            ->assertSee(route('courses.edit', $course))
            ->assertSee('Laravel Fundamentals');
    }

    public function test_course_search_filters_clears_and_handles_no_results(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $user->courses()->create([
            'name' => 'Laravel Basics',
            'duration' => 4,
            'fee' => 150,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $user->courses()->create([
            'name' => 'Python Data Science',
            'duration' => 8,
            'fee' => 300,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        // Matching search (case-insensitive partial match)
        $matchResponse = $this->actingAs($user)->getJson('/courses/search?search=laravel');
        $matchResponse->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Basics'])
            ->assertJsonMissing(['name' => 'Python Data Science']);

        // Returned JSON includes user relation for Owner column
        $payload = $matchResponse->json();
        $this->assertSame($user->name, $payload[0]['user']['name']);

        // Non-matching search
        $emptyResponse = $this->actingAs($user)->getJson('/courses/search?search=nonexistent');
        $emptyResponse->assertStatus(200)->assertExactJson([]);

        // Clearing search returns all authorized courses
        $clearedResponse = $this->actingAs($user)->getJson('/courses/search?search=');
        $clearedResponse->assertStatus(200)->assertJsonCount(2);
    }

    public function test_course_search_enforces_user_isolation_and_admin_access(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $userA->courses()->create([
            'name' => 'Laravel Alpha',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $userB->courses()->create([
            'name' => 'Laravel Beta',
            'duration' => 6,
            'fee' => 200,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        // Normal user A only receives User A's matching course
        $userAResponse = $this->actingAs($userA)->getJson('/courses/search?search=Laravel');
        $userAResponse->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Alpha'])
            ->assertJsonMissing(['name' => 'Laravel Beta']);

        // Admin receives matching courses from all users
        $adminResponse = $this->actingAs($admin)->getJson('/courses/search?search=Laravel');
        $adminResponse->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Alpha'])
            ->assertJsonFragment(['name' => 'Laravel Beta']);
    }

    public function test_student_index_renders_shell_without_querying_students_table(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Student::create([
            'name' => 'Hidden Initial Student',
            'email' => 'hidden.initial@example.com',
            'phone' => '9800000001',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($user)->get(route('students.index'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertStatus(200)
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-pagination"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-page"', false)
            ->assertSee('id="student-next"', false)
            ->assertSee('Create Student')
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
    }

    public function test_student_data_endpoint_handles_empty_table_and_shared_records(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        // Empty state keeps last_page = 1 so Next stays disabled
        $emptyResponse = $this->actingAs($userA)->getJson('/students/data?page=1');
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

        // Any authenticated user can fetch shared students
        $sharedResponse = $this->actingAs($userB)->getJson('/students/data?page=1');
        $sharedResponse->assertStatus(200)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'Shared Fetch Student']);
    }

    public function test_student_data_endpoint_paginates_and_clamps_page_bounds(): void
    {
        $user = User::factory()->create(['role' => 'user']);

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
        $user = User::factory()->create(['role' => 'user']);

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
