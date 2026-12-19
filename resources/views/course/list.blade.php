<x-layouts.app title="Courses">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Search and manage available training courses.</p>
        </div>
        <a href="{{ route('courses.create') }}" class="cursor-pointer rounded-md bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-700">
            Add Course
        </a>
    </div>

    <div class="mb-4 max-w-md">
        <input type="search" id="course-search" class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30" placeholder="Search by course name..." autocomplete="off">
    </div>

    <p id="course-error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" hidden></p>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Name</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Description</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Duration</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Fee</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Difficulty</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Active</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->id }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{{ $course->name }}</td>
                    <td class="max-w-xs px-4 py-3 text-sm text-gray-700">{{ $course->description }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->duration }} weeks</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->fee }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->difficulty }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                        <a class="font-medium text-blue-600 hover:text-blue-800" href="{{ route('courses.show', $course) }}">
                            View
                        </a>
                        <span class="text-gray-300"> | </span>
                        <a class="font-medium text-blue-600 hover:text-blue-800" href="{{ route('courses.edit', $course) }}">
                            Edit
                        </a>

                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-8 text-center text-sm text-gray-500" colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
        </div>
    </div>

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
                row.className = 'border-b border-gray-100 hover:bg-gray-50';

                const idCell = document.createElement('td');
                idCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                idCell.textContent = course.id;
                row.appendChild(idCell);

                const nameCell = document.createElement('td');
                nameCell.className = 'whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900';
                nameCell.textContent = course.name ?? '';
                row.appendChild(nameCell);

                const descriptionCell = document.createElement('td');
                descriptionCell.className = 'max-w-xs px-4 py-3 text-sm text-gray-700';
                descriptionCell.textContent = course.description ?? '';
                row.appendChild(descriptionCell);

                const durationCell = document.createElement('td');
                durationCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                durationCell.textContent = `${course.duration} weeks`;
                row.appendChild(durationCell);

                const feeCell = document.createElement('td');
                feeCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                feeCell.textContent = course.fee ?? '';
                row.appendChild(feeCell);

                const difficultyCell = document.createElement('td');
                difficultyCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                difficultyCell.textContent = course.difficulty ?? '';
                row.appendChild(difficultyCell);

                const activeCell = document.createElement('td');
                activeCell.className = 'whitespace-nowrap px-4 py-3 text-sm text-gray-700';
                activeCell.textContent = course.is_active ? 'Yes' : 'No';
                row.appendChild(activeCell);

                const actionsCell = document.createElement('td');
                actionsCell.className = 'whitespace-nowrap px-4 py-3 text-sm';

                const viewLink = document.createElement('a');
                viewLink.className = 'font-medium text-blue-600 hover:text-blue-800';
                viewLink.href = `${coursesBaseUrl}/${encodeURIComponent(course.id)}`;
                viewLink.textContent = 'View';
                actionsCell.appendChild(viewLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const editLink = document.createElement('a');
                editLink.className = 'font-medium text-blue-600 hover:text-blue-800';
                editLink.href = `${coursesBaseUrl}/${encodeURIComponent(course.id)}/edit`;
                editLink.textContent = 'Edit';
                actionsCell.appendChild(editLink);

                actionsCell.appendChild(document.createTextNode(' '));

                const deleteForm = document.createElement('form');
                deleteForm.action = `${coursesBaseUrl}/${encodeURIComponent(course.id)}`;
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

                return row;
            }

            function renderCourses(courses) {
                courseResultsBody.innerHTML = '';

                if (!Array.isArray(courses) || courses.length === 0) {
                    const emptyRow = document.createElement('tr');
                    const emptyCell = document.createElement('td');
                    emptyCell.className = 'px-4 py-8 text-center text-sm text-gray-500';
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
