<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Jobs\GradeAnswerJob;
use App\Models\Exam;
use App\Services\GradingExporter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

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
        $stalled = $this->isStalled($exam);
        $queuedJobs = DB::table('jobs')->count();
        return view('teacher.exams.results', compact('exam', 'answers', 'running', 'stalled', 'queuedJobs'));
    }

    /** Tombol "Mulai Penilaian AI": antrekan semua jawaban belum dinilai sebagai satu batch. */
    public function start(Exam $exam)
    {
        $exam->ensureOwner();

        if ($this->isRunning($exam)) {
            return back()->with('error', 'Penilaian masih berjalan.');
        }

        // Jawaban kosong langsung diberi skor 0 tanpa memanggil API.
        $exam->answers()->whereIn('status', ['pending', 'queued', 'processing', 'failed'])->where(function ($q) {
            $q->whereNull('answer_text')->orWhere('answer_text', '');
        })->update([
            'status' => 'graded', 'ai_score' => 0, 'ai_reason' => 'Jawaban kosong.',
            'ai_raw' => null, 'error' => null, 'graded_at' => now(),
        ]);

        $ids = $exam->answers()
            ->whereIn('status', ['pending', 'queued', 'processing', 'failed'])
            ->pluck('id');
        if ($ids->isEmpty()) {
            return back()->with('error', 'Tidak ada jawaban yang perlu dinilai.');
        }

        $exam->answers()->whereIn('answers.id', $ids)->update(['status' => 'queued', 'error' => null]);

        // Buang job lama/duplikat milik ujian ini sebelum mengantrekan batch baru.
        // Job duplikat (sisa klik berulang) ikut memakan kuota rate limit AI
        // sehingga jawaban yang sah tidak pernah sempat dinilai (nilai tak pernah 100%).
        $this->bersihkanJobLama($exam);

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
        $stalled = $this->isStalled($exam);
        $antrean = DB::table('jobs')->count();
        return response()->json([
            'total' => $total, 'graded' => $graded, 'failed' => (int) ($c['failed'] ?? 0),
            'percent' => $total ? round($graded / $total * 100) : 0,
            'running' => $this->isRunning($exam),
            'stalled' => $stalled,
            'queued_jobs' => $antrean,
        ]);
    }

    public function export(Exam $exam, string $format)
    {
        $exam->ensureOwner();
        return GradingExporter::download($exam, $format);
    }

    /**
     * Batch dianggap masih berjalan hanya jika ada jawaban yang benar-benar
     * menunggu (queued/processing) DAN batch-nya belum selesai.
     *
     * Sebelumnya cukup memeriksa batch->finished(). Akibatnya batch yang
     * menggantung (job gagal / worker mati) membuat spinner "Sedang menilai…"
     * tidak pernah berhenti.
     */
    private function isRunning(Exam $exam): bool
    {
        $adaMenunggu = $exam->answers()
            ->whereIn('status', ['queued', 'processing'])
            ->exists();

        if (!$adaMenunggu) return false;

        // Worker mati / job macet: tidak ada progres dalam batas waktu -> bukan running.
        if ($this->isStalled($exam)) return false;

        if (!$exam->grading_batch_id) return true;

        $b = Bus::findBatch($exam->grading_batch_id);

        return $b === null || (!$b->finished() && !$b->cancelled());
    }

    /**
     * Deteksi penilaian yang berhenti di tengah jalan.
     *
     * Penyebab paling umum: queue worker tidak dijalankan, sehingga job hanya
     * menumpuk di tabel `jobs` dan tidak pernah diproses.
     */
    private function isStalled(Exam $exam): bool
    {
        $adaMenunggu = $exam->answers()
            ->whereIn('status', ['queued', 'processing'])
            ->exists();

        if (!$adaMenunggu) return false;

        // Toleransi singkat agar job yang baru diantrekan tidak langsung disebut macet.
        $toleransi = (int) config('services.ai.queue_grace_seconds', 60);
        $batas = now()->subSeconds($toleransi)->timestamp;

        // Hanya periksa job milik ujian INI, dicocokkan lewat batch penilaiannya.
        // Sebelumnya seluruh tabel `jobs` diperiksa, sehingga sisa job ujian lain
        // (atau job duplikat lama) membuat SEMUA ujian terlihat "macet" padahal
        // ujian ini sedang berjalan normal.
        $jobUjian = $exam->grading_batch_id
            ? DB::table('jobs')->where('payload', 'like', '%' . $exam->grading_batch_id . '%')
            : null;

        // Job milik ujian ini yang sudah jatuh tempo tetapi belum diambil worker
        // berarti worker tidak jalan.
        if ($jobUjian && (clone $jobUjian)->whereNull('reserved_at')->where('available_at', '<=', $batas)->exists()) {
            return true;
        }

        // Tidak ada job milik ujian ini padahal masih ada jawaban menunggu:
        // job hilang (mis. database dibersihkan) sehingga perlu dinilai ulang.
        if (!$jobUjian || !(clone $jobUjian)->exists()) {
            $terakhir = $exam->answers()
                ->whereIn('status', ['queued', 'processing'])
                ->max('updated_at');

            return $terakhir && Carbon::parse($terakhir)->lt(now()->subSeconds($toleransi));
        }

        return false;
    }

    /**
     * Hapus job antrean lama milik ujian ini yang belum diambil worker.
     *
     * Job ini biasanya duplikat dari klik "Mulai penilaian" berulang. Karena
     * tiap job (termasuk duplikat) memakai jatah RateLimited('ai'), tumpukan
     * duplikat membuat jawaban yang benar-benar perlu dinilai terus tertunda
     * dan akhirnya gagal. Job yang sedang diproses (reserved_at terisi) tidak
     * disentuh.
     */
    private function bersihkanJobLama(Exam $exam): void
    {
        $answerIds = $exam->answers()->pluck('id')->all();

        if (empty($answerIds)) return;

        DB::table('jobs')
            ->whereNull('reserved_at')
            ->get(['id', 'payload'])
            ->each(function ($job) use ($answerIds) {
                if (preg_match('/answerId\\\\?";i:(\d+)/', (string) $job->payload, $m)
                    && in_array((int) $m[1], $answerIds, true)) {
                    DB::table('jobs')->where('id', $job->id)->delete();
                }
            });
    }
}
