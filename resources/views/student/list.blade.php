<x-layouts.app title="Students">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Students</h1>
                <p class="mt-1 text-sm text-gray-500">Search, browse, and manage enrolled students.</p>
            </div>
            <a href="{{ route('students.create') }}"
               class="inline-flex w-fit items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                Create Student
            </a>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <div class="p-4 sm:p-6 border-b border-gray-200">
                <label for="student-search" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Search Students
                </label>
                <input
                    type="search"
                    id="student-search"
                    placeholder="Search students..."
                    class="block w-full sm:max-w-sm rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 shadow-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                <p id="student-search-error" class="mt-1.5 text-sm text-red-600" role="alert" hidden></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">ID</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Name</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Email</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Phone</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="student-table-body" class="divide-y divide-gray-200 bg-white">
                        {{-- Students will be loaded using Fetch API --}}
                    </tbody>
                </table>
            </div>

            <div id="student-pagination" class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-4 py-3 sm:px-6">
                <button type="button" id="student-previous"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition"
                        disabled>
                    Previous
                </button>
                <span id="student-page" class="text-sm font-medium text-gray-600">Page 1</span>
                <button type="button" id="student-next"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition"
                        disabled>
                    Next
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    let currentStudentPage = 1;
    let lastStudentPage = 1;
    let studentController = null;
    let studentSearchTimeout = null;

    const studentSearchInput = document.querySelector('#student-search');
    const studentTableBody = document.querySelector('#student-table-body');
    const studentSearchError = document.querySelector('#student-search-error');
    const previousButton = document.querySelector('#student-previous');
    const nextButton = document.querySelector('#student-next');
    const pageLabel = document.querySelector('#student-page');
    const studentDataUrl = @json(route('students.data'));

    async function loadStudents(page = 1) {
        if (studentController) {
            studentController.abort();
        }

        studentController = new AbortController();
        AppHelpers.clearError(studentSearchError);

        try {
            const params = new URLSearchParams({
                search: studentSearchInput.value,
                page: String(page),
            });

            const data = await AppHelpers.fetchJson(
                `${studentDataUrl}?${params.toString()}`,
                studentController.signal
            );

            currentStudentPage = data.current_page;
            lastStudentPage = data.last_page;

            studentTableBody.innerHTML = renderStudents(data);
            updateStudentPagination(currentStudentPage, lastStudentPage);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            console.error(error);
            AppHelpers.showError(studentSearchError, 'Unable to load students right now. Please try again.');
        }
    }

    function renderStudents(data) {
        if (!Array.isArray(data.students) || data.students.length === 0) {
            return `
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No students found.</td>
                </tr>
            `;
        }

        let studentTableRows = '';

        data.students.forEach((student) => {
            studentTableRows += `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3 text-gray-500 whitespace-nowrap">${AppHelpers.escapeHtml(student.id)}</td>
                    <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">${AppHelpers.escapeHtml(student.name)}</td>
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${AppHelpers.escapeHtml(student.email)}</td>
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${AppHelpers.escapeHtml(student.phone)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        ${AppHelpers.buildRowActions('/students', student.id)}
                    </td>
                </tr>
            `;
        });

        return studentTableRows;
    }

    function updateStudentPagination(currentPage, lastPage) {
        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= lastPage;
        pageLabel.textContent = `Page ${currentPage} of ${lastPage}`;
    }

    document.addEventListener('DOMContentLoaded', function () {
        loadStudents(1);
    });

    nextButton.addEventListener('click', function () {
        if (currentStudentPage < lastStudentPage) {
            loadStudents(currentStudentPage + 1);
        }
    });

    previousButton.addEventListener('click', function () {
        if (currentStudentPage > 1) {
            loadStudents(currentStudentPage - 1);
        }
    });

    studentSearchInput.addEventListener('input', function () {
        clearTimeout(studentSearchTimeout);
        studentSearchTimeout = setTimeout(() => {
            loadStudents(1);
        }, 300);
    });
    </script>
    @endpush
</x-layouts.app>
