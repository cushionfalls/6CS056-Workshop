@extends('layouts.app')

@section('title', 'Courses')

@section('content')
<h1>Courses</h1>
@can('manage-course')
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>
@endcan

<div class="form-group search-box">
    <label for="course-search">Search Courses</label>
    <input
        type="search"
        id="course-search"
        placeholder="Search by course name..."
    >
    <p id="course-search-error" class="error" role="alert" hidden></p>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Duration</th>
            <th>Fee</th>
            <th>Difficulty</th>
            <th>Active</th>
            <th>Owner</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody id="course-results">
        @forelse($courses as $course)
            <tr>
                <td>{{ $course->id }}</td>
                <td>{{ $course->name }}</td>
                <td>{{ $course->duration }} weeks</td>
                <td>{{ number_format($course->fee, 2) }}</td>
                <td>{{ $course->difficulty }}</td>
                <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                <td>{{ $course->user->name ?? 'N/A' }}</td>
                <td>
                    <a href="{{ route('courses.show', $course) }}">View</a>
                    @can('manage-course', $course)
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No courses found.</td>
            </tr>
        @endforelse
    </tbody>
</table>

@push('scripts')
<script>
const searchInput = document.querySelector('#course-search');
const courseResults = document.querySelector('#course-results');
const courseSearchError = document.querySelector('#course-search-error');
const courseSearchUrl = @json(route('courses.search'));
const canManageCourses = @json(auth()->user()->can('manage-course'));

let searchTimeout = null;
let courseController = null;

async function searchCourses(search) {
    if (courseController) {
        courseController.abort();
    }

    courseController = new AbortController();
    AppHelpers.clearError(courseSearchError);

    try {
        const params = new URLSearchParams({ search });
        const courses = await AppHelpers.fetchJson(
            `${courseSearchUrl}?${params.toString()}`,
            courseController.signal
        );

        if (!Array.isArray(courses) || courses.length === 0) {
            courseResults.innerHTML = `
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            `;
            return;
        }

        courseResults.innerHTML = courses.map(buildTableRow).join('');
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }
        console.error(error);
        AppHelpers.showError(courseSearchError, 'Unable to load courses right now. Please try again.');
    }
}

searchInput.addEventListener('input', function () {
    clearTimeout(searchTimeout);
    const query = this.value;
    searchTimeout = setTimeout(() => {
        searchCourses(query);
    }, 300);
});

function buildTableRow(course) {
    const safeId = AppHelpers.escapeHtml(course.id);
    const safeName = AppHelpers.escapeHtml(course.name);
    const safeDuration = AppHelpers.escapeHtml(course.duration);
    const safeFee = Number(course.fee).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    const safeDifficulty = AppHelpers.escapeHtml(course.difficulty);
    const activeLabel = course.is_active ? 'Yes' : 'No';
    const ownerName = AppHelpers.escapeHtml(course.user?.name ?? 'N/A');

    return `
        <tr>
            <td>${safeId}</td>
            <td>${safeName}</td>
            <td>${safeDuration} weeks</td>
            <td>${safeFee}</td>
            <td>${safeDifficulty}</td>
            <td>${activeLabel}</td>
            <td>${ownerName}</td>
            <td>
                ${AppHelpers.buildRowActions('/courses', course.id, canManageCourses)}
            </td>
        </tr>
    `;
}
</script>
@endpush
@endsection
