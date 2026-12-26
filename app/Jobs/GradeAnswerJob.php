<?php

namespace App\Jobs;

use App\Models\Answer;
use App\Services\OpenAiGrader;
use App\Support\AiError;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

class GradeAnswerJob implements ShouldQueue
{
    use Batchable, Queueable, InteractsWithQueue;

    /**
     * Batas percobaan (berapa kali job diambil dari antrean).
     *
     * PENTING: middleware RateLimited me-RELEASE job saat kuota AI penuh, dan
     * queue database menghitung SETIAP pengambilan job sebagai satu percobaan
     * (`attempts` bertambah saat job di-pop). Nilai kecil (dulu 5) membuat job
     * mati dengan MaxAttemptsExceeded HANYA karena menunggu kuota rate limit,
     * padahal API-nya tidak pernah gagal. Karena itu batasnya dibuat longgar;
     * kegagalan API yang sesungguhnya dibatasi oleh $maxExceptions di bawah.
     */
    public int $tries = 50;

    /**
     * Batas kegagalan NYATA (exception dari pemanggilan API), terpisah dari
     * release akibat rate limit. Release TIDAK dihitung sebagai exception,
     * sehingga jawaban yang API-nya benar-benar error tetap gagal cepat,
     * sementara job yang hanya menunggu kuota tidak ikut mati.
     */
    public int $maxExceptions = 3;

    /** Total masa tunggu antar percobaan: 10 + 30 + 60 + 120 detik (~3,5 menit). */
    public function backoff(): array { return [10, 30, 60, 120]; }

    public function __construct(public int $answerId) {}

    /** Batasi jumlah request/menit ke API AI (lihat RateLimiter::for('ai') di AppServiceProvider). */
    public function middleware(): array { return [new RateLimited('ai')]; }

    public function handle(OpenAiGrader $grader): void
    {
        if ($this->batch()?->cancelled()) return;

        $answer = Answer::with('question')->find($this->answerId);
        if (!$answer || $answer->status === 'graded') return;

        // Soal sudah hilang / tidak bisa dinilai: tandai gagal tanpa memanggil API.
        if (!$answer->question) {
            $answer->update(['status' => 'failed', 'error' => 'Soal tidak ditemukan.']);

            return;
        }

        $answer->update(['status' => 'processing']);

        $r = $grader->grade($answer->question, $answer->answer_text);

        $answer->update([
            'status' => 'graded',
            'ai_score' => $r['score'],
            'ai_reason' => $r['reason'],
            'ai_raw' => $r['raw'],
            'error' => null,
            'graded_at' => now(),
        ]);
    }

    public function failed(Throwable $e): void
    {
        Answer::whereKey($this->answerId)->update([
            'status' => 'failed',
            'error' => AiError::dariPesan($e->getMessage()),
        ]);
    }
}
