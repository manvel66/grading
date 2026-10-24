<?php

namespace App\Jobs;

use App\Models\Answer;
use App\Services\OpenAiGrader;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Str;
use Throwable;

class GradeAnswerJob implements ShouldQueue
{
    use Batchable, Queueable, InteractsWithQueue;

    public int $maxExceptions = 5;           // error nyata (bukan kena rate limit) maks 5x

    public function __construct(public int $answerId) {}

    public function backoff(): array { return [20, 60, 120, 240, 480]; }

    public function retryUntil(): \DateTimeInterface { return now()->addHours(3); }

    /** Batasi jumlah request/menit ke OpenAI (lihat RateLimiter::for('openai') di AppServiceProvider). */
    public function middleware(): array { return [new RateLimited('openai')]; }

    public function handle(OpenAiGrader $grader): void
    {
        if ($this->batch()?->cancelled()) return;

        $answer = Answer::with('question')->find($this->answerId);
        if (!$answer || $answer->status === 'graded') return;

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
            'error' => Str::limit($e->getMessage(), 500),
        ]);
    }
}
