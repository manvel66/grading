<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function index()
    {
        $exams = Exam::where('is_published', true)->withCount('questions')->latest()->get();
        $done = Submission::where('student_id', auth()->id())->pluck('exam_id')->all();
        return view('student.exams.index', compact('exams', 'done'));
    }

    public function show(Exam $exam)
    {
        abort_unless($exam->is_published, 404);
        if ($this->submitted($exam)) {
            return redirect()->route('student.exams.index')->with('error', 'Anda sudah mengerjakan ujian ini.');
        }
        $exam->load('questions');
        return view('student.exams.take', compact('exam'));
    }

    public function submit(Request $r, Exam $exam)
    {
        abort_unless($exam->is_published, 404);
        if ($this->submitted($exam)) {
            return redirect()->route('student.exams.index')->with('error', 'Anda sudah mengerjakan ujian ini.');
        }
        $r->validate(['answers' => 'nullable|array', 'answers.*' => 'nullable|string|max:3000']);
        $exam->load('questions');

        DB::transaction(function () use ($r, $exam) {
            $s = Submission::create(['exam_id' => $exam->id, 'student_id' => auth()->id(), 'submitted_at' => now()]);
            foreach ($exam->questions as $q) {
                $t = trim((string) $r->input("answers.{$q->id}"));
                $s->answers()->create(['question_id' => $q->id, 'answer_text' => $t === '' ? null : $t]);
            }
        });

        return redirect()->route('student.exams.index')->with('ok', 'Jawaban tersimpan. Terima kasih!');
    }

    private function submitted(Exam $exam): bool
    {
        return Submission::where('exam_id', $exam->id)->where('student_id', auth()->id())->exists();
    }
}
