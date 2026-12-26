@props(['title' => 'Home'])

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title }} | Training Institute</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen overflow-x-hidden bg-gray-50 font-sans text-gray-900">

    <div class="flex min-h-screen flex-col">
        <x-navbar />

        <main class="mx-auto flex w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
            <div class="w-full">
                <x-alert />

                {{ $slot }}
            </div>
        </main>

        <x-footer />
    </div>

</body>

</html>