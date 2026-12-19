@props(['name', 'label', 'value' => ''])

<div class="w-full">
    <label for="{{ $name }}" class="mb-2 block text-sm font-medium text-gray-700">{{ $label }}</label>

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'block min-h-28 w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-gray-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30']) }}
    >{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>