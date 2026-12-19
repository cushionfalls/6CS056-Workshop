@props(['action'])

<form action="{{ $action }}" method="POST" class="inline"
      onsubmit="return confirm('Are you sure you want to delete this record?')">
    @csrf
    @method('DELETE')
    <button type="submit"
            class="inline-flex items-center rounded-md bg-red-600 px-2.5 py-1 text-xs font-medium text-white shadow-xs hover:bg-red-700 cursor-pointer transition">
        Delete
    </button>
</form>
