<x-layouts.app title="Register">
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="mb-6 text-2xl font-bold text-gray-900">Register</h1>

            <form action="{{ route('register') }}" method="POST" class="flex flex-col gap-5">
                @csrf

                <x-form-input name="name" label="Name" required autofocus />
                <x-form-input name="email" label="Email" type="email" required />
                <x-form-input name="password" label="Password" type="password" required />
                <x-form-input name="password_confirmation" label="Confirm Password" type="password" required />

                <button type="submit" class="cursor-pointer rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Register
                </button>

                <a href="{{ route('login') }}" class="text-center text-sm font-medium text-blue-600 hover:text-blue-800">
                    Already have an account? Login
                </a>
            </form>
        </div>
    </div>
</x-layouts.app>
