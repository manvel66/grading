<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder data UAS Basis Data (ujian KETIGA) dengan 30 siswa.
 *
 * Membuat 1 ujian "UAS Basis Data" berisi 5 soal, 30 siswa baru, lalu
 * 30 submission dengan 150 jawaban (30 x 5) yang semuanya berstatus PENDING.
 *
 * Jawaban dibuat bervariasi kualitasnya (bagus / sedang / kurang / kosong)
 * agar hasil penilaian AI punya sebaran skor yang bisa diperiksa. Satu
 * jawaban dikosongkan untuk menguji jalur "jawaban kosong -> skor 0".
 *
 * Jalankan dengan:
 *   php artisan db:seed --class=UasBasisDataSeeder
 *
 * Seeder ini idempotent: aman dijalankan berulang kali.
 */
class UasBasisDataSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'guru@example.com')->first();

        if (! $teacher) {
            $this->command?->warn('Akun guru@example.com tidak ditemukan. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        // 1. Ujian.
        $exam = Exam::updateOrCreate(
            ['teacher_id' => $teacher->id, 'title' => 'UAS Basis Data'],
            [
                'description' => 'Ujian Akhir Semester mata pelajaran Basis Data: model relasional, primary/foreign key, perintah SQL, normalisasi, dan JOIN.',
                'is_published' => true,
                'grading_batch_id' => null,
            ]
        );

        // 2. Lima soal beserta kunci dan rubrik.
        $soal = [
            [
                'position' => 1,
                'body' => 'Jelaskan apa itu basis data relasional.',
                'reference_answer' => 'Basis data relasional menyimpan data dalam bentuk tabel (relasi) yang terdiri dari baris (record) dan kolom (field/atribut). Antar tabel dihubungkan dengan kunci berupa primary key dan foreign key. Hubungan ini memungkinkan pengambilan data secara terpadu memakai SQL dan menekan duplikasi data.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut istilah basis data relasional tanpa menjelaskannya.',
                'rubric_2' => 'Menyebut data disimpan dalam tabel tetapi belum menyebut relasi/kunci.',
                'rubric_3' => 'Menjelaskan tabel berisi baris dan kolom serta adanya hubungan antar tabel.',
                'rubric_4' => 'Menjelaskan tabel (baris/kolom), relasi via primary/foreign key, penggunaan SQL, dan pengurangan duplikasi secara lengkap.',
            ],
            [
                'position' => 2,
                'body' => 'Apa fungsi primary key dan foreign key?',
                'reference_answer' => 'Primary key adalah kolom yang secara unik mengidentifikasi setiap baris pada sebuah tabel dan tidak boleh kosong maupun duplikat. Foreign key adalah kolom yang merujuk ke primary key tabel lain untuk membangun hubungan antar tabel sekaligus menjaga integritas referensial.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut salah satu kunci saja tanpa menjelaskan fungsinya.',
                'rubric_2' => 'Menyebut primary key bersifat unik tetapi fungsi foreign key belum jelas.',
                'rubric_3' => 'Menjelaskan primary key unik dan foreign key sebagai penghubung antar tabel.',
                'rubric_4' => 'Menjelaskan primary key unik/tidak null dan foreign key sebagai perujuk antar tabel serta menjaga integritas referensial.',
            ],
            [
                'position' => 3,
                'body' => 'Sebutkan perintah SQL dasar (SELECT, INSERT, UPDATE, DELETE) beserta fungsinya.',
                'reference_answer' => 'SELECT mengambil/menampilkan data, INSERT menambah data baru, UPDATE mengubah data yang sudah ada, dan DELETE menghapus data. Keempat perintah ini termasuk DML (Data Manipulation Language).',
                'rubric_0' => 'Tidak menjawab atau menyebut perintah yang salah.',
                'rubric_1' => 'Menyebut satu perintah saja beserta fungsinya.',
                'rubric_2' => 'Menyebut dua sampai tiga perintah dengan fungsi yang kurang tepat.',
                'rubric_3' => 'Menyebut keempat perintah dengan fungsi yang benar.',
                'rubric_4' => 'Menyebut keempat perintah, fungsinya, dan mengelompokkannya sebagai DML secara lengkap.',
            ],
            [
                'position' => 4,
                'body' => 'Apa yang dimaksud normalisasi basis data dan mengapa dilakukan?',
                'reference_answer' => 'Normalisasi adalah proses mengorganisasi kolom dan tabel untuk mengurangi redundansi (duplikasi data) dan mencegah anomali insert/update/delete sehingga data konsisten. Dilakukan bertahap mengikuti bentuk normal (1NF, 2NF, 3NF) dengan memecah tabel dan menetapkan kunci.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut normalisasi tanpa menjelaskan tujuannya.',
                'rubric_2' => 'Menyebut mengurangi duplikasi tetapi tahapan bentuk normal belum jelas.',
                'rubric_3' => 'Menjelaskan tujuan mengurangi redundansi dan anomali data.',
                'rubric_4' => 'Menjelaskan tujuan (redundansi, anomali, konsistensi) dan tahapan bentuk normal (1NF/2NF/3NF) secara lengkap.',
            ],
            [
                'position' => 5,
                'body' => 'Jelaskan fungsi JOIN pada SQL.',
                'reference_answer' => 'JOIN menggabungkan baris dari dua tabel atau lebih berdasarkan kolom yang berhubungan (biasanya foreign key ke primary key). Jenisnya antara lain INNER JOIN (hanya baris yang cocok), LEFT/RIGHT JOIN (semua baris di satu sisi), dan FULL JOIN. JOIN memungkinkan pengambilan data terkait dari beberapa tabel sekaligus.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut JOIN tanpa menjelaskan fungsinya.',
                'rubric_2' => 'Menyebut menggabungkan tabel tetapi tanpa syarat kolom penghubung.',
                'rubric_3' => 'Menjelaskan JOIN menggabungkan tabel berdasarkan kolom yang berhubungan.',
                'rubric_4' => 'Menjelaskan fungsi JOIN, kolom penghubung, dan menyebut jenis-jenisnya (INNER/LEFT/RIGHT) secara lengkap.',
            ],
        ];

        $questions = collect($soal)->map(
            fn (array $q) => Question::updateOrCreate(
                ['exam_id' => $exam->id, 'position' => $q['position']],
                $q
            )
        );

        // 3. Variasi jawaban siswa (4 varian per soal, kualitas menurun: 1 terbaik -> 4 paling kurang).
        $varianJawaban = [
            // Soal 1: basis data relasional.
            [
                'Basis data relasional adalah basis data yang menyimpan data dalam bentuk tabel-tabel yang terdiri dari baris (record) dan kolom (field). Setiap tabel memiliki primary key sebagai identitas unik, dan antar tabel dihubungkan dengan foreign key. Hubungan inilah yang disebut relasi, sehingga data bisa diambil secara terpadu memakai SQL dan duplikasi data bisa ditekan.',
                'Basis data relasional menyimpan data dalam tabel yang berisi baris dan kolom. Tabel-tabel tersebut bisa saling berhubungan, misalnya tabel siswa berhubungan dengan tabel nilai melalui kolom id. Untuk mengambil datanya digunakan perintah SQL.',
                'Basis data relasional adalah basis data yang datanya disimpan dalam bentuk tabel. Setiap tabel punya baris dan kolom untuk menyimpan data.',
                'Basis data relasional adalah jenis basis data yang menggunakan tabel dan SQL.',
            ],
            // Soal 2: primary key & foreign key.
            [
                'Primary key adalah satu kolom (atau gabungan kolom) yang secara unik mengidentifikasi setiap baris pada tabel, nilainya tidak boleh sama dan tidak boleh kosong. Foreign key adalah kolom pada suatu tabel yang merujuk ke primary key tabel lain, berfungsi membangun hubungan antar tabel dan menjaga integritas referensial agar data tetap konsisten.',
                'Primary key berfungsi sebagai identitas unik setiap baris pada tabel. Foreign key adalah kolom yang menjadi penghubung ke tabel lain, biasanya menunjuk ke primary key tabel tersebut.',
                'Primary key adalah kunci utama yang membedakan setiap data pada tabel. Foreign key adalah kunci dari tabel lain yang dipakai untuk menghubungkan tabel.',
                'Primary key adalah kunci pada tabel dan foreign key adalah kunci tamu dari tabel lain.',
            ],
            // Soal 3: perintah SQL dasar.
            [
                'Perintah SQL dasar: SELECT untuk mengambil/menampilkan data, INSERT untuk menambah data baru, UPDATE untuk mengubah data yang sudah ada, dan DELETE untuk menghapus data. Keempat perintah ini termasuk kelompok DML (Data Manipulation Language).',
                'SELECT digunakan untuk menampilkan data, INSERT untuk menambah data, UPDATE untuk mengubah data, dan DELETE untuk menghapus data dari tabel.',
                'SELECT untuk menampilkan data, INSERT untuk memasukkan data, dan DELETE untuk menghapus data.',
                'Perintah SQL ada SELECT untuk mengambil data dan INSERT untuk menambah data.',
            ],
            // Soal 4: normalisasi.
            [
                'Normalisasi adalah proses mengorganisasi kolom dan tabel untuk mengurangi redundansi (duplikasi data) dan mencegah anomali insert, update, serta delete, sehingga data menjadi konsisten. Normalisasi dilakukan secara bertahap mengikuti bentuk normal seperti 1NF, 2NF, dan 3NF dengan memecah tabel dan menetapkan kunci.',
                'Normalisasi adalah cara menyusun tabel agar tidak terjadi duplikasi data. Tujuannya supaya data lebih rapi dan konsisten, dilakukan dengan memecah tabel menjadi beberapa tabel.',
                'Normalisasi adalah proses merapikan data pada basis data supaya tidak ada data yang sama berulang.',
                'Normalisasi adalah proses mengubah data agar lebih teratur di dalam tabel.',
            ],
            // Soal 5: JOIN.
            [
                'JOIN berfungsi menggabungkan baris dari dua tabel atau lebih berdasarkan kolom yang berhubungan, biasanya foreign key ke primary key. Jenisnya antara lain INNER JOIN (hanya baris yang cocok), LEFT JOIN dan RIGHT JOIN (semua baris di salah satu sisi), serta FULL JOIN. Dengan JOIN kita bisa mengambil data terkait dari beberapa tabel sekaligus.',
                'JOIN dipakai untuk menggabungkan dua tabel berdasarkan kolom yang sama, misalnya kolom id. Hasilnya data dari kedua tabel bisa ditampilkan bersama.',
                'JOIN adalah perintah untuk menggabungkan beberapa tabel dalam satu query.',
                'JOIN digunakan untuk mengambil data dari lebih dari satu tabel.',
            ],
        ];

        // 4. Tiga puluh siswa baru (email berbeda dari seeder UTS/UAS sebelumnya).
        $namaSiswa = [
            'Ahmad Fauzan',
            'Bela Anggraini',
            'Chandra Wijaya',
            'Dewi Lestari',
            'Egi Saputra',
            'Fitri Handayani',
            'Gilang Ramadhan',
            'Hana Salsabila',
            'Irfan Maulana',
            'Jihan Aulia',
            'Kevin Pratama',
            'Laila Nurjanah',
            'Miko Saputra',
            'Nadia Rahma',
            'Oscar Firmansyah',
            'Putra Wibowo',
            'Qonita Zahra',
            'Rendi Kurnia',
            'Sinta Bella',
            'Taufik Hidayat',
            'Ulfa Ramadhani',
            'Vino Bastian',
            'Wulan Sari',
            'Yusuf Maulana',
            'Zaki Abdullah',
            'Anisa Fitriani',
            'Bayu Nugroho',
            'Citra Kirana',
            'Doni Setiawan',
            'Elvira Rosa',
        ];

        $jumlahJawaban = 0;
        $jumlahKosong = 0;

        foreach ($namaSiswa as $index => $nama) {
            $email = Str::slug($nama, '.') . '@example.com';

            // role tidak termasuk $fillable, jadi pakai forceFill().
            $student = User::firstOrNew(['email' => $email]);
            $student->forceFill([
                'name' => $nama,
                'role' => 'student',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ])->save();

            $submission = Submission::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $student->id],
                ['submitted_at' => now()->subDays(3)->subMinutes($index * 5)]
            );

            foreach ($questions as $qIndex => $question) {
                $varian = $varianJawaban[$qIndex];
                $jawaban = $varian[$index % count($varian)];

                // Siswa terakhir sengaja mengosongkan soal 1 untuk menguji
                // jalur "jawaban kosong -> skor 0 tanpa memanggil API".
                if ($index === count($namaSiswa) - 1 && $qIndex === 0) {
                    $jawaban = '';
                    $jumlahKosong++;
                }

                Answer::updateOrCreate(
                    ['submission_id' => $submission->id, 'question_id' => $question->id],
                    [
                        'answer_text' => $jawaban,
                        'status' => 'pending',
                        'ai_score' => null,
                        'ai_reason' => null,
                        'ai_raw' => null,
                        'error' => null,
                        'graded_at' => null,
                    ]
                );

                $jumlahJawaban++;
            }
        }

        $this->command?->info("Berhasil membuat ujian '{$exam->title}' dengan {$questions->count()} soal.");
        $this->command?->info('Total ' . count($namaSiswa) . " siswa dan {$jumlahJawaban} jawaban berstatus PENDING (belum dinilai).");
        $this->command?->info("Termasuk {$jumlahKosong} jawaban kosong untuk menguji skor otomatis 0.");
        $this->command?->info('Login guru: guru@example.com / password -> buka ujian -> Hasil & Penilaian -> Mulai Penilaian AI.');
    }
}
