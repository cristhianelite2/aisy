@php($top = max(1, reset($funnel)))
<section aria-labelledby="funnel-title" class="card p-5">
    <h2 id="funnel-title" class="text-sm font-extrabold text-slate-900">Embudo de prospección</h2>
    <ol class="mt-4 grid gap-3 sm:grid-cols-5">
        @foreach($funnel as $label => $count)
            <li>
                <div class="stat-label">{{ $label }}</div>
                <div class="stat-value">{{ $count }}</div>
                <div class="mt-2 h-1.5 rounded-full bg-slate-100" aria-hidden="true">
                    <div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ round($count / $top * 100) }}%"></div>
                </div>
                @unless($loop->first)<div class="mt-1 text-[11px] font-semibold text-slate-500">{{ round($count / $top * 100) }}% de contactados</div>@endunless
            </li>
        @endforeach
    </ol>
</section>
