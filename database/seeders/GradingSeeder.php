<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;

class GradingSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'guru@example.com')->firstOrFail();
        $students = User::where('role', 'student')->orderBy('id')->get();

        if ($students->isEmpty()) {
            return;
        }

        $exams = [
            [
                'title' => 'Ulangan Harian: Sistem Pencernaan Manusia',
                'description' => 'Materi IPA kelas VIII tentang organ dan proses pencernaan makanan.',
                'is_published' => true,
                'graded_students' => 3,
                'pending_students' => 2,
                'failed_students' => 1,
                'questions' => [
                    [
                        'position' => 1,
                        'body' => 'Jelaskan urutan jalur makanan mulai dari mulut sampai anus!',
                        'reference_answer' => 'Mulut → kerongkongan → lambung → usus halus → usus besar → rektum → anus.',
                        'rubric_0' => 'Tidak menjawab atau urutan sepenuhnya salah.',
                        'rubric_1' => 'Menyebut sebagian kecil organ dengan urutan yang kacau.',
                        'rubric_2' => 'Menyebut sebagian besar organ tetapi ada urutan yang tertukar.',
                        'rubric_3' => 'Urutan benar dengan penjelasan singkat, hanya kurang lengkap.',
                        'rubric_4' => 'Urutan lengkap dan benar disertai penjelasan fungsi tiap organ.',
                    ],
                    [
                        'position' => 2,
                        'body' => 'Apa fungsi enzim amilase dan di mana enzim tersebut dihasilkan?',
                        'reference_answer' => 'Amilase mengubah amilum menjadi maltosa; dihasilkan oleh kelenjar ludah dan pankreas.',
                        'rubric_0' => 'Tidak menjawab sama sekali.',
                        'rubric_1' => 'Menyebut nama enzim tetapi fungsinya salah.',
                        'rubric_2' => 'Menyebut fungsi dengan benar tetapi tidak tahu tempat produksinya.',
                        'rubric_3' => 'Fungsi dan tempat produksi benar, penjelasan kurang rinci.',
                        'rubric_4' => 'Fungsi, substrat, hasil, dan tempat produksi dijelaskan lengkap dan tepat.',
                    ],
                    [
                        'position' => 3,
                        'body' => 'Mengapa usus halus memiliki vili? Hubungkan jawabanmu dengan proses penyerapan nutrisi.',
                        'reference_answer' => 'Vili memperluas permukaan usus halus sehingga penyerapan nutrisi lebih efektif.',
                        'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                        'rubric_1' => 'Menyebut vili tanpa menjelaskan kaitannya dengan penyerapan.',
                        'rubric_2' => 'Menyebut memperluas permukaan tetapi tidak menghubungkan dengan nutrisi.',
                        'rubric_3' => 'Menjelaskan perluasan permukaan dan kaitannya dengan penyerapan secara singkat.',
                        'rubric_4' => 'Menjelaskan struktur vili, perluasan permukaan, dan mekanisme penyerapan secara lengkap.',
                    ],
                ],
            ],
            [
                'title' => 'UTS: Perubahan Iklim dan Lingkungan',
                'description' => 'Ujian tengah semester tentang pemanasan global, gas rumah kaca, dan dampaknya.',
                'is_published' => true,
                'graded_students' => 2,
                'pending_students' => 3,
                'failed_students' => 0,
                'questions' => [
                    [
                        'position' => 1,
                        'body' => 'Sebutkan tiga gas rumah kaca dan jelaskan sumber utamanya!',
                        'reference_answer' => 'CO2 (pembakaran bahan bakar fosil), metana (peternakan dan TPA), N2O (pupuk nitrogen).',
                        'rubric_0' => 'Tidak menyebutkan gas rumah kaca apa pun.',
                        'rubric_1' => 'Menyebut satu gas tanpa sumber yang benar.',
                        'rubric_2' => 'Menyebut dua gas dengan sumber yang sebagian benar.',
                        'rubric_3' => 'Menyebut tiga gas dengan sumber yang benar namun kurang rinci.',
                        'rubric_4' => 'Menyebut minimal tiga gas, sumber utama, dan dampaknya secara tepat.',
                    ],
                    [
                        'position' => 2,
                        'body' => 'Jelaskan dampak kenaikan permukaan air laut bagi masyarakat pesisir Indonesia.',
                        'reference_answer' => 'Abrasi, banjir rob, hilangnya lahan permukiman dan tambak, migrasi warga.',
                        'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                        'rubric_1' => 'Menyebut dampak secara umum tanpa contoh.',
                        'rubric_2' => 'Menyebut satu atau dua dampak dengan contoh singkat.',
                        'rubric_3' => 'Menyebut beberapa dampak sosial dan lingkungan secara jelas.',
                        'rubric_4' => 'Menganalisis dampak lingkungan, sosial, dan ekonomi disertai contoh nyata.',
                    ],
                ],
            ],
            [
                'title' => 'Kuis: Hukum Newton (Draft)',
                'description' => 'Kuis pendek untuk pertemuan berikutnya. Belum dipublikasikan.',
                'is_published' => false,
                'graded_students' => 0,
                'pending_students' => 0,
                'failed_students' => 0,
                'questions' => [
                    [
                        'position' => 1,
                        'body' => 'Tuliskan bunyi Hukum I Newton dan berikan satu contohnya dalam kehidupan sehari-hari.',
                        'reference_answer' => 'Benda tetap diam atau bergerak lurus beraturan jika resultan gaya nol; contoh: penumpang terdorong ke depan saat bus mengerem.',
                        'rubric_0' => 'Tidak menjawab.',
                        'rubric_1' => 'Bunyi hukum salah dan contoh tidak ada.',
                        'rubric_2' => 'Bunyi hukum kurang tepat, contoh benar.',
                        'rubric_3' => 'Bunyi hukum dan contoh benar, penjelasan singkat.',
                        'rubric_4' => 'Bunyi hukum tepat dan contoh dianalisis dengan konsep kelembaman.',
                    ],
                    [
                        'position' => 2,
                        'body' => 'Sebuah benda bermassa 4 kg didorong dengan gaya 12 N. Hitung percepatannya!',
                        'reference_answer' => 'a = F/m = 12/4 = 3 m/s².',
                        'rubric_0' => 'Tidak menjawab.',
                        'rubric_1' => 'Menulis rumus tetapi perhitungan salah total.',
                        'rubric_2' => 'Rumus benar, hasil akhir salah.',
                        'rubric_3' => 'Perhitungan dan satuan benar, langkah kurang lengkap.',
                        'rubric_4' => 'Menulis rumus, substitusi, hasil, dan satuan secara lengkap dan benar.',
                    ],
                ],
            ],
        ];

        $sampleAnswers = [
            'Sistem pencernaan' => [
                'Makanan masuk ke mulut, dikunyah, lalu ditelan melewati kerongkongan menuju lambung. Di lambung makanan dicerna, kemudian masuk ke usus halus, usus besar, rektum, dan keluar melalui anus.',
                'Enzim amilase dihasilkan oleh kelenjar ludah dan pankreas. Fungsinya mengubah amilum menjadi maltosa agar mudah diserap tubuh.',
                'Vili berfungsi memperluas permukaan usus halus sehingga penyerapan sari makanan lebih cepat dan efektif.',
            ],
            'Iklim' => [
                'Karbon dioksida berasal dari pembakaran bahan bakar fosil, metana dari peternakan dan tempat pembuangan akhir, serta dinitrogen oksida dari pupuk nitrogen.',
                'Air laut naik menyebabkan banjir rob, abrasi pantai, hilangnya tambak dan permukiman warga pesisir, sehingga sebagian warga harus pindah.',
            ],
        ];

        $scoreReasons = [
            0 => 'Jawaban tidak relevan dengan pertanyaan.',
            1 => 'Jawaban hanya menyebutkan sebagian kecil konsep yang diminta.',
            2 => 'Konsep utama sudah disebut, tetapi penjelasan masih kurang lengkap.',
            3 => 'Jawaban benar dan cukup lengkap, hanya kurang rinci pada bagian tertentu.',
            4 => 'Jawaban lengkap, tepat, dan disertai penjelasan yang mendalam.',
        ];

        foreach ($exams as $examData) {
            $exam = Exam::updateOrCreate(
                ['teacher_id' => $teacher->id, 'title' => $examData['title']],
                [
                    'description' => $examData['description'],
                    'is_published' => $examData['is_published'],
                ]
            );

            $questions = collect($examData['questions'])->map(function (array $q) use ($exam) {
                return Question::updateOrCreate(
                    ['exam_id' => $exam->id, 'position' => $q['position']],
                    $q
                );
            });

            $graded = $students->take($examData['graded_students']);
            $pending = $students->slice($examData['graded_students'], $examData['pending_students']);
            $failed = $students->slice(
                $examData['graded_students'] + $examData['pending_students'],
                $examData['failed_students']
            );

            $key = str_contains($examData['title'], 'Iklim') ? 'Iklim' : 'Sistem pencernaan';

            foreach ($graded as $student) {
                $submission = Submission::updateOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $student->id],
                    ['submitted_at' => now()->subDays(3)->subMinutes($student->id * 7)]
                );

                foreach ($questions as $index => $question) {
                    $answerText = $sampleAnswers[$key][$index] ?? $sampleAnswers[$key][0];
                    $score = 2 + (($student->id + $index) % 3); // variasi skor 2..4

                    Answer::updateOrCreate(
                        ['submission_id' => $submission->id, 'question_id' => $question->id],
                        [
                            'answer_text' => $answerText,
                            'status' => 'graded',
                            'ai_score' => $score,
                            'ai_reason' => $scoreReasons[$score],
                            'ai_raw' => ['score' => $score, 'reason' => $scoreReasons[$score]],
                            'error' => null,
                            'graded_at' => now()->subDays(2)->addMinutes($index * 5),
                        ]
                    );
                }
            }

            foreach ($pending as $student) {
                $submission = Submission::updateOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $student->id],
                    ['submitted_at' => now()->subDay()->subMinutes($student->id * 11)]
                );

                foreach ($questions as $index => $question) {
                    Answer::updateOrCreate(
                        ['submission_id' => $submission->id, 'question_id' => $question->id],
                        [
                            'answer_text' => $index === 0
                                ? 'Menurut saya prosesnya dimulai dari mulut lalu masuk ke lambung dan usus.'
                                : null,
                            'status' => 'pending',
                            'ai_score' => null,
                            'ai_reason' => null,
                            'ai_raw' => null,
                            'error' => null,
                            'graded_at' => null,
                        ]
                    );
                }
            }

            foreach ($failed as $student) {
                $submission = Submission::updateOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $student->id],
                    ['submitted_at' => now()->subHours(20)]
                );

                foreach ($questions as $index => $question) {
                    $isFailed = $index === 0;

                    Answer::updateOrCreate(
                        ['submission_id' => $submission->id, 'question_id' => $question->id],
                        [
                            'answer_text' => $isFailed
                                ? 'Jawaban siswa ini gagal dinilai karena layanan AI tidak merespons.'
                                : 'Saya belum terlalu paham materi ini, tetapi saya sudah mencoba menjawab.',
                            'status' => $isFailed ? 'failed' : 'graded',
                            'ai_score' => $isFailed ? null : 2,
                            'ai_reason' => $isFailed ? null : $scoreReasons[2],
                            'ai_raw' => $isFailed ? null : ['score' => 2, 'reason' => $scoreReasons[2]],
                            'error' => $isFailed ? 'Koneksi ke layanan penilaian AI time-out.' : null,
                            'graded_at' => $isFailed ? null : now()->subHours(18),
                        ]
                    );
                }
            }
        }
    }
}
