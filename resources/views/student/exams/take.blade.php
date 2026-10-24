@extends('layouts.main')
@section('title', $exam->title)
@section('width', 'max-w-3xl')
@section('content')
<div class="sticky top-14 z-20 -mx-4 mb-6 border-b border-rule bg-paper/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
    <div class="flex items-center justify-between gap-4">
        <h1 class="truncate font-display text-lg font-bold">{{ $exam->title }}</h1>
        <p class="shrink-0 text-sm text-slate-600"><b id="count" class="text-ink">0</b> dari {{ $exam->questions->count() }} terjawab</p>
    </div>
    <div class="mt-2 flex gap-1.5" aria-hidden="true">
        @foreach($exam->questions as $q)<div class="seg" data-seg></div>@endforeach
    </div>
</div>

@if($exam->description)
    <p class="mb-6 rounded-lg border-l-4 border-[#F7D154] bg-white px-4 py-3 text-sm text-slate-700">{{ $exam->description }}</p>
@endif

<form id="exam" method="POST" action="{{ route('student.exams.submit', $exam) }}" class="space-y-7">
    @csrf
    @foreach($exam->questions as $q)
        <section>
            <label for="a{{ $q->id }}" class="mb-2.5 flex gap-3">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-ink font-display text-sm font-bold text-white">{{ $q->position }}</span>
                <span class="font-display text-lg font-medium leading-snug">{{ $q->body }}</span>
            </label>
            <textarea id="a{{ $q->id }}" name="answers[{{ $q->id }}]" rows="4" maxlength="3000" class="ruled" placeholder="Tulis jawaban Anda di sini">{{ old("answers.{$q->id}") }}</textarea>
            <p class="mt-1 text-right text-xs text-slate-500"><span data-len>0</span> / 3000 karakter</p>
        </section>
    @endforeach

    <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Jawaban tidak bisa diubah setelah dikumpulkan. Draf Anda tersimpan otomatis di browser ini.</p>
        <button id="submitBtn" class="btn btn-primary shrink-0">Kumpulkan jawaban</button>
    </div>
</form>

<script>
const form = document.getElementById('exam');
const key = 'draft:exam:{{ $exam->id }}:{{ auth()->id() }}';
const areas = [...form.querySelectorAll('textarea')];
const segs = [...document.querySelectorAll('[data-seg]')];
const lens = [...document.querySelectorAll('[data-len]')];
const count = document.getElementById('count');
let submitting = false, draft = {};

try { draft = JSON.parse(localStorage.getItem(key) || '{}'); } catch (e) {}
areas.forEach(t => { if (!t.value && draft[t.name]) t.value = draft[t.name]; });

function sync() {
    let n = 0, d = {};
    areas.forEach((t, i) => {
        const on = t.value.trim() !== '';
        if (on) { n++; d[t.name] = t.value; }
        segs[i].classList.toggle('on', on);
        lens[i].textContent = t.value.length;
    });
    count.textContent = n;
    try { localStorage.setItem(key, JSON.stringify(d)); } catch (e) {}
    return n;
}
areas.forEach(t => t.addEventListener('input', sync));
sync();

form.addEventListener('submit', e => {
    const empty = areas.length - sync();
    const msg = empty ? `${empty} soal belum dijawab. Tetap kumpulkan?` : 'Kumpulkan jawaban sekarang? Anda tidak bisa mengubahnya lagi.';
    if (!confirm(msg)) { e.preventDefault(); return; }
    submitting = true;
    try { localStorage.removeItem(key); } catch (err) {}
    document.getElementById('submitBtn').disabled = true;
});
window.addEventListener('beforeunload', e => { if (!submitting && sync() > 0) { e.preventDefault(); e.returnValue = ''; } });
</script>
@endsection
