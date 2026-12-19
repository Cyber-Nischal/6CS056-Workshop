
@props(['course'])

<x-form-input
    name="name"
    label="Course Name"
    :value="$course->name"
/>

<x-form-textarea
    name="description"
    label="Description"
    :value="$course->description"
/>

<x-form-input
    name="duration"
    label="Duration (weeks)"
    type="number"
    :value="$course->duration"
    min="1"
/>

<x-form-input
    name="fee"
    label="Fee"
    type="number"
    :value="$course->fee"
    step="0.01"
    min="0"
/>

<div class="w-full">
    <label for="difficulty" class="mb-2 block text-sm font-medium text-gray-700">Difficulty</label>

    <select id="difficulty" name="difficulty" class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-gray-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
        <option value="">Select Difficulty</option>

        <option value="Easy"
            {{ old('difficulty', $course->difficulty) == 'Easy' ? 'selected' : '' }}>
            Easy
        </option>

        <option value="Medium"
            {{ old('difficulty', $course->difficulty) == 'Medium' ? 'selected' : '' }}>
            Medium
        </option>

        <option value="Hard"
            {{ old('difficulty', $course->difficulty) == 'Hard' ? 'selected' : '' }}>
            Hard
        </option>
    </select>

    @error('difficulty')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="w-full">
    <input type="hidden" name="is_active" value="0">

    <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
            {{ old('is_active', $course->is_active ?? true) ? 'checked' : '' }}
        >
        Active
    </label>

    @error('is_active')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
