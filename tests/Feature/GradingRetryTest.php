<?php

namespace Tests\Feature;

use App\Jobs\GradeAnswerJob;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GradingRetryTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['email' => 'guru@example.com']);
        $this->teacher->forceFill(['role' => 'teacher'])->save();
    }

    /**
     * Inti keluhan: klik "Mulai penilaian lagi" saat ada jawaban gagal.
     * Apakah jawaban yang SUDAH dinilai ikut diulang dari awal?
     */
    public function test_nilai_ulang_hanya_mengantrekan_jawaban_yang_belum_dinilai(): void
    {
        Bus::fake();

        $exam = $this->buatUjian(3);
        [$a1, $a2, $a3] = $this->buatJawaban($exam, [
            'graded' => ['score' => 4],
            'failed' => ['error' => 'Koneksi AI gagal.'],
            'pending' => [],
        ]);

        $this->actingAs($this->teacher)
            ->post(route('teacher.exams.grade', $exam))
            ->assertRedirect();

        // Jawaban yang sudah dinilai HARUS tetap utuh (tidak diulang).
        $this->assertSame('graded', $a1->fresh()->status);
        $this->assertSame(4, $a1->fresh()->ai_score);

        // Hanya yang gagal + yang belum dinilai yang diantrekan lagi.
        $this->assertSame('queued', $a2->fresh()->status);
        $this->assertSame('queued', $a3->fresh()->status);

        Bus::assertBatchCount(1);
    }

    /**
     * Apakah job milik ujian LAIN yang sudah jatuh tempo membuat ujian ini
     * dianggap "macet" (padahal ujian ini sedang berjalan normal)?
     */
    public function test_job_asing_yang_jatuh_tempo_tidak_membuat_ujian_dianggap_macet(): void
    {
        $exam = $this->buatUjian(1);
        $this->buatJawaban($exam, ['queued' => []]);
        // Tanpa batch id, isRunning murni bergantung pada deteksi "macet".
        $exam->update(['grading_batch_id' => null]);

        // Job sisa dari ujian lain: sudah jatuh tempo & belum diambil worker.
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(10)->timestamp,
            'created_at' => now()->subMinutes(10)->timestamp,
        ]);

        $res = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.progress', $exam))
            ->json();

        $this->assertFalse($res['stalled'], 'Job milik ujian lain tidak boleh membuat ujian ini dianggap macet.');
        $this->assertTrue($res['running'], 'Ujian ini sedang berjalan, seharusnya terdeteksi running.');
    }

    /**
     * Klik berulang meninggalkan job duplikat di antrean. Job duplikat ikut
     * memakai kuota RateLimited('ai') sehingga penilaian tak pernah tuntas.
     * start() harus membuang job lama milik ujian ini, tanpa mengusik job
     * milik ujian lain maupun job yang sedang diproses (reserved).
     */
    public function test_mulai_ulang_membersihkan_job_duplikat_milik_ujian_ini(): void
    {
        Bus::fake();

        $exam = $this->buatUjian(1);
        [$answer] = $this->buatJawaban($exam, ['pending' => []]);

        $lain = $this->buatUjian(1);
        [$jawabanLain] = $this->buatJawaban($lain, ['queued' => []]);

        // Payload asli: tanda kutip di dalam JSON di-escape (answerId\";i:123).
        $payload = fn (int $id) => '{"displayName":"App\\\\Jobs\\\\GradeAnswerJob","data":{"command":"O:23:\\"App\\\\Jobs\\\\GradeAnswerJob\\":2:{s:8:\\"answerId\\";i:' . $id . ';}"}}';

        $buatJob = fn (string $p, bool $reserved = false) => DB::table('jobs')->insertGetId([
            'queue' => 'default',
            'payload' => $p,
            'attempts' => 0,
            'reserved_at' => $reserved ? now()->timestamp : null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        $duplikat = $buatJob($payload($answer->id));
        $sedangDiproses = $buatJob($payload($answer->id), true);
        $milikUjianLain = $buatJob($payload($jawabanLain->id));

        $this->actingAs($this->teacher)
            ->post(route('teacher.exams.grade', $exam))
            ->assertRedirect();

        // Duplikat ujian ini dibuang.
        $this->assertDatabaseMissing('jobs', ['id' => $duplikat]);
        // Job yang sedang diproses TIDAK boleh dibuang.
        $this->assertDatabaseHas('jobs', ['id' => $sedangDiproses]);
        // Job milik ujian lain TIDAK boleh dibuang.
        $this->assertDatabaseHas('jobs', ['id' => $milikUjianLain]);
    }

    /**
     * Job harus tahan terhadap release rate limit. Queue database menghitung
     * tiap pengambilan job sebagai satu percobaan, jadi $tries tidak boleh
     * kecil; kegagalan API yang sesungguhnya dibatasi $maxExceptions.
     */
    public function test_job_tahan_rate_limit(): void
    {
        $job = new GradeAnswerJob(1);

        $this->assertGreaterThan(20, $job->tries, 'Job harus tahan banyak release rate limit tanpa mati.');
        $this->assertSame(3, $job->maxExceptions, 'Kegagalan API nyata tetap dibatasi maxExceptions.');
    }

    private function buatUjian(int $jumlahSoal): Exam
    {
        $exam = Exam::create([
            'teacher_id' => $this->teacher->id,
            'title' => 'Ujian ' . $jumlahSoal . ' soal',
            'is_published' => true,
        ]);

        for ($i = 1; $i <= $jumlahSoal; $i++) {
            Question::create([
                'exam_id' => $exam->id,
                'position' => $i,
                'body' => 'Pertanyaan ' . $i,
                'reference_answer' => 'Kunci ' . $i,
                'rubric_0' => 'r0',
                'rubric_1' => 'r1',
                'rubric_2' => 'r2',
                'rubric_3' => 'r3',
                'rubric_4' => 'r4',
            ]);
        }

        return $exam;
    }

    /**
     * @param  array<string, array<string, mixed>>  $status  urutan status: ['graded' => [...], 'failed' => [...], ...]
     * @return array<int, Answer>
     */
    private function buatJawaban(Exam $exam, array $status): array
    {
        $student = User::factory()->create();
        $student->forceFill(['role' => 'student'])->save();

        $submission = Submission::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'submitted_at' => now(),
        ]);

        $answers = [];

        foreach ($exam->questions()->orderBy('position')->get() as $index => $question) {
            $key = array_keys($status)[$index] ?? 'pending';
            $meta = $status[$key];

            $answers[] = Answer::create([
                'submission_id' => $submission->id,
                'question_id' => $question->id,
                'answer_text' => 'Jawaban ' . $question->position,
                'status' => $key,
                'ai_score' => $meta['score'] ?? null,
                'ai_reason' => isset($meta['score']) ? 'Alasan' : null,
                'error' => $meta['error'] ?? null,
                'graded_at' => isset($meta['score']) ? now() : null,
            ]);
        }

        return $answers;
    }
}
