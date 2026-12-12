<x-layouts.app title="Students">
    <h1>Students</h1>
    @can('manage-student')
        <a href="{{ route('students.create') }}" class="btn">Create Student</a>
    @endcan

    <div class="form-group search-box">
        <label for="student-search">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
        >
        <p id="student-search-error" class="error" role="alert" hidden></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination" class="pagination-controls">
        <button type="button" id="student-previous" class="btn" disabled>
            Previous
        </button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next" class="btn" disabled>
            Next
        </button>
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
    const canManageStudents = @json(auth()->user()->can('manage-student'));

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
                    <td colspan="5">No students found.</td>
                </tr>
            `;
        }

        let studentTableRows = '';

        data.students.forEach((student) => {
            studentTableRows += `
                <tr>
                    <td>${AppHelpers.escapeHtml(student.id)}</td>
                    <td>${AppHelpers.escapeHtml(student.name)}</td>
                    <td>${AppHelpers.escapeHtml(student.email)}</td>
                    <td>${AppHelpers.escapeHtml(student.phone)}</td>
                    <td>
                        ${AppHelpers.buildRowActions('/students', student.id, canManageStudents)}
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
