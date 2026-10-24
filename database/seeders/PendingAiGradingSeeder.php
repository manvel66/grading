<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;

class PendingAiGradingSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'guru@example.com')->first();
        if (!$teacher) {
            $this->command?->warn('Akun guru@example.com tidak ditemukan. Jalankan UserSeeder dulu.');
            return;
        }

        $students = User::where('role', 'student')->orderBy('id')->get();
        if ($students->isEmpty()) {
            $this->command?->warn('Tidak ada akun siswa. Jalankan UserSeeder dulu.');
            return;
        }

        // Ambil ujian yang dipublikasikan milik guru
        $exams = Exam::with('questions')
            ->where('teacher_id', $teacher->id)
            ->where('is_published', true)
            ->get();

        if ($exams->isEmpty()) {
            $this->command?->warn('Tidak ada ujian yang dipublikasikan. Pastikan GradingSeeder sudah dijalankan.');
            return;
        }

        $pencernaanAnswers = [
            'Makanan dikunyah di mulut lalu ditelan melalui kerongkongan menuju lambung. Di lambung terjadi pencernaan, kemudian masuk ke usus halus untuk penyerapan, lalu ke usus besar, rektum, dan keluar melalui anus.',
            'Mulut → kerongkongan → lambung → usus halus → usus besar → rektum → anus. Proses pencernaan terjadi di setiap organ sesuai fungsinya.',
            'Makanan masuk mulut, dicerna secara mekanik dan kimiawi, lalu melalui kerongkongan ke lambung. Setelah itu menuju usus halus untuk diserap sari makanan, usus besar menyerap air, sisa menuju rektum dan dikeluarkan lewat anus.',
        ];

        $iklimAnswers = [
            'CO2 berasal dari pembakaran bahan bakar fosil, metana dari peternakan dan sampah organik di TPA, serta N2O dari penggunaan pupuk kimia.',
            'Karbon dioksida, metana, dan dinitrogen oksida adalah gas rumah kaca utama. CO2 dari kendaraan/industri, metana dari ternak, N2O dari pupuk pertanian.',
            'Tiga gas rumah kaca yaitu CO2 (pembakaran), CH4 (fermentasi dan TPA), N2O (pertanian). Ketiganya memerangkap panas di atmosfer.',
        ];

        $created = 0;

        foreach ($exams as $exam) {
            // Tambahin 2-3 siswa baru buat ujian ini biar ada yang pending
            $targetStudents = $students->shuffle()->take(rand(2, 3));

            foreach ($targetStudents as $student) {
                // Skip kalo udah pernah submit ujian ini
                if (Submission::where('exam_id', $exam->id)->where('student_id', $student->id)->exists()) {
                    continue;
                }

                $submission = Submission::create([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'submitted_at' => now()->subMinutes(rand(10, 90)),
                ]);

                $title = $exam->title;

                foreach ($exam->questions as $index => $question) {
                    $answerText = null;

                    if (str_contains($title, 'Pencernaan')) {
                        $answerText = $pencernaanAnswers[array_rand($pencernaanAnswers)];
                        if ($index === 1) {
                            $answerText = 'Enzim amilase dihasilkan oleh kelenjar ludah dan pankreas, berfungsi mengubah amilum menjadi maltosa.';
                        } elseif ($index === 2) {
                            $answerText = 'Vili memperluas permukaan usus halus sehingga luas bidang penyerapan sari makanan bertambah dan penyerapan menjadi lebih efektif.';
                        }
                    } elseif (str_contains($title, 'Iklim')) {
                        $answerText = $iklimAnswers[array_rand($iklimAnswers)];
                        if ($index === 1) {
                            $answerText = 'Naiknya permukaan air laut menyebabkan banjir rob, abrasi pantai, rusaknya tambak, serta kehilangan rumah warga pesisir yang berdampak pada perpindahan penduduk.';
                        }
                    } else {
                        $answerText = 'Saya mencoba menjawab berdasarkan pemahaman saya sesuai dengan materi yang dipelajari.';
                    }

                    Answer::create([
                        'submission_id' => $submission->id,
                        'question_id' => $question->id,
                        'answer_text' => $answerText,
                        'status' => 'pending',
                        'ai_score' => null,
                        'ai_reason' => null,
                        'ai_raw' => null,
                        'error' => null,
                        'graded_at' => null,
                    ]);

                    $created++;
                }
            }
        }

        $this->command?->info("Berhasil menambahkan {$created} jawaban dengan status pending (belum dinilai AI).");
    }
}
