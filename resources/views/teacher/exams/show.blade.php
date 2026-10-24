@extends('layouts.main')
@section('title', $exam->title)
@section('width', 'max-w-4xl')
@section('content')
<a href="{{ route('teacher.exams.index') }}" class="text-sm font-medium text-slate-500 hover:text-ink">&larr; Semua ujian</a>
<div class="mt-2 mb-7 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0">
        <h1 class="font-display text-3xl font-bold">{{ $exam->title }}</h1>
        @if($exam->description)<p class="mt-1 text-slate-600">{{ $exam->description }}</p>@endif
    </div>
    <div class="flex shrink-0 flex-wrap gap-2">
        <form method="POST" action="{{ route('teacher.exams.publish', $exam) }}">@csrf
            <button class="btn btn-ghost">
                <span class="h-2 w-2 rounded-full {{ $exam->is_published ? 'bg-green-600' : 'bg-slate-400' }}"></span>
                {{ $exam->is_published ? 'Dipublikasikan. Klik untuk sembunyikan' : 'Draf. Klik untuk publikasikan' }}
            </button>
        </form>
        <a href="{{ route('teacher.exams.results', $exam) }}" class="btn btn-primary">Hasil dan penilaian</a>
    </div>
</div>

<div class="mb-3 flex items-center justify-between">
    <h2 class="font-display text-xl font-bold">Soal <span class="text-slate-400">{{ $exam->questions->count() }}</span></h2>
    <a href="#tambah" class="text-sm font-semibold text-brand hover:underline">Tambah soal</a>
</div>

@forelse($exam->questions as $q)
    <details class="card mb-3">
        <summary class="flex items-start gap-3 p-4">
            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-ink font-display text-sm font-bold text-white">{{ $q->position }}</span>
            <span class="min-w-0 flex-1">
                <span class="block font-medium">{{ \Illuminate\Support\Str::limit($q->body, 140) }}</span>
                <span class="mt-2 flex items-center gap-1">
                    @foreach(range(0,4) as $i)<x-score-chip :score="$i" size="sm" />@endforeach
                </span>
            </span>
            <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-slate-500">
                Ubah
                <svg class="chev h-4 w-4 transition-transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg>
            </span>
        </summary>
        <div class="border-t border-rule p-5">
            <form method="POST" action="{{ route('teacher.questions.update', $q) }}">
                @csrf @method('PUT')
                @include('teacher.exams._question_form', ['question' => $q])
                <div class="mt-5 flex items-center justify-between">
                    <button class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
            <form method="POST" action="{{ route('teacher.questions.destroy', $q) }}" class="mt-3" onsubmit="return confirm('Hapus soal ini beserta jawaban siswa untuk soal ini?')">
                @csrf @method('DELETE')
                <button class="text-sm font-medium text-red-700 hover:underline">Hapus soal</button>
            </form>
        </div>
    </details>
@empty
    <div class="rounded-xl border border-dashed border-rule bg-white/60 p-8 text-center">
        <p class="font-display text-lg font-bold">Belum ada soal</p>
        <p class="mt-1 text-sm text-slate-600">Tambahkan soal pertama di formulir bawah.</p>
    </div>
@endforelse

<h2 id="tambah" class="mt-10 mb-3 font-display text-xl font-bold">Tambah soal</h2>
<form method="POST" action="{{ route('teacher.questions.store', $exam) }}" class="card p-5">
    @csrf
    @include('teacher.exams._question_form')
    <button class="btn btn-primary mt-5">Tambah soal</button>
</form>

<div class="mt-12 border-t border-rule pt-6">
    <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}" onsubmit="return confirm('Hapus ujian ini beserta semua soal dan jawaban siswa? Tindakan ini tidak bisa dibatalkan.')">
        @csrf @method('DELETE')
        <button class="btn btn-danger">Hapus ujian ini</button>
    </form>
</div>
@endsection
