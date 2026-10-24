<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Jobs\GradeAnswerJob;
use App\Models\Exam;
use App\Services\GradingExporter;
use Illuminate\Support\Facades\Bus;

class GradingController extends Controller
{
    public function results(Exam $exam)
    {
        $exam->ensureOwner();
        $answers = $exam->answers()->with(['submission.student', 'question'])->get()->sortBy([
            fn ($a, $b) => $a->submission->student->name <=> $b->submission->student->name,
            fn ($a, $b) => $a->question->position <=> $b->question->position,
        ]);
        $running = $this->isRunning($exam);
        return view('teacher.exams.results', compact('exam', 'answers', 'running'));
    }

    /** Tombol "Mulai Penilaian AI": antrekan semua jawaban belum dinilai sebagai satu batch. */
    public function start(Exam $exam)
    {
        $exam->ensureOwner();

        if ($this->isRunning($exam)) {
            return back()->with('error', 'Penilaian masih berjalan.');
        }

        // Jawaban kosong langsung diberi skor 0 tanpa memanggil API.
        $exam->answers()->where('status', '!=', 'graded')->whereNull('answer_text')->update([
            'status' => 'graded', 'ai_score' => 0, 'ai_reason' => 'Jawaban kosong.',
            'ai_raw' => null, 'error' => null, 'graded_at' => now(),
        ]);

        $ids = $exam->answers()->where('status', '!=', 'graded')->pluck('id');
        if ($ids->isEmpty()) {
            return back()->with('error', 'Tidak ada jawaban yang perlu dinilai.');
        }

        $exam->answers()->whereIn('answers.id', $ids)->update(['status' => 'queued', 'error' => null]);

        $batch = Bus::batch($ids->map(fn ($id) => new GradeAnswerJob($id))->all())
            ->name("grade-exam-{$exam->id}")
            ->allowFailures()
            ->dispatch();

        $exam->update(['grading_batch_id' => $batch->id]);

        return back()->with('ok', "{$ids->count()} jawaban masuk antrean penilaian.");
    }

    public function progress(Exam $exam)
    {
        $exam->ensureOwner();
        $c = $exam->answers()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $total = $c->sum();
        $graded = (int) ($c['graded'] ?? 0);
        return response()->json([
            'total' => $total, 'graded' => $graded, 'failed' => (int) ($c['failed'] ?? 0),
            'percent' => $total ? round($graded / $total * 100) : 0,
            'running' => $this->isRunning($exam),
        ]);
    }

    public function export(Exam $exam, string $format)
    {
        $exam->ensureOwner();
        return GradingExporter::download($exam, $format);
    }

    private function isRunning(Exam $exam): bool
    {
        if (!$exam->grading_batch_id) return false;
        $b = Bus::findBatch($exam->grading_batch_id);
        return $b && !$b->finished() && !$b->cancelled();
    }
}
