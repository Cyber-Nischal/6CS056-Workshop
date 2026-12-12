<x-layouts.app title="Courses">

    <h1>Courses</h1>

    <div class="toolbar">
        <input
            type="search"
            id="course-search"
            class="search-input"
            placeholder="Search by course name..."
            autocomplete="off"
        >

        <a href="{{ route('courses.create') }}" class="btn">
            Create Course
        </a>
    </div>

    <p id="course-error" class="error" role="alert" hidden></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->description }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ $course->fee }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td>
                        <a href="{{ route('courses.show', $course) }}">
                            View
                        </a>

                        <a href="{{ route('courses.edit', $course) }}">
                            Edit
                        </a>

                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const courseSearchInput = document.getElementById('course-search');
            const courseResultsBody = document.getElementById('course-results');
            const courseErrorElement = document.getElementById('course-error');

            if (!courseSearchInput || !courseResultsBody) {
                return;
            }

            const courseSearchUrl = @json(route('courses.search'));
            const coursesBaseUrl = @json(url('/courses'));
            const csrfToken = @json(csrf_token());

            let courseSearchTimeout = null;
            let courseSearchController = null;

            function showCourseError(message) {
                if (!courseErrorElement) {
                    return;
                }

                courseErrorElement.textContent = message;
                courseErrorElement.hidden = false;
            }

            function clearCourseError() {
                if (!courseErrorElement) {
                    return;
                }

                courseErrorElement.textContent = '';
                courseErrorElement.hidden = true;
            }

            function buildTableRow(course) {
                const row = document.createElement('tr');

                const idCell = document.createElement('td');
                idCell.textContent = course.id;
                row.appendChild(idCell);

                const nameCell = document.createElement('td');
                nameCell.textContent = course.name ?? '';
                row.appendChild(nameCell);

                const descriptionCell = document.createElement('td');
                descriptionCell.textContent = course.description ?? '';
                row.appendChild(descriptionCell);

                const durationCell = document.createElement('td');
                durationCell.textContent = `${course.duration} weeks`;
                row.appendChild(durationCell);

                const feeCell = document.createElement('td');
                feeCell.textContent = course.fee ?? '';
                row.appendChild(feeCell);

                const difficultyCell = document.createElement('td');
                difficultyCell.textContent = course.difficulty ?? '';
                row.appendChild(difficultyCell);

                const activeCell = document.createElement('td');
                activeCell.textContent = course.is_active ? 'Yes' : 'No';
                row.appendChild(activeCell);

                const actionsCell = document.createElement('td');

                const viewLink = document.createElement('a');
                viewLink.href = `${coursesBaseUrl}/${encodeURIComponent(course.id)}`;
                viewLink.textContent = 'View';
                actionsCell.appendChild(viewLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const editLink = document.createElement('a');
                editLink.href = `${coursesBaseUrl}/${encodeURIComponent(course.id)}/edit`;
                editLink.textContent = 'Edit';
                actionsCell.appendChild(editLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const deleteForm = document.createElement('form');
                deleteForm.action = `${coursesBaseUrl}/${encodeURIComponent(course.id)}`;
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

                return row;
            }

            function renderCourses(courses) {
                courseResultsBody.innerHTML = '';

                if (!Array.isArray(courses) || courses.length === 0) {
                    const emptyRow = document.createElement('tr');
                    const emptyCell = document.createElement('td');
                    emptyCell.colSpan = 8;
                    emptyCell.textContent = 'No courses found.';
                    emptyRow.appendChild(emptyCell);
                    courseResultsBody.appendChild(emptyRow);
                    return;
                }

                courses.forEach(function (course) {
                    courseResultsBody.appendChild(buildTableRow(course));
                });
            }

            async function searchCourses(searchTerm) {
                if (courseSearchController) {
                    courseSearchController.abort();
                }

                courseSearchController = new AbortController();
                clearCourseError();

                try {
                    const params = new URLSearchParams();

                    if (searchTerm !== '') {
                        params.set('search', searchTerm);
                    }

                    const queryString = params.toString();
                    const url = queryString ? `${courseSearchUrl}?${queryString}` : courseSearchUrl;

                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: courseSearchController.signal,
                    });

                    if (!response.ok) {
                        throw new Error(`Request failed with status ${response.status}.`);
                    }

                    let data;

                    try {
                        data = await response.json();
                    } catch (jsonError) {
                        throw new Error('Unable to parse search response from the server.');
                    }

                    const courses = Array.isArray(data) ? data : data.courses;
                    renderCourses(courses);
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }

                    showCourseError(error.message || 'An error occurred while searching courses.');
                }
            }

            courseSearchInput.addEventListener('input', function () {
                const searchTerm = courseSearchInput.value.trim();

                clearTimeout(courseSearchTimeout);

                courseSearchTimeout = setTimeout(function () {
                    searchCourses(searchTerm);
                }, 300);
            });
        });
    </script>

</x-layouts.app>
