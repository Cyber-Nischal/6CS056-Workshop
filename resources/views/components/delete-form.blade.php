@props(['action'])

<form action="{{ $action }}" method="POST" class="inline"
      onsubmit="return confirm('Are you sure you want to delete this record?')">

    @csrf

    @method('DELETE')

    <button type="submit" class="cursor-pointer text-sm font-medium text-red-600 hover:text-red-800">Delete</button>
</form>