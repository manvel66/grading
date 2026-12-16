@extends('layouts.main')
@section('title', 'Hasil ' . $exam->title)
@section('content')
@php
    $total  = $answers->count();
    $graded = $answers->where('status', 'graded')->count();
    $failed = $answers->where('status', 'failed')->count();
    $dist   = $answers->where('status', 'graded')->groupBy('ai_score')->map->count();
    $maxN   = max(1, (int) ($dist->max() ?? 1));
    $color  = [0 => '#B8362A', 1 => '#C9621A', 2 => '#E3B02A', 3 => '#4F8A2B', 4 => '#1F7A4D'];
    $label  = ['pending' => 'Belum dinilai', 'queued' => 'Dalam antrean', 'processing' => 'Diproses', 'failed' => 'Gagal'];
@endphp

<a href="{{ route('teacher.exams.show', $exam) }}" class="text-sm font-medium text-slate-500 hover:text-ink">&larr; {{ $exam->title }}</a>
<x-ai-status />
<div class="mt-2 mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <h1 class="font-display text-3xl font-bold">Hasil dan penilaian</h1>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('teacher.exams.export', [$exam, 'xlsx']) }}" class="btn btn-ghost">Unduh Excel</a>
        <a href="{{ route('teacher.exams.export', [$exam, 'csv']) }}" class="btn btn-ghost">Unduh CSV</a>
    </div>
</div>

<section class="card mb-6 grid gap-8 p-6 lg:grid-cols-5">
    <div class="lg:col-span-3">
        <p id="label" class="font-display text-2xl font-bold">{{ $graded }} dari {{ $total }} jawaban sudah dinilai</p>
        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-rule" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $total ? round($graded / $total * 100) : 0 }}">
            <div id="bar" class="h-full rounded-full bg-brand transition-all duration-500" style="width: {{ $total ? round($graded / $total * 100) : 0 }}%"></div>
        </div>
        <p id="failed" class="mt-2 min-h-[1.25rem] text-sm text-red-700">{{ $failed ? "$failed jawaban gagal dinilai. Klik tombol di bawah untuk mencoba lagi." : '' }}</p>

        @if($stalled)
            <div role="alert" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                @if($queuedJobs > 0)
                    Penilaian macet: <b>{{ $queuedJobs }} job</b> menunggu di antrean tetapi tidak diproses.
                    Jalankan <code class="rounded bg-white px-1 py-0.5 font-mono text-[12px]">php artisan queue:work</code> di terminal,
                    lalu klik <b>Coba nilai ulang</b>.
                @else
                    Penilaian macet: job antrean hilang. Klik <b>Coba nilai ulang</b> untuk memulai lagi.
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('teacher.exams.grade', $exam) }}" class="mt-4" id="gradeForm">@csrf
            <button id="btn" class="btn btn-primary" @disabled($running || $total === 0)>
                <svg id="spin" class="{{ $running ? '' : 'hidden' }} h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <span id="btnText">{{ $running ? 'Sedang menilai…' : ($failed ? 'Coba nilai ulang' : 'Mulai penilaian AI') }}</span>
            </button>
        </form>
        <p class="mt-3 max-w-md text-sm text-slate-600">Jawaban dinilai bertahap di latar belakang agar tidak melewati batas API. Halaman ini diperbarui otomatis.</p>
    </div>

    <div class="lg:col-span-2">
        <p class="mb-3 text-sm font-semibold">Sebaran skor AI</p>
        <div class="flex h-28 items-end gap-3">
            @foreach(range(0,4) as $i)
                @php $n = (int) ($dist[$i] ?? 0); @endphp
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                    <span class="text-sm font-semibold tabular-nums">{{ $n }}</span>
                    <div class="w-full rounded-t-md" style="height: {{ $n ? max(6, round($n / $maxN * 72)) : 3 }}px; background: {{ $n ? $color[$i] : '#DDE3DC' }}"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex gap-3">
            @foreach(range(0,4) as $i)<div class="flex flex-1 justify-center"><x-score-chip :score="$i" size="sm" /></div>@endforeach
        </div>
    </div>
</section>

<p class="mb-3 text-sm text-slate-600">Di berkas Excel, isi kolom <b>Nilai Fix Guru</b> dengan angka 0 sampai 4. Kolom <b>Nilai Akhir</b> terhitung otomatis.</p>

<section class="card overflow-hidden">
    <div class="flex flex-wrap gap-2 border-b border-rule p-3">
        @foreach(['all' => 'Semua', 'graded' => 'Sudah dinilai', 'pending' => 'Belum dinilai', 'failed' => 'Gagal'] as $k => $l)
            <button type="button" data-filter="{{ $k }}" class="filter rounded-full px-3 py-1.5 text-sm font-medium transition {{ $k === 'all' ? 'bg-ink text-white' : 'text-slate-600 hover:bg-paper' }}">{{ $l }}</button>
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-paper text-slate-600">
                <tr><th class="p-3 font-semibold">Siswa</th><th class="p-3 font-semibold">Soal</th><th class="p-3 font-semibold">Jawaban dan alasan AI</th><th class="p-3 font-semibold">Skor</th></tr>
            </thead>
            <tbody>
            @forelse($answers as $a)
                @php $g = $a->status === 'graded' ? 'graded' : ($a->status === 'failed' ? 'failed' : 'pending'); @endphp
                <tr data-group="{{ $g }}" class="border-t border-rule align-top">
                    <td class="whitespace-nowrap p-3 font-medium">{{ $a->submission->student->name }}</td>
                    <td class="max-w-xs p-3">
                        <div class="flex items-start gap-2">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded bg-ink text-[11px] font-bold text-white">{{ $a->question->position ?? '-' }}</span>
                            <span class="text-slate-600">{{ \Illuminate\Support\Str::limit($a->question->body ?? 'Soal tidak ditemukan', 140) }}</span>
                        </div>
                    </td>
                    <td class="max-w-lg p-3">
                        <p>{{ $a->answer_text ? \Illuminate\Support\Str::limit($a->answer_text, 240) : 'Tidak dijawab' }}</p>
                        @if($a->ai_reason)<p class="mt-1.5 border-l-2 border-rule pl-2.5 text-[13px] text-slate-500">{{ $a->ai_reason }}</p>@endif
                        @if($a->status === 'failed' && $a->errorSummary())<p class="mt-1.5 text-[13px] text-red-700">{{ $a->errorSummary() }}</p>@endif
                    </td>
                    <td class="p-3">
                        <x-score-chip :score="$a->ai_score" />
                        @if($a->status !== 'graded')<div class="mt-1 whitespace-nowrap text-xs text-slate-500">{{ $label[$a->status] ?? $a->status }}</div>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-10 text-center text-slate-500">Belum ada siswa yang mengumpulkan jawaban. Publikasikan ujian agar siswa bisa mengerjakannya.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
const url = @json(route('teacher.exams.progress', $exam));
const $ = id => document.getElementById(id);
let wasRunning = @json($running);

document.querySelectorAll('.filter').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.filter').forEach(x => x.className = 'filter rounded-full px-3 py-1.5 text-sm font-medium transition text-slate-600 hover:bg-paper');
    b.className = 'filter rounded-full px-3 py-1.5 text-sm font-medium transition bg-ink text-white';
    document.querySelectorAll('tbody tr[data-group]').forEach(r => r.classList.toggle('hidden', b.dataset.filter !== 'all' && r.dataset.group !== b.dataset.filter));
}));

$('gradeForm').addEventListener('submit', () => { $('btn').disabled = true; $('btnText').textContent = 'Memulai…'; $('spin').classList.remove('hidden'); });

async function tick() {
    try {
        const d = await (await fetch(url, {headers: {'Accept': 'application/json'}})).json();
        $('bar').style.width = d.percent + '%';
        $('label').textContent = `${d.graded} dari ${d.total} jawaban sudah dinilai`;
        $('failed').textContent = d.failed ? `${d.failed} jawaban gagal dinilai.` : '';

        if (d.running) { wasRunning = true; setTimeout(tick, 3000); return; }

        // Tidak lagi berjalan: kalau sebelumnya berjalan, muat ulang agar tabel ikut diperbarui.
        if (wasRunning) { location.reload(); return; }

        // Berhenti tanpa hasil: tampilkan petunjuk, lalu tetap coba lagi berkala
        // supaya halaman pulih sendiri saat worker kembali jalan.
        if (d.stalled) {
            const pesan = d.queued_jobs > 0
                ? 'Penilaian macet: antrean belum diproses. Jalankan "php artisan queue:work" lalu klik "Coba nilai ulang".'
                : 'Penilaian macet: job antrean hilang. Klik "Coba nilai ulang".';
            $('failed').textContent = pesan;
            setTimeout(tick, 15000);
        }
    } catch (e) { setTimeout(tick, 5000); }
}
if (wasRunning) tick();
</script>
@endsection
