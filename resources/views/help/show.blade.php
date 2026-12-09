@php([$title, $summary] = $topics[$topic])
<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1184px]">
        <nav class="mb-4 flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]" aria-label="Breadcrumb">
            <a href="{{ route('help.index') }}" class="font-semibold text-[#00523f] hover:underline">Pusat bantuan</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-[#1f2933]">{{ $title }}</span>
        </nav>

        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 lg:grid-cols-[250px_minmax(0,1fr)]">
            <aside class="min-w-0 lg:sticky lg:top-6">
                <nav aria-label="Topik bantuan" class="flex gap-1.5 overflow-x-auto rounded-[22px] border border-[#e1ece6] bg-white p-2 lg:flex-col lg:overflow-visible">
                    @foreach ($topics as $slug => [$label])
                        <a href="{{ route('help.show', $slug) }}" @if ($slug === $topic) aria-current="page" @endif
                           class="shrink-0 rounded-[14px] px-3.5 py-2.5 text-[14px] font-bold whitespace-nowrap transition {{ $slug === $topic ? 'bg-[#00523f] text-white' : 'text-[#1f2933] hover:bg-[#f3f8f5]' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </aside>

            <article class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-8">
                <h1 class="text-[26px] leading-tight font-extrabold text-[#00382a] sm:text-[30px]">{{ $title }}</h1>
                <div class="help-content mt-2 text-[15px] leading-[1.75] text-[#3f5249]">
                    @include('help.topics.'.$topic)
                </div>
            </article>
        </div>
    </div>
</x-layouts.app>
