<x-layouts.app title="Home">
    <h1>Training Institute Management System</h1>

    @auth
        <p>Welcome, <strong>{{ auth()->user()->name }}</strong> (Role: <strong>{{ auth()->user()->role }}</strong>).</p>
        <p>
            <a href="{{ route('courses.index') }}" class="btn">{{ auth()->user()->isAdmin() ? 'Manage Courses' : 'View Courses' }}</a>
            <a href="{{ route('students.index') }}" class="btn">{{ auth()->user()->isAdmin() ? 'Manage Students' : 'View Students' }}</a>
        </p>
    @else
        <p>Please log in or register an account to manage courses and students.</p>
        <p>
            <a href="{{ route('login') }}" class="btn">Login</a>
            <a href="{{ route('register') }}" class="btn">Register</a>
        </p>
    @endauth
</x-layouts.app>
