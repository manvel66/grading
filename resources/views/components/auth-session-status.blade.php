@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-[#B7E1C1] bg-[#F2FBF4] px-3.5 py-2.5 text-sm font-medium text-[#1E6B3A]']) }}>
        {{ $status }}
    </div>
@endif
