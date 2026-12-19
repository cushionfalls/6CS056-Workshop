@extends('layouts.app')

@section('title', 'Course Details')

@section('content')
<div class="w-full max-w-3xl mx-auto">
    <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 pb-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Course Details</h1>
                <p class="mt-1 text-sm text-gray-500">Overview and attributes for this course.</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                {{ $course->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>

        <dl class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">ID</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">{{ $course->id }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Name</dt>
                <dd class="mt-1 text-base font-semibold text-gray-900">{{ $course->name }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Description</dt>
                <dd class="mt-1 text-sm leading-relaxed text-gray-700">{{ $course->description ?: 'No description provided.' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Duration</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">{{ $course->duration }} weeks</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Fee</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">{{ number_format($course->fee, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Difficulty</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">{{ $course->difficulty }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Active</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">{{ $course->is_active ? 'Yes' : 'No' }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wider text-gray-500">Owner</dt>
                <dd class="mt-1 text-base font-medium text-gray-900">
                    {{ $course->user->name ?? 'N/A' }}
                    <span class="text-sm font-normal text-gray-500">(User ID: {{ $course->user_id }})</span>
                </dd>
            </div>
        </dl>

        <div class="mt-8 pt-6 border-t border-gray-200 flex flex-col sm:flex-row gap-3">
            <a href="{{ route('courses.edit', $course) }}"
               class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                Edit Course
            </a>
            <a href="{{ route('courses.index') }}"
               class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                Back to Courses
            </a>
        </div>
    </div>
</div>
@endsection
