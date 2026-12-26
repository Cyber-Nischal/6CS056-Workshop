<x-layouts.app title="Workshop 7 Evaluation">
    <div class="space-y-8">
        <header class="rounded-xl bg-slate-900 px-6 py-8 text-white sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-300">Workshop 7</p>
            <h1 class="mt-2 text-3xl font-bold">Usability Evaluation of Daraz and Amazon</h1>
            <p class="mt-3 max-w-3xl text-slate-200">A screenshot-backed assessment using Shneiderman's Eight Golden Rules and Nielsen's Ten Usability Heuristics.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('evaluation.download') }}" class="rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Download Word report</a>
                <a href="{{ route('evaluation.evidence') }}" class="rounded-md border border-slate-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">View screenshots</a>
            </div>
        </header>

        <section class="grid gap-4 md:grid-cols-2">
            <article class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-xl font-bold">Introduction</h2>
                <p class="mt-2 text-gray-700">{{ $introduction }}</p>
            </article>
            <article class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-xl font-bold">Method</h2>
                <p class="mt-2 text-gray-700">{{ $method }}</p>
            </article>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-2xl font-bold">Rule Set Revision</h2>
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div>
                    <h3 class="font-bold">Shneiderman's 8 Golden Rules</h3>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-gray-700">
                        @foreach ($shneiderman as $rule)
                            <li><strong>{{ $rule['name'] }}:</strong> {{ $rule['criteria'] }}</li>
                        @endforeach
                    </ol>
                </div>
                <div>
                    <h3 class="font-bold">Nielsen's 10 Usability Heuristics</h3>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-gray-700">
                        @foreach ($nielsen as $heuristic)
                            <li><strong>{{ $heuristic['name'] }}:</strong> {{ $heuristic['criteria'] }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        @foreach (['daraz' => $sites['daraz'], 'amazon' => $sites['amazon']] as $key => $site)
            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-blue-700">{{ ucfirst($key) }}</p>
                        <h2 class="text-2xl font-bold">{{ $site['name'] }} Evaluation</h2>
                    </div>
                    <div class="flex gap-2">
                        <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-bold text-blue-900">Shneiderman: {{ $totals[$key]['shneiderman'] }}</span>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-bold text-emerald-900">Nielsen: {{ $totals[$key]['nielsen'] }}</span>
                    </div>
                </div>

                @foreach (['shneiderman' => ['title' => 'Shneiderman /40', 'rules' => $shneiderman, 'rows' => $site['shneiderman']], 'nielsen' => ['title' => 'Nielsen /50', 'rules' => $nielsen, 'rows' => $site['nielsen']]] as $matrixKey => $matrix)
                    <div class="max-w-full overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-[760px] w-full text-left text-sm">
                            <caption class="border-b px-4 py-3 text-left text-lg font-bold">{{ $matrix['title'] }}</caption>
                            <thead class="bg-slate-100 text-xs uppercase text-slate-700">
                                <tr>
                                    <th class="px-3 py-2">No.</th>
                                    <th class="px-3 py-2">Rule / Heuristic</th>
                                    <th class="px-3 py-2">Criteria</th>
                                    <th class="px-3 py-2">Score /5</th>
                                    <th class="px-3 py-2">Example / Evidence</th>
                                    <th class="px-3 py-2">Suggestion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matrix['rows'] as $row)
                                    @php($definition = $matrix['rules'][$row['number'] - 1])
                                    <tr class="border-t align-top">
                                        <td class="px-3 py-3">{{ $row['number'] }}</td>
                                        <td class="px-3 py-3 font-semibold">{{ $definition['name'] }}</td>
                                        <td class="px-3 py-3 text-gray-700">{{ $definition['criteria'] }}</td>
                                        <td class="px-3 py-3 font-bold">{{ $row['score'] ?? 'NEEDS MANUAL CHECK' }}</td>
                                        <td class="px-3 py-3">
                                            <p>{{ $row['observation'] }}</p>
                                            <p class="mt-1 break-all text-xs text-gray-500">{{ $row['evidence'] }}</p>
                                        </td>
                                        <td class="px-3 py-3">{{ $row['suggestion'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach

                <div class="grid gap-4 md:grid-cols-2">
                    <article class="rounded-lg border border-emerald-200 bg-emerald-50 p-5">
                        <h3 class="font-bold text-emerald-900">Strengths</h3>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                            @foreach ($site['strengths'] as $strength)
                                <li>{{ $strength }}</li>
                            @endforeach
                        </ul>
                    </article>
                    <article class="rounded-lg border border-amber-200 bg-amber-50 p-5">
                        <h3 class="font-bold text-amber-900">Weaknesses</h3>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                            @foreach ($site['weaknesses'] as $weakness)
                                <li>{{ $weakness }}</li>
                            @endforeach
                        </ul>
                    </article>
                </div>
            </section>
        @endforeach

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-2xl font-bold">Comparison</h2>
            <p class="mt-2 text-gray-700">{{ $comparison }}</p>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-2xl font-bold">Top 5 Recommendations</h2>
            <ol class="mt-3 space-y-3">
                @foreach ($recommendations as $recommendation)
                    <li class="rounded-md bg-slate-50 p-3">
                        <strong>{{ $recommendation['rank'] }}. {{ $recommendation['site'] }}:</strong>
                        {{ $recommendation['recommendation'] }}
                        <span class="block mt-1 break-all text-xs text-gray-500">{{ $recommendation['evidence'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-2xl font-bold">Conclusion</h2>
            <p class="mt-2 text-gray-700">{{ $conclusion }}</p>
        </section>
    </div>
</x-layouts.app>
