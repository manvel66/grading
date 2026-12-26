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
 * Seeder data UAS Pemrograman Web (ujian KEDUA, untuk menguji penilaian AI).
 *
 * Membuat 1 ujian "UAS Pemrograman Web" berisi 4 soal, 12 siswa baru, lalu
 * 12 submission dengan 48 jawaban (12 x 4) yang semuanya berstatus PENDING.
 *
 * Jawaban sengaja dibuat bervariasi kualitasnya (bagus / sedang / kurang /
 * kosong) supaya hasil penilaian AI punya sebaran skor yang bisa diperiksa.
 * Satu jawaban dikosongkan untuk menguji jalur "jawaban kosong -> skor 0".
 *
 * Jalankan dengan:
 *   php artisan db:seed --class=UasPemrogramanWebSeeder
 *
 * Seeder ini idempotent: aman dijalankan berulang kali.
 */
class UasPemrogramanWebSeeder extends Seeder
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
            ['teacher_id' => $teacher->id, 'title' => 'UAS Pemrograman Web'],
            [
                'description' => 'Ujian Akhir Semester mata pelajaran Pemrograman Web: HTML, CSS, JavaScript, DOM, dan metode pengiriman form (GET/POST).',
                'is_published' => true,
                'grading_batch_id' => null,
            ]
        );

        // 2. Empat soal beserta kunci dan rubrik.
        $soal = [
            [
                'position' => 1,
                'body' => 'Apa fungsi HTML, CSS, dan JavaScript dalam pembuatan website?',
                'reference_answer' => 'HTML menyusun struktur dan konten halaman (judul, paragraf, gambar). CSS mengatur tampilan/desain (warna, ukuran huruf, tata letak). JavaScript menambah interaktivitas dan logika (merespons klik, validasi form, mengubah halaman tanpa reload). Ketiganya bekerja bersama: HTML sebagai struktur, CSS sebagai tampilan, JavaScript sebagai perilaku.',
                'rubric_0' => 'Tidak menjawab atau tidak menyebut fungsi ketiganya.',
                'rubric_1' => 'Menyebut satu atau dua teknologi saja tanpa fungsi yang jelas.',
                'rubric_2' => 'Menyebut ketiganya tetapi fungsi masing-masing belum tepat/lengkap.',
                'rubric_3' => 'Menjelaskan fungsi HTML, CSS, dan JavaScript dengan benar namun tanpa contoh perannya.',
                'rubric_4' => 'Menjelaskan fungsi HTML (struktur), CSS (tampilan), dan JavaScript (interaktivitas) secara lengkap beserta perannya masing-masing.',
            ],
            [
                'position' => 2,
                'body' => 'Jelaskan perbedaan tag <div> dan <span> pada HTML.',
                'reference_answer' => 'Tag <div> adalah elemen block-level yang menempati satu baris penuh, umumnya dipakai sebagai wadah untuk mengelompokkan bagian besar konten. Tag <span> adalah elemen inline yang membungkus sebagian teks dalam satu baris tanpa memulai baris baru, cocok untuk memberi gaya pada potongan teks. Keduanya netral secara semantik dan sering dipakai sebagai wadah untuk CSS atau JavaScript.',
                'rubric_0' => 'Tidak menjawab atau menyebut tag yang salah.',
                'rubric_1' => 'Menyebut salah satu tag saja tanpa membandingkan.',
                'rubric_2' => 'Menyebut perbedaan tampilan baris tetapi belum menjelaskan sifat block/inline-nya.',
                'rubric_3' => 'Menjelaskan div bersifat block-level dan span bersifat inline dengan benar.',
                'rubric_4' => 'Menjelaskan div block-level, span inline, kegunaannya sebagai wadah, dan sifat netral semantiknya secara lengkap.',
            ],
            [
                'position' => 3,
                'body' => 'Apa yang dimaksud DOM dan bagaimana JavaScript memanipulasinya?',
                'reference_answer' => 'DOM (Document Object Model) adalah representasi halaman HTML sebagai struktur pohon objek yang dapat diakses program. JavaScript memanipulasi DOM dengan memilih elemen (mis. getElementById, querySelector), lalu mengubah isinya (textContent/innerHTML), mengubah atribut atau style, menambah/menghapus elemen, serta menangani event seperti klik.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut istilah DOM tanpa menjelaskannya.',
                'rubric_2' => 'Menjelaskan DOM sebagai struktur pohon tetapi cara memanipulasinya belum jelas.',
                'rubric_3' => 'Menjelaskan DOM dan cara JavaScript memilih serta mengubah elemen.',
                'rubric_4' => 'Menjelaskan DOM sebagai pohon objek dan cara JavaScript memilih, mengubah isi/atribut/style, serta menambah/menghapus elemen atau menangani event secara lengkap.',
            ],
            [
                'position' => 4,
                'body' => 'Jelaskan perbedaan metode GET dan POST pada form HTML.',
                'reference_answer' => 'GET mengirim data melalui URL (query string) sehingga terlihat di address bar dan panjangnya terbatas; cocok untuk pencarian atau mengambil data dan bisa di-bookmark. POST mengirim data di dalam body request sehingga tidak tampil di URL dan panjangnya tidak terbatas; cocok untuk data sensitif atau mengubah data (login, simpan).',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut GET atau POST saja tanpa membandingkan.',
                'rubric_2' => 'Menyebut GET lewat URL dan POST lewat body tetapi belum menjelaskan implikasinya.',
                'rubric_3' => 'Menjelaskan perbedaan cara pengiriman data dan penggunaannya.',
                'rubric_4' => 'Menjelaskan cara pengiriman (URL vs body), keterbatasan/keamanan, dan kapan masing-masing dipakai secara lengkap.',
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
            // Soal 1: fungsi HTML/CSS/JS.
            [
                'HTML berfungsi menyusun struktur dan konten halaman web, seperti judul, paragraf, dan gambar. CSS mengatur tampilannya, misalnya warna, ukuran huruf, dan tata letak. JavaScript menambahkan interaktivitas, seperti merespons klik tombol, memvalidasi form, dan mengubah isi halaman tanpa reload. Ketiganya bekerja bersama: HTML sebagai kerangka, CSS sebagai desain, dan JavaScript sebagai logika.',
                'HTML dipakai untuk membuat struktur halaman web. CSS dipakai untuk mengatur desain dan tampilan seperti warna dan posisi. JavaScript dipakai untuk membuat halaman menjadi interaktif, misalnya ketika tombol diklik ada aksi yang terjadi.',
                'HTML itu untuk membuat website, CSS untuk mengatur tampilannya, dan JavaScript untuk membuatnya berjalan. Jadi ketiganya saling melengkapi dalam membuat halaman web.',
                'HTML dan CSS digunakan untuk membuat tampilan website. JavaScript adalah bahasa pemrograman.',
            ],
            // Soal 2: div vs span.
            [
                'Tag <div> adalah elemen block-level yang menempati satu baris penuh dan biasa dipakai sebagai wadah untuk mengelompokkan bagian besar halaman. Tag <span> adalah elemen inline yang hanya membungkus sebagian teks dalam satu baris tanpa memulai baris baru, cocok untuk memberi gaya pada potongan teks tertentu. Keduanya tidak punya makna semantik khusus dan sering dipakai sebagai wadah untuk CSS atau JavaScript.',
                '<div> bersifat block sehingga memulai baris baru dan biasanya untuk membungkus bagian konten yang besar. <span> bersifat inline sehingga tetap menyatu dalam baris teks dan biasanya untuk membungkus teks kecil agar bisa diberi gaya.',
                'Perbedaan div dan span terletak pada tampilannya. Div biasanya dipakai untuk membuat kotak atau bagian halaman, sedangkan span dipakai untuk teks. Div memakan satu baris, span tidak.',
                'Div dan span sama-sama tag HTML. Div untuk membuat bagian, span untuk teks.',
            ],
            // Soal 3: DOM.
            [
                'DOM (Document Object Model) adalah representasi halaman HTML dalam bentuk struktur pohon objek yang bisa diakses program. JavaScript memanipulasi DOM dengan memilih elemen memakai getElementById atau querySelector, lalu mengubah isinya lewat textContent atau innerHTML, mengubah atribut dan style, menambah atau menghapus elemen, serta menangani event seperti klik agar halaman berubah secara dinamis.',
                'DOM adalah model objek dari dokumen HTML yang berbentuk pohon. JavaScript bisa mengubah DOM dengan memilih elemen lalu mengganti teksnya atau menambahkan elemen baru sehingga tampilan halaman berubah tanpa reload.',
                'DOM adalah struktur halaman web yang bisa diakses JavaScript. Dengan JavaScript kita bisa mengambil elemen dan mengubahnya, misalnya mengganti tulisan pada halaman.',
                'DOM adalah bagian dari HTML yang bisa diatur oleh JavaScript.',
            ],
            // Soal 4: GET vs POST.
            [
                'Metode GET mengirim data form melalui URL sebagai query string sehingga datanya terlihat di address bar dan panjangnya terbatas; GET cocok untuk pencarian atau mengambil data dan bisa di-bookmark. Metode POST mengirim data di dalam body request sehingga tidak tampil di URL dan panjangnya tidak terbatas; POST cocok untuk data sensitif seperti login atau untuk menyimpan data. Jadi GET kurang aman untuk data penting, sedangkan POST lebih sesuai untuk mengubah data di server.',
                'GET mengirim data lewat URL sehingga terlihat, sedangkan POST mengirim data lewat body request sehingga tidak terlihat di URL. GET dipakai untuk mengambil data, POST dipakai untuk mengirim atau menyimpan data.',
                'Perbedaan GET dan POST ada pada cara mengirim datanya. GET datanya tampil di URL, POST tidak tampil di URL. Biasanya POST dipakai untuk form login.',
                'GET dan POST adalah metode pengiriman form. GET lebih cepat, POST lebih aman.',
            ],
        ];

        // 4. Dua belas siswa baru (email berbeda dari seeder UTS Jaringan).
        $namaSiswa = [
            'Andini Larasati',
            'Bagas Prakoso',
            'Cinta Ramadhani',
            'Dani Setiadi',
            'Erika Puspita',
            'Fikri Ardiansyah',
            'Galuh Pramesti',
            'Hafiz Alfarizi',
            'Intan Maharani',
            'Jefri Kurnia',
            'Kirana Ayu',
            'Laksana Wijaya',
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
                ['submitted_at' => now()->subDays(1)->subMinutes($index * 11)]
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
