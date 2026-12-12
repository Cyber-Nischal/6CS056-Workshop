<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    /**
     * Display the students page shell; records are fetched via JavaScript.
     */
    public function index(): View
    {
        return view('student.list');
    }

    /**
     * Return paginated and optionally filtered students as JSON.
     */
    public function data(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = 10;
        $requestedPage = max(1, (int) $request->query('page', 1));

        $query = Student::query();

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min($requestedPage, $lastPage);

        $students = $query
            ->orderBy('id')
            ->skip(($currentPage - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'students' => $students,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
        ]);
    }

    /**
     * Show the form for creating a new student.
     */
    public function create(): View
    {
        return view('student.create');
    }

    /**
     * Store a newly created student.
     */
    public function store(Request $request): RedirectResponse
    {
        $student = Student::create(
            $request->validate($this->rules())
        );

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    /**
     * Display the specified student.
     */
    public function show(Student $student): View
    {
        return view('student.detail', [
            'student' => $student,
        ]);
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student): View
    {
        return view('student.edit', [
            'student' => $student,
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $student->update(
            $request->validate($this->rules($student))
        );

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    /**
     * Remove the specified student.
     */
    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    /**
     * Validation rules for creating and updating a student.
     *
     * @return array<string, mixed>
     */
    private function rules(?Student $student = null): array
    {
        return [
            'name' => 'required|string|max:255',

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('students')->ignore($student?->id),
            ],

            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
        ];
    }
}
