<x-layouts.app title="Workshop 7 Evidence">
    <div class="space-y-6">
        <header>
            <a href="{{ route('evaluation.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">&larr; Back to evaluation</a>
            <h1 class="mt-2 text-3xl font-bold">Usability Evidence Screenshots</h1>
            <p class="mt-2 text-gray-700">The evidence set was captured at 1366x768 or 390x844 using a visible Playwright browser.</p>
        </header>

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($screenshots as $screenshot)
                <figure class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                    <a href="{{ $screenshot['url'] }}" target="_blank" rel="noopener">
                        <img src="{{ $screenshot['url'] }}" alt="{{ $screenshot['name'] }}" class="h-64 w-full object-cover object-top">
                    </a>
                    <figcaption class="break-all border-t px-3 py-2 text-xs font-medium text-gray-700">{{ $screenshot['name'] }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</x-layouts.app>
