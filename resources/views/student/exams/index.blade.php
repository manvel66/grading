@extends('layouts.main')
@section('title', 'Ujian')
@section('width', 'max-w-3xl')
@section('content')
<h1 class="font-display text-3xl font-bold">Ujian untuk Anda</h1>
<p class="mt-1 mb-7 text-slate-600">Pilih ujian lalu tulis jawaban dengan kalimat Anda sendiri.</p>

@forelse($exams as $e)
    @php $isDone = in_array($e->id, $done); @endphp
    <div class="card mb-3 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="font-display text-lg font-bold">{{ $e->title }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $e->questions_count }} soal uraian singkat</p>
        </div>
        @if($isDone)
            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-green-700">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                Jawaban sudah dikumpulkan
            </span>
        @else
            <a href="{{ route('student.exams.show', $e) }}" class="btn btn-primary shrink-0">Mulai mengerjakan</a>
        @endif
    </div>
@empty
    <div class="rounded-xl border border-dashed border-rule bg-white/60 p-10 text-center">
        <p class="font-display text-lg font-bold">Belum ada ujian</p>
        <p class="mt-1 text-sm text-slate-600">Ujian yang dipublikasikan guru akan muncul di sini.</p>
    </div>
@endforelse
@endsection
