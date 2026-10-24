<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSiapDinilaiSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'guru@example.com')->first();

        if (!$teacher) {
            $this->command?->warn('Akun guru@example.com tidak ditemukan. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        $students = User::where('role', 'student')->orderBy('id')->get();

        if ($students->isEmpty()) {
            $this->command?->warn('Tidak ada akun siswa. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        // Hapus demo lama biar bisa dijalankan ulang tanpa duplikasi
        $oldExam = Exam::where('teacher_id', $teacher->id)
            ->where('title', 'like', '%DEMO - Ekosistem%')
            ->first();

        if ($oldExam) {
            $oldExam->answers()->delete();
            $oldExam->submissions()->delete();
            $oldExam->questions()->delete();
            $oldExam->delete();
        }

        // Buat ujian demo
        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'DEMO - Ekosistem & Jaring-Jaring Makanan (Siap Dinilai AI)',
            'description' => 'Ujian demonstrasi untuk mencoba fitur penilaian otomatis berbasis rubrik dan jawaban acuan.',
            'is_published' => true,
            'grading_batch_id' => null,
        ]);

        // Soal 1
        $q1 = Question::create([
            'exam_id' => $exam->id,
            'position' => 1,
            'body' => 'Jelaskan pengertian produsen, konsumen, dan dekomposer beserta masing-masing 1 contoh!',
            'reference_answer' => 'Produsen adalah organisme yang dapat membuat makanannya sendiri (tumbuhan hijau). Konsumen adalah organisme yang memakan organisme lain (herbivora/karnivora/omnivora). Dekomposer adalah organisme pengurai sisa makhluk hidup (bakteri dan jamur).',
            'rubric_0' => 'Tidak menjawab atau jawaban sama sekali salah.',
            'rubric_1' => 'Hanya menyebut satu komponen tanpa penjelasan dan contoh yang tepat.',
            'rubric_2' => 'Menyebut ketiganya tetapi penjelasan atau contoh masih kurang tepat.',
            'rubric_3' => 'Menyebut ketiganya dengan penjelasan dan contoh yang cukup tepat, ada sedikit kekurangan.',
            'rubric_4' => 'Menyebut ketiganya dengan penjelasan jelas, tepat, dan disertai contoh yang sesuai.',
        ]);

        // Soal 2
        $q2 = Question::create([
            'exam_id' => $exam->id,
            'position' => 2,
            'body' => 'Buatlah jaring-jaring makanan sederhana pada ekosistem sawah minimal terdiri dari 4 rantai makanan yang saling berkaitan!',
            'reference_answer' => 'Contoh: Padi (produsen) → Belalang (konsumen I) → Katak (konsumen II) → Ular (konsumen III) → Pengurai. Serta bisa berkaitan dengan tikus, burung elang, dll.',
            'rubric_0' => 'Tidak menjawab atau tidak relevan.',
            'rubric_1' => 'Hanya menyebut rantai makanan lurus tanpa saling berkaitan.',
            'rubric_2' => 'Sudah ada sedikit keterkaitan antar rantai, namun belum membentuk jaring-jaring makanan.',
            'rubric_3' => 'Membentuk jaring-jaring makanan dengan minimal 3–4 organisme yang saling berkaitan dengan cukup tepat.',
            'rubric_4' => 'Membentuk jaring-jaring makanan yang logis, saling berkaitan, lengkap, dan sesuai ekosistem sawah.',
        ]);

        // Soal 3
        $q3 = Question::create([
            'exam_id' => $exam->id,
            'position' => 3,
            'body' => 'Jika populasi katak menurun drastis akibat penggunaan pestisida, apa dampak yang akan terjadi pada ekosistem sawah? Jelaskan minimal 2 dampak!',
            'reference_answer' => 'Populasi belalang akan meningkat karena tidak ada pemangsa. Hal ini bisa merusak tanaman padi. Selain itu, populasi ular bisa menurun karena berkurangnya sumber makanan, sehingga keseimbangan ekosistem terganggu.',
            'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
            'rubric_1' => 'Hanya menyebut 1 dampak tanpa penjelasan.',
            'rubric_2' => 'Menyebut 2 dampak namun penjelasannya kurang logis atau tidak berkaitan.',
            'rubric_3' => 'Menyebut minimal 2 dampak yang logis dengan penjelasan cukup tepat.',
            'rubric_4' => 'Menyebut minimal 2 dampak secara logis, menjelaskan sebab-akibat, dan mengaitkannya dengan keseimbangan ekosistem.',
        ]);

        $questions = collect([$q1, $q2, $q3]);

        // Jawaban dummy per siswa
        $answersSet = [
            [
                'Padi berperan sebagai produsen karena dapat membuat makanan sendiri melalui fotosintesis. Belalang termasuk konsumen herbivora karena memakan padi. Ular termasuk konsumen karena memakan katak. Bakteri dan jamur berperan sebagai dekomposer karena menguraikan sisa organisme mati.',
                'Padi dimakan belalang, lalu belalang dimakan katak. Selain itu, padi juga bisa dimakan tikus, tikus dimakan ular, dan ular bisa dimakan burung elang. Katak juga bisa dimakan ular, sehingga terbentuk jaring-jaring makanan yang saling berkaitan.',
                'Jika katak menurun, belalang akan berkembang pesat karena tidak ada pemangsa sehingga dapat merusak tanaman padi. Selain itu, ular yang biasanya memakan katak akan kekurangan makanan sehingga populasinya juga bisa menurun.',
            ],
            [
                'Produsen adalah tumbuhan hijau yang membuat makanannya sendiri, contoh padi. Konsumen adalah makhluk hidup yang makan makhluk lain, contoh belalang. Dekomposer adalah pengurai, contohnya bakteri dan jamur yang menguraikan bangkai atau sisa tumbuhan.',
                'Dalam ekosistem sawah, padi sebagai produsen dimakan belalang (konsumen I). Belalang dimakan katak (konsumen II), katak dimakan ular (konsumen III). Tikus juga memakan padi dan dimakan ular atau burung elang. Semua berkaitan membentuk jaring-jaring makanan.',
                'Dampaknya, jumlah belalang akan naik drastis karena predatornya berkurang. Akibatnya, serangan hama belalang bisa meningkat dan merugikan petani karena tanaman padi rusak. Selain itu, ular kehilangan sumber makanannya.',
            ],
            [
                'Produsen ialah organisme autotrof seperti tumbuhan hijau (padi). Konsumen adalah heterotrof yang bergantung pada organisme lain, misalnya belalang sebagai konsumen primer. Dekomposer ialah organisme yang mengurai bahan organik mati, contohnya jamur dan bakteri.',
                'Padi → Belalang → Katak → Ular. Padi → Tikus → Ular → Burung Elang. Padi → Wereng → Katak → Ular. Rantai-rantai ini saling berkaitan karena ada organisme yang bisa dimakan oleh lebih dari satu pemangsa.',
                'Populasi belalang akan meningkat karena tidak ada katak yang memangsa. Hal ini berdampak pada bertambahnya kerusakan tanaman padi. Di sisi lain, ular akan kesulitan mencari makanan sehingga populasinya bisa menurun dan keseimbangan ekosistem menjadi terganggu.',
            ],
            [
                'Produsen adalah makhluk hidup yang bisa menghasilkan makanan sendiri, contohnya rumput atau padi. Konsumen adalah yang memakan produsen atau konsumen lain, contohnya belalang dan katak. Dekomposer menguraikan sisa makhluk hidup, contohnya bakteri dan jamur tanah.',
                'Contoh jaring-jaring makanan sawah: padi dimakan belalang dan tikus. Belalang dimakan katak, tikus dimakan ular. Katak dan ular dimakan burung elang. Sisa organisme diuraikan oleh bakteri dan jamur.',
                'Karena katak berkurang, belalang jadi lebih banyak dan bisa merusak daun padi. Selain itu, rantai makanan jadi tidak seimbang karena ular juga kehilangan mangsanya sehingga peran predator lain bisa berubah atau populasinya menurun.',
            ],
            [
                'Produsen adalah organisme yang mampu mensintesis makanannya sendiri melalui fotosintesis, contoh tumbuhan padi. Konsumen adalah organisme yang memperoleh makanan dengan memakan organisme lain, contoh belalang, katak, ular. Dekomposer adalah organisme pengurai yang mengembalikan zat hara, contoh bakteri dan jamur.',
                'Padi (produsen) menjadi sumber makanan bagi belalang dan tikus (konsumen I). Belalang dimakan katak, tikus dimakan ular. Katak dan ular bisa dimakan burung elang (konsumen puncak). Semua ini saling terhubung membentuk jaring-jaring makanan.',
                'Jika katak berkurang drastis, populasi belalang akan melonjak sehingga intensitas serangan hama pada padi meningkat. Dampak lain, ular akan kekurangan sumber makanan yang bisa menyebabkan penurunan populasinya dan mengganggu keseimbangan rantai makanan di sawah.',
            ],
        ];

        $count = 0;

        foreach ($students->take(5) as $i => $student) {
            // Cek biar aman kalo dijalanin ulang
            $exists = Submission::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $submission = Submission::create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'submitted_at' => now()->subMinutes(rand(15, 120)),
            ]);

            $set = $answersSet[$i] ?? $answersSet[0];

            foreach ($questions as $idx => $question) {
                Answer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                    'answer_text' => $set[$idx],
                    'status' => 'pending',
                    'ai_score' => null,
                    'ai_reason' => null,
                    'ai_raw' => null,
                    'error' => null,
                    'graded_at' => null,
                ]);
                $count++;
            }
        }

        $this->command?->info("Berhasil membuat ujian DEMO dengan {$questions->count()} soal dan {$count} jawaban berstatus PENDING.");
        $this->command?->info("Login sebagai guru: guru@example.com / password -> Buka 'DEMO - Ekosistem & Jaring-Jaring Makanan (Siap Dinilai AI)' -> Hasil & Penilaian -> Mulai Penilaian AI");
    }
}
