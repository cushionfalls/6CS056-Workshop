<nav class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 py-3 sm:px-6 lg:px-8 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <a href="{{ url('/') }}" class="text-lg font-bold tracking-tight text-white hover:text-gray-200 transition">
            Training Institute
        </a>
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @auth
                <a href="{{ route('students.index') }}"
                   class="px-3 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('students.*') ? 'bg-gray-800 text-white active' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                    Students
                </a>
                <a href="{{ route('courses.index') }}"
                   class="px-3 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('courses.*') ? 'bg-gray-800 text-white active' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                    Courses
                </a>
                <span class="px-2 py-1 text-xs sm:text-sm text-gray-300">
                    {{ auth()->user()->name }} ({{ auth()->user()->role }})
                </span>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="px-3 py-2 rounded-md text-sm font-medium text-gray-200 border border-gray-700 hover:bg-gray-800 hover:text-white transition cursor-pointer">
                        Log Out
                    </button>
                </form>
            @endauth

            @guest
                <a href="{{ route('register') }}"
                   class="px-3 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('register') ? 'bg-gray-800 text-white active' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                    Register
                </a>
                <a href="{{ route('login') }}"
                   class="px-3 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('login') ? 'bg-gray-800 text-white active' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                    Login
                </a>
            @endguest
        </div>
    </div>
</nav>
