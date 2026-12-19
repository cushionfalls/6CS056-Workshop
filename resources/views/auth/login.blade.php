<x-layouts.app title="Login">
    <div class="w-full max-w-md mx-auto mt-4 sm:mt-8">
        <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Login</h1>
            <p class="mt-1 text-sm text-gray-500">Sign in to access courses and student records.</p>

            <form action="{{ route('login.post') }}" method="POST" novalidate class="mt-6 space-y-4">
                @csrf

                <x-form-input name="email" label="Email" type="email" autofocus />
                <x-form-input name="password" label="Password" type="password" />

                <div class="pt-2 space-y-3">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 cursor-pointer transition">
                        Login
                    </button>
                    <p class="text-center text-sm text-gray-600">
                        <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:text-blue-700 hover:underline">
                            Need an account? Register
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
