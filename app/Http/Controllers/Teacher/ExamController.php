<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index()
    {
        $exams = Exam::where('teacher_id', auth()->id())->withCount(['questions', 'submissions'])->latest()->get();
        return view('teacher.exams.index', compact('exams'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['title' => 'required|max:255', 'description' => 'nullable|string']);
        $exam = Exam::create($d + ['teacher_id' => auth()->id()]);
        return redirect()->route('teacher.exams.show', $exam)->with('ok', 'Ujian dibuat. Tambahkan soal.');
    }

    public function show(Exam $exam)
    {
        $exam->ensureOwner();
        $exam->load('questions');
        return view('teacher.exams.show', compact('exam'));
    }

    public function togglePublish(Exam $exam)
    {
        $exam->ensureOwner();
        $exam->update(['is_published' => !$exam->is_published]);
        return back()->with('ok', $exam->is_published ? 'Ujian dipublikasikan.' : 'Ujian disembunyikan.');
    }

    public function destroy(Exam $exam)
    {
        $exam->ensureOwner();
        $exam->delete();
        return redirect()->route('teacher.exams.index')->with('ok', 'Ujian dihapus.');
    }
}
