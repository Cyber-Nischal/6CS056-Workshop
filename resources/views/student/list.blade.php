<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Students</h1>
            <p class="mt-1 text-sm text-gray-500">Search and manage registered students.</p>
        </div>
        <a href="{{ route('students.create') }}" class="cursor-pointer rounded-md bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-700">
            Add Student
        </a>
    </div>

    <div class="mb-4 max-w-md">
        <input type="search" id="student-search" class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30" placeholder="Search students..." autocomplete="off">
    </div>

    <p id="student-error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" hidden></p>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[600px] divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Name</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Email</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Phone</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Actions</th>
            </tr>
        </thead>

        <tbody id="student-table-body"></tbody>
    </table>
        </div>
    </div>

    <div class="mt-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
        <button type="button" id="student-previous" class="cursor-pointer rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50" disabled>
            Previous
        </button>

        <span id="student-page" class="text-center text-sm text-gray-600">Page 1 of 1</span>

        <button type="button" id="student-next" class="cursor-pointer rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50" disabled>
            Next
        </button>
    </div>

    <script>
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout = null;

        const studentDataUrl = @json(route('students.data'));
        const studentsBaseUrl = @json(url('/students'));
        const csrfToken = @json(csrf_token());

        function showStudentError(message) {
            const errorElement = document.getElementById('student-error');

            if (!errorElement) {
                return;
            }

            errorElement.textContent = message;
            errorElement.hidden = false;
        }

        function clearStudentError() {
            const errorElement = document.getElementById('student-error');

            if (!errorElement) {
                return;
            }

            errorElement.textContent = '';
            errorElement.hidden = true;
        }

        function renderStudents(data) {
            const tableBody = document.getElementById('student-table-body');

            if (!tableBody) {
                return;
            }

            tableBody.innerHTML = '';

            const students = data && Array.isArray(data.students) ? data.students : [];

            if (students.length === 0) {
                const emptyRow = document.createElement('tr');
                const emptyCell = document.createElement('td');
                emptyCell.className = 'px-4 py-8 text-center text-sm text-gray-500';
                emptyCell.colSpan = 5;
                emptyCell.textContent = 'No students found.';
                emptyRow.appendChild(emptyCell);
                tableBody.appendChild(emptyRow);
                return;
            }

            students.forEach(function (student) {
                const row = document.createElement('tr');
                row.className = 'border-b border-gray-100 hover:bg-gray-50';

                const idCell = document.createElement('td');
                idCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                idCell.textContent = student.id;
                row.appendChild(idCell);

                const nameCell = document.createElement('td');
                nameCell.className = 'whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900';
                nameCell.textContent = student.name ?? '';
                row.appendChild(nameCell);

                const emailCell = document.createElement('td');
                emailCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                emailCell.textContent = student.email ?? '';
                row.appendChild(emailCell);

                const phoneCell = document.createElement('td');
                phoneCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                phoneCell.textContent = student.phone ?? '';
                row.appendChild(phoneCell);

                const actionsCell = document.createElement('td');
                actionsCell.className = 'whitespace-nowrap px-4 py-3 text-sm';

                const viewLink = document.createElement('a');
                viewLink.className = 'font-medium text-blue-600 hover:text-blue-800';
                viewLink.href = `${studentsBaseUrl}/${encodeURIComponent(student.id)}`;
                viewLink.textContent = 'View';
                actionsCell.appendChild(viewLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const editLink = document.createElement('a');
                editLink.className = 'font-medium text-blue-600 hover:text-blue-800';
                editLink.href = `${studentsBaseUrl}/${encodeURIComponent(student.id)}/edit`;
                editLink.textContent = 'Edit';
                actionsCell.appendChild(editLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const deleteForm = document.createElement('form');
                deleteForm.action = `${studentsBaseUrl}/${encodeURIComponent(student.id)}`;
                deleteForm.method = 'POST';
                deleteForm.className = 'inline';
                deleteForm.addEventListener('submit', function (event) {
                    if (!window.confirm('Are you sure you want to delete this record?')) {
                        event.preventDefault();
                    }
                });

                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = csrfToken;
                deleteForm.appendChild(tokenInput);

                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';
                deleteForm.appendChild(methodInput);

                const deleteButton = document.createElement('button');
                deleteButton.type = 'submit';
                deleteButton.className = 'cursor-pointer text-sm font-medium text-red-600 hover:text-red-800';
                deleteButton.textContent = 'Delete';
                deleteForm.appendChild(deleteButton);

                actionsCell.appendChild(deleteForm);
                row.appendChild(actionsCell);

                tableBody.appendChild(row);
            });
        }

        function updateStudentPagination() {
            const previousButton = document.getElementById('student-previous');
            const nextButton = document.getElementById('student-next');
            const pageInfo = document.getElementById('student-page');

            if (previousButton) {
                previousButton.disabled = currentStudentPage <= 1;
            }

            if (nextButton) {
                nextButton.disabled = currentStudentPage >= lastStudentPage;
            }

            if (pageInfo) {
                pageInfo.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
            }
        }

        async function loadStudents(page = 1) {
            const searchInput = document.getElementById('student-search');
            const searchTerm = searchInput ? searchInput.value.trim() : '';

            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();
            clearStudentError();

            try {
                const params = new URLSearchParams();
                params.set('page', String(page));

                if (searchTerm !== '') {
                    params.set('search', searchTerm);
                }

                const response = await fetch(`${studentDataUrl}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: studentController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}.`);
                }

                let data;

                try {
                    data = await response.json();
                } catch (jsonError) {
                    throw new Error('Unable to parse student data from the server.');
                }

                if (!data || !Array.isArray(data.students)) {
                    throw new Error('Unexpected response format from the server.');
                }

                currentStudentPage = Number(data.current_page) || 1;
                lastStudentPage = Number(data.last_page) || 1;

                renderStudents(data);
                updateStudentPagination();
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                showStudentError(error.message || 'An error occurred while loading students.');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('student-search');
            const previousButton = document.getElementById('student-previous');
            const nextButton = document.getElementById('student-next');

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(studentSearchTimeout);

                    studentSearchTimeout = setTimeout(function () {
                        currentStudentPage = 1;
                        loadStudents(1);
                    }, 300);
                });
            }

            if (previousButton) {
                previousButton.addEventListener('click', function () {
                    if (currentStudentPage > 1) {
                        currentStudentPage -= 1;
                        loadStudents(currentStudentPage);
                    }
                });
            }

            if (nextButton) {
                nextButton.addEventListener('click', function () {
                    if (currentStudentPage < lastStudentPage) {
                        currentStudentPage += 1;
                        loadStudents(currentStudentPage);
                    }
                });
            }

            loadStudents(1);
        });
    </script>

</x-layouts.app>
