@props(['score' => null, 'size' => 'md'])
@php
    $c = [0 => ['#B8362A', '#fff'], 1 => ['#C9621A', '#fff'], 2 => ['#E3B02A', '#1B2A41'], 3 => ['#4F8A2B', '#fff'], 4 => ['#1F7A4D', '#fff']];
    $dim = $size === 'lg' ? 'h-10 w-10 text-lg' : ($size === 'sm' ? 'h-6 w-6 text-xs' : 'h-8 w-8 text-sm');
@endphp
@if(is_null($score))
    <span class="inline-flex {{ $dim }} items-center justify-center rounded-full border border-dashed border-slate-300 text-slate-400" title="Belum dinilai">–</span>
@else
    <span class="inline-flex {{ $dim }} shrink-0 items-center justify-center rounded-full font-display font-bold"
          style="background:{{ $c[$score][0] }};color:{{ $c[$score][1] }}" title="Skor {{ $score }}">{{ $score }}</span>
@endif
