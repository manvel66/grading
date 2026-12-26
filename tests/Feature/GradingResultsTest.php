<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingResultsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'name' => 'Guru Penguji',
            'email' => 'guru@example.com',
        ]);
        $this->teacher->forceFill(['role' => 'teacher'])->save();
    }

    public function test_total_skor_ai_per_siswa_benar_untuk_lengkap_sebagian_dan_belum_dinilai(): void
    {
        $exam = $this->buatUjian(5);

        // Sengaja dibuat tidak berurutan agar urutan berdasarkan nama benar-benar diuji.
        $this->buatSiswa($exam, 'Citra', [null, null, null, null, null]);
        $this->buatSiswa($exam, 'Andi', [4, 3, 2, 1, 4]);
        $this->buatSiswa($exam, 'Budi', [3, 4, null, null, null]);

        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.results', $exam));

        $response->assertOk();

        // Andi: semua soal dinilai -> total 14 dari maksimal 20.
        $response->assertSee('14 / 20');
        $response->assertSee('5 dari 5 soal dinilai');

        // Budi: baru sebagian -> total 7 dan diberi keterangan "sementara".
        $response->assertSee('7 / 20');
        $response->assertSee('2 dari 5 soal dinilai');

        // Citra: belum ada jawaban yang dinilai -> total tampil "–", bukan 0.
        $response->assertSee('0 dari 5 soal dinilai');
        $response->assertSee('–');
        $response->assertDontSee('0 / 20');

        // Hanya satu siswa (Budi) yang berstatus sementara.
        $this->assertSame(1, substr_count($response->getContent(), 'sementara'));

        // Satu baris per siswa, diurutkan berdasarkan nama.
        $response->assertSeeInOrder(['Andi', 'Budi', 'Citra']);

        // Kelompok jawaban per siswa dipakai filter.
        $response->assertSee('data-groups="graded pending"', false);
        $response->assertSee('data-groups="pending"', false);
        $response->assertSee('data-answer-row', false);
    }

    public function test_maksimal_total_mengikuti_jumlah_soal_ujian(): void
    {
        $exam = $this->buatUjian(3);
        $this->buatSiswa($exam, 'Dewi', [4, 4, 4]);

        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.results', $exam));

        $response->assertOk();

        // Maksimal = 3 soal x 4 = 12, bukan di-hardcode 20.
        $response->assertSee('12 / 12');
        $response->assertSee('3 dari 3 soal dinilai');
        $response->assertDontSee('12 / 20');
    }

    public function test_menandai_jawaban_gagal_dan_kelompok_filter(): void
    {
        $exam = $this->buatUjian(4);
        $this->buatSiswa($exam, 'Eka', [4, null, null, null]);

        // Soal ke-2 gagal dinilai.
        $soalKedua = $exam->questions()->orderBy('position')->get()[1];
        $exam->answers()->where('question_id', $soalKedua->id)->update([
            'status' => 'failed',
            'ai_score' => null,
            'error' => "Koneksi API gagal.\nStack trace yang panjang disembunyikan.",
        ]);

        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.results', $exam));

        $response->assertOk();

        $response->assertSee('1 jawaban gagal dinilai');
        $response->assertSee('Koneksi API gagal.');
        $response->assertDontSee('Stack trace yang panjang disembunyikan.');

        // Urutan kelompok mengikuti nomor soal: graded, failed, pending.
        $response->assertSee('data-groups="graded failed pending"', false);
    }

    public function test_teks_soal_dan_jawaban_ditampilkan_penuh_di_detail(): void
    {
        $exam = $this->buatUjian(1);

        $soal = $exam->questions()->first();
        $soal->update(['body' => str_repeat('Pertanyaan panjang. ', 20)]);

        $jawaban = str_repeat('Jawaban panjang siswa. ', 20);
        $this->buatSiswa($exam, 'Fajar', [4], $jawaban);

        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.results', $exam));

        $response->assertOk();

        // Tidak dipotong seperti tabel lama (dulu dibatasi 140/240 karakter).
        $response->assertSee(trim($soal->body), false);
        $response->assertSee(trim($jawaban), false);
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
                'rubric_0' => 'Rubrik 0',
                'rubric_1' => 'Rubrik 1',
                'rubric_2' => 'Rubrik 2',
                'rubric_3' => 'Rubrik 3',
                'rubric_4' => 'Rubrik 4',
            ]);
        }

        return $exam;
    }

    /**
     * @param  array<int, int|null>  $skor  skor tiap soal; null berarti belum dinilai
     */
    private function buatSiswa(Exam $exam, string $nama, array $skor, ?string $jawaban = null): User
    {
        $student = User::factory()->create([
            'name' => $nama,
            'email' => strtolower($nama) . '@example.com',
        ]);
        $student->forceFill(['role' => 'student'])->save();

        $submission = Submission::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'submitted_at' => now(),
        ]);

        foreach ($exam->questions()->orderBy('position')->get() as $index => $question) {
            $score = $skor[$index] ?? null;

            Answer::create([
                'submission_id' => $submission->id,
                'question_id' => $question->id,
                'answer_text' => $jawaban ?? ('Jawaban ' . $nama . ' ' . $question->position),
                'status' => $score === null ? 'pending' : 'graded',
                'ai_score' => $score,
                'ai_reason' => $score === null ? null : 'Alasan ' . $question->position,
                'graded_at' => $score === null ? null : now(),
            ]);
        }

        return $student;
    }
}
