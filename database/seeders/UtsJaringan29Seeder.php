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
 * Seeder data UTS Jaringan Komputer.
 *
 * Membuat 1 ujian "UTS Jaringan Komputer" berisi 5 soal, 29 siswa baru,
 * lalu 29 submission dengan 145 jawaban (29 x 5) yang semuanya berstatus
 * PENDING (belum dinilai AI).
 *
 * Jalankan dengan:
 *   php artisan db:seed --class=UtsJaringan29Seeder
 *
 * Seeder ini idempotent: aman dijalankan berulang kali.
 */
class UtsJaringan29Seeder extends Seeder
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
            ['teacher_id' => $teacher->id, 'title' => 'UTS Jaringan Komputer'],
            [
                'description' => 'Ujian Tengah Semester mata pelajaran Jaringan Komputer: pengalamatan IP, subnetting, model TCP/IP, routing, dan DNS.',
                'is_published' => true,
                'grading_batch_id' => null,
            ]
        );

        // 2. Lima soal beserta kunci dan rubrik.
        $soal = [
            [
                'position' => 1,
                'body' => 'Jelaskan perbedaan IPv4 dan IPv6.',
                'reference_answer' => 'IPv4 memakai alamat 32-bit (notasi desimal bertitik, sekitar 4,3 miliar alamat), sedangkan IPv6 memakai alamat 128-bit (notasi heksadesimal bertitik dua) sehingga ruang alamatnya jauh lebih besar. IPv6 juga mendukung autokonfigurasi, header lebih sederhana, dan fitur keamanan yang lebih baik.',
                'rubric_0' => 'Tidak menjawab atau tidak menyebut perbedaan sama sekali.',
                'rubric_1' => 'Menyebut salah satu versi saja tanpa membandingkan.',
                'rubric_2' => 'Menyebut perbedaan panjang alamat tetapi tanpa detail notasi atau contoh.',
                'rubric_3' => 'Menjelaskan perbedaan panjang alamat dan notasi penulisan dengan cukup tepat.',
                'rubric_4' => 'Menjelaskan panjang alamat, notasi, jumlah alamat, dan kelebihan IPv6 secara lengkap.',
            ],
            [
                'position' => 2,
                'body' => 'Apa fungsi subnet mask?',
                'reference_answer' => 'Subnet mask memisahkan bagian network ID dan host ID pada alamat IP, menentukan alamat jaringan, membagi jaringan menjadi subnet yang lebih kecil, dan membantu proses routing serta menghitung jumlah host yang tersedia.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut istilah subnet mask tanpa menjelaskan fungsinya.',
                'rubric_2' => 'Menyebut fungsi memisahkan network dan host tanpa penjelasan tambahan.',
                'rubric_3' => 'Menjelaskan pemisahan network/host dan kaitannya dengan pembagian subnet.',
                'rubric_4' => 'Menjelaskan pemisahan network/host, subnetting, routing, dan perhitungan host secara lengkap.',
            ],
            [
                'position' => 3,
                'body' => 'Sebutkan lapisan model TCP/IP.',
                'reference_answer' => 'Model TCP/IP terdiri dari empat lapisan: Application, Transport, Internet, dan Network Access (Network Interface/Link). Application menangani layanan aplikasi, Transport mengatur pengiriman data (TCP/UDP), Internet menangani pengalamatan dan routing (IP), dan Network Access mengatur akses ke media jaringan fisik.',
                'rubric_0' => 'Tidak menjawab atau menyebut lapisan yang salah.',
                'rubric_1' => 'Menyebut satu atau dua lapisan saja.',
                'rubric_2' => 'Menyebut ketiga lapisan tanpa satu lapisan atau urutannya salah.',
                'rubric_3' => 'Menyebut keempat lapisan dengan benar namun tanpa penjelasan tugasnya.',
                'rubric_4' => 'Menyebut keempat lapisan beserta tugas masing-masing secara tepat dan lengkap.',
            ],
            [
                'position' => 4,
                'body' => 'Apa itu routing statis?',
                'reference_answer' => 'Routing statis adalah metode routing di mana tabel rute diisi secara manual oleh administrator, tanpa pertukaran informasi antar router. Cocok untuk jaringan kecil atau rute cadangan, tetapi tidak bisa beradaptasi otomatis saat topologi jaringan berubah.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut routing statis tanpa menjelaskan cara pengaturannya.',
                'rubric_2' => 'Menyebut rute diatur manual tetapi belum menjelaskan kelebihan/kekurangannya.',
                'rubric_3' => 'Menjelaskan rute diatur manual beserta satu kelebihan atau kekurangan.',
                'rubric_4' => 'Menjelaskan konsep, cara pengaturan, kelebihan, kekurangan, dan contoh penggunaannya secara lengkap.',
            ],
            [
                'position' => 5,
                'body' => 'Jelaskan cara kerja DNS.',
                'reference_answer' => 'DNS menerjemahkan nama domain menjadi alamat IP. Saat nama domain diminta, resolver menanyakan ke server DNS secara berjenjang mulai dari root server, TLD, hingga authoritative name server, lalu mengembalikan alamat IP yang sesuai dan menyimpannya di cache agar pencarian berikutnya lebih cepat.',
                'rubric_0' => 'Tidak menjawab atau jawaban tidak relevan.',
                'rubric_1' => 'Menyebut DNS menerjemahkan nama domain tanpa menjelaskan prosesnya.',
                'rubric_2' => 'Menjelaskan fungsi DNS tetapi proses pencariannya belum lengkap.',
                'rubric_3' => 'Menjelaskan proses pencarian berjenjang dari resolver sampai authoritative server.',
                'rubric_4' => 'Menjelaskan fungsi DNS, proses pencarian berjenjang, pengembalian alamat IP, dan cache secara lengkap.',
            ],
        ];

        $questions = collect($soal)->map(
            fn (array $q) => Question::updateOrCreate(
                ['exam_id' => $exam->id, 'position' => $q['position']],
                $q
            )
        );

        // 3. Variasi jawaban siswa (4 varian per soal) agar data tidak seragam.
        $varianJawaban = [
            // Soal 1: IPv4 vs IPv6.
            [
                'IPv4 menggunakan alamat 32-bit dan ditulis dalam 4 blok angka desimal yang dipisahkan titik, contoh 192.168.1.1. IPv6 memakai alamat 128-bit dan ditulis dalam notasi heksadesimal bertitik dua, contoh 2001:db8::1. Karena itu jumlah alamat IPv6 jauh lebih banyak dan IPv6 punya fitur autokonfigurasi yang lebih baik.',
                'Perbedaan utama IPv4 dan IPv6 terletak pada panjang alamatnya. IPv4 panjangnya 32 bit sehingga jumlah alamatnya terbatas. IPv6 panjangnya 128 bit dengan penulisan heksadesimal sehingga jumlah alamatnya sangat banyak. IPv6 juga mendukung konfigurasi alamat otomatis dan header yang lebih sederhana.',
                'IPv4 adalah versi lama yang memakai 32 bit dan penulisan desimal bertitik, sedangkan IPv6 adalah versi baru dengan 128 bit dan penulisan heksadesimal bertitik dua. Karena alamat IPv4 hampir habis, IPv6 dibuat untuk menyediakan alamat yang jauh lebih banyak.',
                'IPv4 memakai 4 oktet desimal (32 bit) sedangkan IPv6 memakai 8 grup heksadesimal (128 bit). IPv4 lebih sederhana tetapi alamatnya terbatas dan banyak memakai NAT. IPv6 memiliki ruang alamat besar, mendukung QoS, dan bisa mengonfigurasi alamat sendiri tanpa server DHCP.',
            ],
            // Soal 2: fungsi subnet mask.
            [
                'Subnet mask berfungsi memisahkan bagian network ID dan host ID pada sebuah alamat IP. Dengan subnet mask, perangkat bisa menentukan alamat jaringan dan alamat host, serta membagi jaringan besar menjadi beberapa subnet. Contohnya 255.255.255.0 berarti 24 bit pertama adalah network.',
                'Fungsi subnet mask adalah menunjukkan berapa banyak bit dari alamat IP yang dipakai sebagai penanda jaringan dan berapa yang dipakai sebagai host. Subnet mask juga dipakai untuk menentukan apakah dua alamat IP berada di jaringan yang sama atau berbeda.',
                'Subnet mask digunakan untuk membagi jaringan menjadi subnet-subnet yang lebih kecil dan menentukan batas network serta host. Selain itu, subnet mask membantu proses routing karena router bisa mengetahui alamat network tujuan.',
                'Subnet mask berperan membedakan network address dan host address. Dari subnet mask kita bisa menghitung jumlah host yang tersedia dalam satu jaringan dan melakukan segmentasi jaringan agar lebih efisien dan aman.',
            ],
            // Soal 3: lapisan TCP/IP.
            [
                'Model TCP/IP terdiri dari empat lapisan: Network Access (Link), Internet, Transport, dan Application. Lapisan Application menangani aplikasi pengguna, Transport mengatur pengiriman data memakai TCP atau UDP, Internet menangani pengalamatan dan routing memakai IP, dan Network Access mengatur akses ke media fisik.',
                'Lapisan pada model TCP/IP ada empat, yaitu Application, Transport, Internet, dan Network Interface. Application untuk layanan aplikasi, Transport untuk koneksi end-to-end, Internet untuk pengalamatan IP, dan Network Interface untuk transmisi di jaringan fisik.',
                'Model TCP/IP memiliki empat lapisan: Application Layer, Transport Layer, Internet Layer, dan Link Layer. Masing-masing bertugas menyediakan layanan aplikasi, mengatur pengiriman data, melakukan routing paket, dan mengatur akses jaringan fisik.',
                'Empat lapisan TCP/IP: Network Interface, Internet, Transport, dan Application. Lapisan Internet setara dengan network layer OSI, lapisan Transport mengurus TCP/UDP, dan lapisan Application menggabungkan session, presentation, serta application pada OSI.',
            ],
            // Soal 4: routing statis.
            [
                'Routing statis adalah routing yang tabel rutenya diisi dan dikonfigurasi secara manual oleh administrator jaringan. Rute ini tidak berubah otomatis, sehingga cocok untuk jaringan kecil yang topologinya tetap. Kelebihannya sederhana dan hemat sumber daya, kekurangannya harus diubah manual jika topologi berubah.',
                'Routing statis adalah cara menentukan jalur paket dengan memasukkan rute tujuan secara manual ke dalam tabel routing. Karena dibuat manual, routing statis tidak memerlukan protokol routing dinamis, tetapi tidak bisa beradaptasi otomatis bila ada perubahan jaringan.',
                'Routing statis merupakan metode routing di mana administrator menuliskan sendiri rute tujuan dan gateway berikutnya. Metode ini stabil dan mudah untuk jaringan sederhana, namun kurang cocok untuk jaringan besar karena setiap perubahan harus diatur manual.',
                'Routing statis adalah penetapan jalur routing secara manual tanpa pertukaran informasi antar router. Cocok dipakai untuk jaringan kecil, koneksi tunggal, atau rute cadangan. Bila terjadi perubahan topologi, rute harus diperbarui secara manual.',
            ],
            // Soal 5: cara kerja DNS.
            [
                'DNS bekerja menerjemahkan nama domain menjadi alamat IP yang dipahami komputer. Saat pengguna mengetik nama domain, resolver menanyakan ke server DNS mulai dari root server, TLD, sampai authoritative server, lalu mengembalikan alamat IP sehingga koneksi bisa dibuat.',
                'Cara kerja DNS diawali saat komputer mencari nama domain. Permintaan dikirim ke DNS resolver yang kemudian bertanya ke server root, server TLD, dan server authoritative untuk menemukan alamat IP. Setelah alamat IP ditemukan, hasilnya dikembalikan dan disimpan sementara di cache.',
                'DNS berfungsi mengubah nama domain menjadi alamat IP melalui proses pencarian berjenjang. Resolver menghubungi server DNS secara bertahap hingga menemukan server yang berwenang atas domain tersebut, lalu alamat IP dikirim kembali ke pengguna.',
                'DNS bekerja seperti buku telepon internet. Ketika nama domain diminta, resolver mencari ke server DNS untuk mendapatkan alamat IP yang sesuai. Prosesnya bertingkat dari root server, TLD, hingga authoritative name server, dan hasilnya dicache agar pencarian berikutnya lebih cepat.',
            ],
        ];

        // 4. Dua puluh sembilan siswa baru (tidak memakai 7 siswa bawaan UserSeeder).
        $namaSiswa = [
            'Aditya Pratama',
            'Bunga Citra Lestari',
            'Cahyo Nugroho',
            'Dinda Ayu Safitri',
            'Eko Wahyudi',
            'Fajar Ramadhan',
            'Gita Purnama Sari',
            'Hendra Gunawan',
            'Indah Permata',
            'Joko Susilo',
            'Kartika Dewi',
            'Lukman Hakim',
            'Maya Anggraini',
            'Nanda Setiawan',
            'Oki Firmansyah',
            'Putri Amelia',
            'Rizky Kurniawan',
            'Sari Wulandari',
            'Teguh Prasetyo',
            'Umi Kalsum',
            'Vina Oktaviani',
            'Wahyu Hidayat',
            'Yudi Hartono',
            'Zahra Nabila',
            'Arif Budiman',
            'Bella Safira',
            'Dimas Saputra',
            'Elsa Novianti',
            'Farhan Maulana',
        ];

        $jumlahJawaban = 0;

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
                ['submitted_at' => now()->subDays(2)->subMinutes($index * 7)]
            );

            foreach ($questions as $qIndex => $question) {
                $varian = $varianJawaban[$qIndex];
                $jawaban = $varian[$index % count($varian)];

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
        $this->command?->info("Total " . count($namaSiswa) . " siswa dan {$jumlahJawaban} jawaban berstatus PENDING (belum dinilai).");
        $this->command?->info('Login guru: guru@example.com / password -> buka ujian -> Hasil & Penilaian -> Mulai Penilaian AI.');
    }
}
