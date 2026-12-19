<x-layouts.app title="Login">
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="mb-6 text-2xl font-bold text-gray-900">Login</h1>

            <form action="{{ route('login') }}" method="POST" class="flex flex-col gap-5">
                @csrf

                <x-form-input name="email" label="Email" type="email" required autofocus />
                <x-form-input name="password" label="Password" type="password" required />

                <button type="submit" class="cursor-pointer rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Login
                </button>

                <a href="{{ route('register') }}" class="text-center text-sm font-medium text-blue-600 hover:text-blue-800">
                    Create an account
                </a>
            </form>
        </div>
    </div>
</x-layouts.app>
