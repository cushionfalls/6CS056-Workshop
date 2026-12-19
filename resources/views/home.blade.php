<x-layouts.app title="Home">
    <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-10">
        <div class="max-w-2xl">
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">
                Training Institute Management System
            </h1>

            @auth
                <p class="mt-3 text-base text-gray-600">
                    Welcome, <strong class="font-semibold text-gray-900">{{ auth()->user()->name }}</strong>
                    (Role: <strong class="font-semibold text-gray-900">{{ auth()->user()->role }}</strong>).
                </p>
                <div class="mt-6 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('courses.index') }}"
                       class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        Manage Courses
                    </a>
                    <a href="{{ route('students.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        Manage Students
                    </a>
                </div>
            @else
                <p class="mt-3 text-base text-gray-600">
                    Please log in or register an account to manage courses and students.
                </p>
                <div class="mt-6 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        Register
                    </a>
                </div>
            @endauth
        </div>
    </div>
</x-layouts.app>
