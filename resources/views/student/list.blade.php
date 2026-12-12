<x-layouts.app title="Students">

    <h1>Students</h1>

    <div class="toolbar">
        <input
            type="search"
            id="student-search"
            class="search-input"
            placeholder="Search students..."
            autocomplete="off"
        >

        <a href="{{ route('students.create') }}" class="btn">
            Create Student
        </a>
    </div>

    <p id="student-error" class="error" role="alert" hidden></p>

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

        <tbody id="student-table-body"></tbody>
    </table>

    <div class="pagination">
        <button type="button" id="student-previous" class="btn" disabled>
            Previous
        </button>

        <span id="student-page">Page 1 of 1</span>

        <button type="button" id="student-next" class="btn" disabled>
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
                emptyCell.colSpan = 5;
                emptyCell.textContent = 'No students found.';
                emptyRow.appendChild(emptyCell);
                tableBody.appendChild(emptyRow);
                return;
            }

            students.forEach(function (student) {
                const row = document.createElement('tr');

                const idCell = document.createElement('td');
                idCell.textContent = student.id;
                row.appendChild(idCell);

                const nameCell = document.createElement('td');
                nameCell.textContent = student.name ?? '';
                row.appendChild(nameCell);

                const emailCell = document.createElement('td');
                emailCell.textContent = student.email ?? '';
                row.appendChild(emailCell);

                const phoneCell = document.createElement('td');
                phoneCell.textContent = student.phone ?? '';
                row.appendChild(phoneCell);

                const actionsCell = document.createElement('td');

                const viewLink = document.createElement('a');
                viewLink.href = `${studentsBaseUrl}/${encodeURIComponent(student.id)}`;
                viewLink.textContent = 'View';
                actionsCell.appendChild(viewLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const editLink = document.createElement('a');
                editLink.href = `${studentsBaseUrl}/${encodeURIComponent(student.id)}/edit`;
                editLink.textContent = 'Edit';
                actionsCell.appendChild(editLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const deleteForm = document.createElement('form');
                deleteForm.action = `${studentsBaseUrl}/${encodeURIComponent(student.id)}`;
                deleteForm.method = 'POST';
                deleteForm.className = 'inline-form';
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
                deleteButton.className = 'btn';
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
