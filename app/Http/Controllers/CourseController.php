<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * Display courses owned by the user, or all courses for administrators.
     */
    public function index(Request $request): View
    {
        $courses = $request->user()->role === 'admin'
            ? Course::latest()->get()
            : $request->user()->courses()->latest()->get();

        return view('course.list', [
            'courses' => $courses,
        ]);
    }

    /**
     * Search authorized courses by name and return JSON results.
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $query = $request->user()->role === 'admin'
            ? Course::query()
            : $request->user()->courses();

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json([
            'courses' => $query->latest()->get(),
        ]);
    }

    /**
     * Show the form for creating a new course.
     */
    public function create(): View
    {
        return view('course.create');
    }

    /**
     * Store a newly created course owned by the authenticated user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $course = $request->user()->courses()->create($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    /**
     * Display the specified course if authorized.
     */
    public function show(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', [
            'course' => $course,
        ]);
    }

    /**
     * Show the form for editing the specified course if authorized.
     */
    public function edit(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', [
            'course' => $course,
        ]);
    }

    /**
     * Update the specified course if authorized.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $course->update(
            $request->validate($this->rules())
        );

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    /**
     * Remove the specified course if authorized.
     */
    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    /**
     * Validation rules for creating and updating a course.
     *
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration' => 'required|integer|min:1',
            'fee' => 'required|numeric|min:0',
            'difficulty' => [
                'required',
                Rule::in(['Easy', 'Medium', 'Hard']),
            ],
            'is_active' => 'sometimes|boolean',
        ];
    }
}
