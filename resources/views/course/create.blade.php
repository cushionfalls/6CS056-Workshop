@extends('layouts.app')

@section('title', 'Create Course')

@section('content')
<div class="w-full max-w-2xl mx-auto">
    <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-gray-900">Create Course</h1>
        <p class="mt-1 text-sm text-gray-500">Add a new course to the training institute catalog.</p>

        <form action="{{ route('courses.store') }}" method="POST" class="mt-6 space-y-4">
            @csrf

            @include('course._form')

            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-200">
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 cursor-pointer transition">
                    Create Course
                </button>
                <a href="{{ route('courses.index') }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
