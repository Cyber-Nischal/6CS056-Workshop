<x-layouts.app title="Welcome">
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-2xl rounded-lg border border-gray-200 bg-white p-6 text-center shadow-sm sm:p-10">
            <h1 class="text-3xl font-bold text-gray-900">Training Institute Management</h1>
            <p class="mt-3 text-gray-600">Manage courses and students from one consistent workspace.</p>

            @auth
                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                    <a href="{{ route('courses.index') }}" class="rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">View Courses</a>
                    <a href="{{ route('students.index') }}" class="rounded-md border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">View Students</a>
                </div>
            @else
                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                    <a href="{{ route('login') }}" class="rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Login</a>
                    <a href="{{ route('register') }}" class="rounded-md border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Register</a>
                </div>
            @endauth
        </div>
    </div>
</x-layouts.app>
