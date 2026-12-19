@extends('layouts.app')

@section('title', 'Courses')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search, and manage available training courses.</p>
        </div>
        <a href="{{ route('courses.create') }}"
           class="inline-flex w-fit items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
            Create Course
        </a>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-gray-200">
            <label for="course-search" class="block text-sm font-medium text-gray-700 mb-1.5">
                Search Courses
            </label>
            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
                class="block w-full sm:max-w-sm rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 shadow-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
            >
            <p id="course-search-error" class="mt-1.5 text-sm text-red-600" role="alert" hidden></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">ID</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Name</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Duration</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Fee</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Difficulty</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Active</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Owner</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody id="course-results" class="divide-y divide-gray-200 bg-white">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $course->id }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $course->name }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->duration }} weeks</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ number_format($course->fee, 2) }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->difficulty }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $course->is_active ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->user->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <a href="{{ route('courses.show', $course) }}"
                                       class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                                        View
                                    </a>
                                    <a href="{{ route('courses.edit', $course) }}"
                                       class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100 transition">
                                        Edit
                                    </a>
                                    <x-delete-form :action="route('courses.destroy', $course)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
const searchInput = document.querySelector('#course-search');
const courseResults = document.querySelector('#course-results');
const courseSearchError = document.querySelector('#course-search-error');
const courseSearchUrl = @json(route('courses.search'));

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
                    <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">No courses found.</td>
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
    const activeClasses = course.is_active
        ? 'bg-green-100 text-green-800'
        : 'bg-gray-100 text-gray-700';
    const ownerName = AppHelpers.escapeHtml(course.user?.name ?? 'N/A');

    return `
        <tr class="hover:bg-gray-50 transition-colors">
            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">${safeId}</td>
            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">${safeName}</td>
            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${safeDuration} weeks</td>
            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${safeFee}</td>
            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${safeDifficulty}</td>
            <td class="px-4 py-3 whitespace-nowrap">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${activeClasses}">
                    ${activeLabel}
                </span>
            </td>
            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${ownerName}</td>
            <td class="px-4 py-3 whitespace-nowrap">
                ${AppHelpers.buildRowActions('/courses', course.id)}
            </td>
        </tr>
    `;
}
</script>
@endpush
@endsection
