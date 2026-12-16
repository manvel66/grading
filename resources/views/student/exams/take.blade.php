@extends('layouts.main')
@section('title', $exam->title)
@section('width', 'max-w-5xl')
@section('content')
<div class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
    <aside class="space-y-4 lg:sticky lg:top-20 lg:self-start">
        <div class="card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Ujian</p>
            <h1 class="mt-1 font-display text-lg font-bold leading-snug">{{ $exam->title }}</h1>
        </div>

        <div class="card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Terjawab</p>
            <p class="mt-1 font-display text-2xl font-bold leading-none">
                <span id="count">0</span>
                <span class="text-sm font-medium text-slate-500">dari {{ $exam->questions->count() }} soal</span>
            </p>
        </div>

        <div class="card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Soal</p>

            <div id="nav" class="mt-3 grid grid-cols-6 gap-2">
                @foreach($exam->questions as $q)
                    <button type="button"
                            data-nav="{{ $loop->index }}"
                            aria-label="Buka soal {{ $loop->iteration }}"
                            aria-current="false"
                            class="flex aspect-square items-center justify-center rounded-lg border text-sm font-semibold transition">{{ $loop->iteration }}</button>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-brand bg-brand"></span>Terjawab</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rule bg-paper"></span>Belum</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rule bg-paper ring-2 ring-brand"></span>Aktif</span>
            </div>
        </div>
    </aside>

    <div class="min-w-0">
        <form id="exam" method="POST" action="{{ route('student.exams.submit', $exam) }}">
            @csrf

            <section class="card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <button type="button" id="prev" disabled
                            class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-rule bg-white px-2.5 py-1.5 text-xs font-semibold text-ink transition hover:bg-paper disabled:cursor-not-allowed disabled:opacity-50 sm:px-3.5 sm:py-2 sm:text-sm">
                        &larr; Sebelumnya
                    </button>

                    <h2 class="min-w-0 truncate text-center font-display text-base font-bold text-brand sm:text-lg">
                        Pertanyaan <span id="currentNo">1</span>
                    </h2>

                    <button type="button" id="next" disabled
                            class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-rule bg-white px-2.5 py-1.5 text-xs font-semibold text-ink transition hover:bg-paper disabled:cursor-not-allowed disabled:opacity-50 sm:px-3.5 sm:py-2 sm:text-sm">
                        Selanjutnya &rarr;
                    </button>
                </div>

                @if($exam->description)
                    <p class="mt-4 whitespace-pre-line rounded-lg border-l-4 border-[#F7D154] bg-paper px-4 py-3 text-sm text-slate-700">{{ $exam->description }}</p>
                @endif

                @foreach($exam->questions as $q)
                    <div data-panel="{{ $loop->index }}" data-number="{{ $loop->iteration }}" @if(!$loop->first) hidden @endif class="mt-5">
                        <label for="a{{ $q->id }}" class="block whitespace-pre-line font-display text-base font-medium leading-relaxed sm:text-lg">{{ $q->body }}</label>

                        <textarea id="a{{ $q->id }}" name="answers[{{ $q->id }}]" rows="8" maxlength="3000"
                                  class="ruled mt-3" placeholder="Tulis jawaban Anda di sini">{{ old("answers.{$q->id}") }}</textarea>

                        <p class="mt-1 text-right text-xs text-slate-500"><span data-len>0</span> / 3000 karakter</p>
                    </div>
                @endforeach

                <div class="mt-6 flex flex-col gap-3 border-t border-rule pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Draf tersimpan otomatis di browser ini. Jawaban tidak bisa diubah setelah dikumpulkan.</p>
                    <button id="submitBtn" class="btn btn-primary shrink-0">Kumpulkan Jawaban</button>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
const form = document.getElementById('exam');
const key = 'draft:exam:{{ $exam->id }}:{{ auth()->id() }}';
const panels = [...form.querySelectorAll('[data-panel]')];
const navs = [...document.querySelectorAll('[data-nav]')];
const areas = [...form.querySelectorAll('textarea')];
const lens = [...form.querySelectorAll('[data-len]')];
const count = document.getElementById('count');
const currentNo = document.getElementById('currentNo');
const prevBtn = document.getElementById('prev');
const nextBtn = document.getElementById('next');
const isiKelas = ['border-brand', 'bg-brand', 'text-white', 'hover:bg-brand-dark'];
const kosongKelas = ['border-rule', 'bg-paper', 'text-slate-600', 'hover:bg-white'];
let current = 0, submitting = false, draft = {};

try { draft = JSON.parse(localStorage.getItem(key) || '{}'); } catch (e) {}
areas.forEach(t => { if (!t.value && draft[t.name]) t.value = draft[t.name]; });

function paintNav(btn, terisi) {
    if (!btn) return;
    btn.classList.remove(...isiKelas, ...kosongKelas);
    btn.classList.add(...(terisi ? isiKelas : kosongKelas));
}

function show(i) {
    if (!panels.length) return;
    current = Math.max(0, Math.min(i, panels.length - 1));
    panels.forEach((p, idx) => { p.hidden = idx !== current; });
    currentNo.textContent = panels[current].dataset.number;
    navs.forEach((b, idx) => {
        b.classList.toggle('ring-2', idx === current);
        b.classList.toggle('ring-brand', idx === current);
        b.classList.toggle('ring-offset-2', idx === current);
        b.setAttribute('aria-current', idx === current ? 'true' : 'false');
    });
    prevBtn.disabled = current === 0;
    nextBtn.disabled = current === panels.length - 1;
}

function sync() {
    let n = 0, d = {};
    areas.forEach((t, i) => {
        const terisi = t.value.trim() !== '';
        if (terisi) { n++; d[t.name] = t.value; }
        paintNav(navs[i], terisi);
        if (lens[i]) lens[i].textContent = t.value.length;
    });
    count.textContent = n;
    try { localStorage.setItem(key, JSON.stringify(d)); } catch (e) {}
    return n;
}

areas.forEach(t => t.addEventListener('input', sync));

navs.forEach(b => b.addEventListener('click', () => show(Number(b.dataset.nav))));
prevBtn.addEventListener('click', () => show(current - 1));
nextBtn.addEventListener('click', () => show(current + 1));

sync();
show(0);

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
