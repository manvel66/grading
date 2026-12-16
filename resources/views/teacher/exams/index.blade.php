@extends('layouts.main')
@section('title', 'Ujian saya')
@section('width', 'max-w-4xl')
@section('content')
<h1 class="font-display text-3xl font-bold">Ujian saya</h1>
<p class="mt-1 mb-4 text-slate-600">Buat soal dan rubrik, lalu biarkan AI menilai jawaban siswa.</p>
<x-ai-status />
<div class="mb-7"></div>

<form method="POST" action="{{ route('teacher.exams.store') }}" class="card mb-8 p-5">
    @csrf
    <label for="title" class="mb-1.5 block text-sm font-semibold">Buat ujian baru</label>
    <div class="flex flex-col gap-3 sm:flex-row">
        <input id="title" name="title" required class="field" placeholder="Contoh: Ulangan harian Biologi, sistem pencernaan" value="{{ old('title') }}">
        <button class="btn btn-primary shrink-0">Buat ujian</button>
    </div>
    <textarea name="description" rows="2" class="field mt-3" placeholder="Petunjuk untuk siswa (opsional)">{{ old('description') }}</textarea>
</form>

@forelse($exams as $e)
    <div class="card mb-3 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('teacher.exams.show', $e) }}" class="font-display text-lg font-bold hover:text-brand">{{ $e->title }}</a>
            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                <span>{{ $e->questions_count }} soal</span>
                <span>{{ $e->submissions_count }} siswa mengumpulkan</span>
                <span class="inline-flex items-center gap-1.5 font-medium {{ $e->is_published ? 'text-green-700' : 'text-slate-500' }}">
                    <span class="h-2 w-2 rounded-full {{ $e->is_published ? 'bg-green-600' : 'bg-slate-400' }}"></span>
                    {{ $e->is_published ? 'Dipublikasikan' : 'Draf' }}
                </span>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <a href="{{ route('teacher.exams.show', $e) }}" class="btn btn-ghost">Kelola soal</a>
            <a href="{{ route('teacher.exams.results', $e) }}" class="btn btn-primary">Hasil</a>
        </div>
    </div>
@empty
    <div class="rounded-xl border border-dashed border-rule bg-white/60 p-10 text-center">
        <p class="font-display text-lg font-bold">Belum ada ujian</p>
        <p class="mt-1 text-sm text-slate-600">Isi judul di atas dan klik “Buat ujian” untuk memulai.</p>
    </div>
@endforelse
@endsection
