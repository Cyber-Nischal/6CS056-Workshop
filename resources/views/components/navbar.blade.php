<nav class="bg-gray-900 text-white">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-3 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
        <a href="{{ url('/') }}" class="text-lg font-bold tracking-wide text-white hover:text-blue-300">
            Training Institute
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('evaluation.index') }}"
               class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('evaluation.*') ? 'bg-gray-800 text-blue-300' : 'text-gray-200' }}">
                Evaluation
            </a>

        @auth
            <a href="{{ route('students.index') }}"
               class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('students.*') ? 'bg-gray-800 text-blue-300' : 'text-gray-200' }}">
                Students
            </a>

            <a href="{{ route('courses.index') }}"
               class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('courses.*') ? 'bg-gray-800 text-blue-300' : 'text-gray-200' }}">
                Courses
            </a>

            <span class="px-2 py-2 text-sm text-gray-300">
                {{ auth()->user()->name }} ({{ auth()->user()->role }})
            </span>

            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf

                <button type="submit" class="cursor-pointer rounded-md px-3 py-2 text-sm font-medium text-red-200 hover:bg-red-950 hover:text-white">
                    Log Out
                </button>
            </form>
        @endauth

        @guest
            <a href="{{ route('login') }}"
               class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('login') ? 'bg-gray-800 text-blue-300' : 'text-gray-200' }}">
                Login
            </a>

            <a href="{{ route('register') }}"
               class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('register') ? 'bg-gray-800 text-blue-300' : 'text-gray-200' }}">
                Register
            </a>
        @endguest
        </div>
    </div>
</nav>
