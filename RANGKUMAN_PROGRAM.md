# Rangkuman Program: Sistem Penilaian Otomatis Essay dengan AI OpenAI

## 📋 Daftar Isi
1. [Gambaran Umum](#gambaran-umum)
2. [Fitur Utama](#fitur-utama)
3. [Arsitektur Sistem](#arsitektur-sistem)
4. [Database Schema](#database-schema)
5. [Alur Kerja](#alur-kerja)
6. [Stack Teknologi](#stack-teknologi)
7. [Setup & Instalasi](#setup--instalasi)
8. [Komponen Utama](#komponen-utama)
9. [API Routes](#api-routes)
10. [Catatan Penting](#catatan-penting)

---

## Gambaran Umum

**Project Skripsi** adalah aplikasi web berbasis Laravel untuk penilaian otomatis jawaban essay (uraian singkat) menggunakan artificial intelligence (OpenAI GPT). Sistem ini dirancang untuk membantu guru menilai ratusan jawaban siswa secara cepat, konsisten, dan objektif menggunakan teknologi batch processing dan queue system.

**Tujuan Utama:**
- Mengotomatisasi proses penilaian jawaban essay
- Meningkatkan efisiensi waktu guru dalam menilai
- Memastikan konsistensi dalam pemberian skor
- Menyediakan transparansi alasan penilaian dari AI
- Memberikan fleksibilitas koreksi manual dari guru

---

## Fitur Utama

### 1. **Manajemen Ujian oleh Guru**
   - Membuat ujian baru dengan deskripsi
   - Menambah soal dengan rubrik skor (0-4) dan kunci jawaban
   - Mengatur posisi soal
   - Mempublikasikan/menyembunyikan ujian
   - Menghapus ujian

### 2. **Pengerjaan Ujian oleh Siswa**
   - Melihat daftar ujian yang dipublikasikan
   - Mengerjakan soal essay dan mengirimkan jawaban
   - Sistem pencegahan pengerjaan ulang ujian

### 3. **Penilaian Otomatis dengan AI**
   - Batch processing untuk ribuan jawaban sekaligus
   - Rate limiting untuk API OpenAI (customizable RPM)
   - Automatic retry dengan exponential backoff (20s → 480s)
   - Timeout 3 jam per penilaian
   - Jawaban kosong langsung diberi skor 0 tanpa API call

### 4. **Monitoring Progress Penilaian**
   - Progress bar real-time (polling 3 detik)
   - Tampilkan status: queued, processing, graded, failed
   - Hitung persentase penyelesaian

### 5. **Export Hasil Penilaian**
   - Format `.xlsx` (Excel) atau `.csv`
   - Kolom: ID Jawaban, Nama Siswa, Email, No Soal, Pertanyaan, Jawaban Siswa, Output AI (JSON), Skor AI, Alasan AI, **Nilai Fix Guru**, **Nilai Akhir**
   - Rumus otomatis untuk nilai akhir: `=IF(J2="","",J2/4*100)`
   - Data validation untuk kolom nilai fix guru (input 0-4)
   - Proteksi formula injection dari jawaban siswa

---

## Arsitektur Sistem

```
┌─────────────────────────────────────────────────────────────┐
│                      Laravel 13 Application                  │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  ┌──────────────────┐          ┌──────────────────┐          │
│  │   Teacher Side   │          │   Student Side   │          │
│  ├──────────────────┤          ├──────────────────┤          │
│  │ • Create Exams   │          │ • Take Exams     │          │
│  │ • Add Questions  │          │ • Submit Answers │          │
│  │ • Start Grading  │          │ • View Results   │          │
│  │ • View Results   │          └──────────────────┘          │
│  │ • Export Report  │                                        │
│  └──────────────────┘                                        │
│          │                                                   │
│          └─────────────────┬───────────────────┘             │
│                            │                                 │
│                   ┌─────────▼────────┐                       │
│                   │  GradingController │                     │
│                   │  • start()         │                     │
│                   │  • progress()      │                     │
│                   │  • export()        │                     │
│                   └─────────┬──────────┘                     │
│                             │                                │
│                    ┌────────▼────────┐                       │
│                    │  Queue System    │                      │
│                    │ (Bus::batch)     │                      │
│                    └─────────┬────────┘                       │
│                              │                               │
│                   ┌──────────▼─────────┐                     │
│                   │ GradeAnswerJob     │ (RateLimited)       │
│                   │ • backoff strategy │                     │
│                   │ • retry until 3h   │                     │
│                   └──────────┬─────────┘                     │
│                              │                               │
│                   ┌──────────▼────────────┐                  │
│                   │  OpenAiGrader Service │                  │
│                   │  • Call GPT-4o-mini   │                  │
│                   │  • Parse JSON response│                  │
│                   │  • Extract score/reason                  │
│                   └──────────┬───────────┘                   │
│                              │                               │
│                   ┌──────────▼────────────┐                  │
│                   │  OpenAI API (v1)      │                  │
│                   │  /chat/completions    │                  │
│                   └───────────────────────┘                  │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

---

## Database Schema

### 1. **users** (Extended by Migration)
```sql
- id: bigint PK
- name: string
- email: string UNIQUE
- email_verified_at: timestamp
- password: string
- role: string DEFAULT 'student' (teacher|student) ← ADDED
- remember_token: string
- timestamps
```

### 2. **exams**
```sql
- id: bigint PK
- teacher_id: bigint FK → users
- title: string
- description: text
- is_published: boolean DEFAULT false
- grading_batch_id: string (null) ← Track batch job ID
- timestamps
```

### 3. **questions**
```sql
- id: bigint PK
- exam_id: bigint FK → exams (CASCADE)
- position: unsigned int DEFAULT 1
- body: text (pertanyaan)
- reference_answer: text (kunci jawaban)
- rubric_0: text (deskripsi skor 0)
- rubric_1: text (deskripsi skor 1)
- rubric_2: text (deskripsi skor 2)
- rubric_3: text (deskripsi skor 3)
- rubric_4: text (deskripsi skor 4)
- timestamps
```

### 4. **submissions**
```sql
- id: bigint PK
- exam_id: bigint FK → exams (CASCADE)
- student_id: bigint FK → users (CASCADE)
- submitted_at: timestamp (null)
- timestamps
- UNIQUE(exam_id, student_id)
```

### 5. **answers**
```sql
- id: bigint PK
- submission_id: bigint FK → submissions (CASCADE)
- question_id: bigint FK → questions (CASCADE)
- answer_text: longtext (null)
- status: string DEFAULT 'pending' (pending|queued|processing|graded|failed)
- ai_score: unsigned tinyint (0-4) (null)
- ai_reason: text (null)
- ai_raw: json (null) ← Raw response dari AI
- error: text (null)
- graded_at: timestamp (null)
- timestamps
- UNIQUE(submission_id, question_id)
- INDEX(status)
```

---

## Alur Kerja

### **Fase 1: Setup Ujian (Guru)**

```
1. Guru login dengan role 'teacher'
2. Buat ujian baru:
   - Judul: "Ujian Mid Semester Kimia"
   - Deskripsi: (opsional)
3. Tambah soal 1-N:
   - Body: pertanyaan essay
   - Reference Answer: kunci jawaban
   - Rubric 0-4: deskripsi kriteria penilaian
   - Position: urutan soal
4. Publikasikan ujian
   → Status is_published = true
```

### **Fase 2: Pengerjaan Ujian (Siswa)**

```
1. Siswa login dengan role 'student'
2. Lihat daftar ujian yang dipublikasikan
3. Klik ujian → tampilkan semua soal
4. Isi jawaban untuk setiap soal
5. Submit ujian
   → Buat Submission baru
   → Buat N Answer records (1 per soal)
      - answer_text: jawaban siswa
      - status: 'pending'
6. Redirect ke halaman berhasil
   → Status ini diset ONCE (tidak bisa mengerjakan ulang)
```

### **Fase 3: Penilaian AI (Guru)**

```
1. Guru buka halaman "Hasil & Penilaian" untuk ujian tertentu
2. Klik tombol "Mulai Penilaian AI"
   
   ┌─────────────────────────────────────────────┐
   │ GradingController::start()                   │
   ├─────────────────────────────────────────────┤
   │ a. Tangani jawaban kosong:                   │
   │    - Query answers berupa null               │
   │    - Update status='graded', ai_score=0      │
   │    - ai_reason='Jawaban kosong.'             │
   │                                              │
   │ b. Kumpulkan answer IDs yang masih pending:  │
   │    - status != 'graded'                      │
   │                                              │
   │ c. Dispatch Bus::batch:                      │
   │    - 1 GradeAnswerJob per answer             │
   │    - name: "grade-exam-{exam_id}"            │
   │    - allowFailures: true                     │
   │                                              │
   │ d. Simpan batch ID ke exams table            │
   │    - grading_batch_id = batch_id             │
   │                                              │
   │ e. Return success message                    │
   └─────────────────────────────────────────────┘

3. Queue worker memproses batch:
   
   ┌─────────────────────────────────────────────┐
   │ GradeAnswerJob::handle()                     │
   ├─────────────────────────────────────────────┤
   │ MIDDLEWARE: RateLimited('openai')            │
   │ - Max 30 requests/menit (dari .env)          │
   │                                              │
   │ BACKOFF: [20, 60, 120, 240, 480] seconds    │
   │ - Terapkan saat 429 (rate limit) atau 5xx   │
   │                                              │
   │ RETRY UNTIL: now()->addHours(3)              │
   │                                              │
   │ LOGIC:                                       │
   │ 1. Fetch Answer + Question                   │
   │ 2. Ubah status = 'processing'                │
   │ 3. Call OpenAiGrader::grade()                │
   │ 4. Update Answer:                            │
   │    - status = 'graded'                       │
   │    - ai_score                                │
   │    - ai_reason                               │
   │    - ai_raw (raw JSON response)              │
   │    - graded_at = now()                       │
   │                                              │
   │ EXCEPTION HANDLING:                          │
   │ - maxExceptions = 5 (genuine errors)         │
   │ - failed() method: update status='failed'    │
   └─────────────────────────────────────────────┘

4. Guru monitor progress (polling setiap 3 detik):
   
   GET /guru/exams/{exam}/progress
   ↓
   ┌──────────────────────────────────┐
   │ Return JSON:                       │
   │ {                                  │
   │   "total": 150,                    │
   │   "graded": 120,                   │
   │   "failed": 5,                     │
   │   "percent": 80,                   │
   │   "running": true                  │
   │ }                                  │
   └──────────────────────────────────┘
```

### **Fase 4: Review & Export (Guru)**

```
1. Semua jawaban selesai dinilai
2. Buka halaman hasil penilaian
   - Tampilkan: Nama Siswa, No Soal, Jawaban, Skor AI, Alasan AI
3. Guru dapat:
   a. Edit nilai di kolom "Nilai Fix Guru"
   b. Export ke .xlsx atau .csv
   
   ┌─────────────────────────────────────────────┐
   │ GradingExporter::download()                  │
   ├─────────────────────────────────────────────┤
   │ Create Spreadsheet:                          │
   │ - Headers: 11 kolom (lihat di atas)          │
   │ - Rows: setiap answer + submission info      │
   │ - Column J (Nilai Fix Guru): kosong, untuk   │
   │   guru isi input 0-4                         │
   │ - Column K (Nilai Akhir): rumus otomatis     │
   │   =IF(J2="","",J2/4*100)                     │
   │   → Konversi skor 0-4 ke 0-100              │
   │                                              │
   │ Safety Features:                             │
   │ - Proteksi formula injection (safe())        │
   │ - Data validation di col J (0-4 only)        │
   │ - Freeze pane di baris header                │
   │ - Format wrap text untuk readability         │
   │ - Column width sesuai konten                 │
   │                                              │
   │ Output: file .xlsx atau .csv                 │
   └─────────────────────────────────────────────┘
```

---

## Stack Teknologi

### **Backend**
- **Framework**: Laravel 13.17
- **PHP**: ^8.3
- **Database**: SQLite / MySQL (configurable)
- **Queue**: Database connection (configurable)
- **Cache**: Database (untuk RateLimiter)

### **Frontend**
- **Template Engine**: Blade (Laravel native)
- **CSS Framework**: Tailwind CSS v3.1.0
- **Build Tool**: Vite 8.0.0
- **JS Framework**: Alpine.js v3.4.2
- **UI Components**: Tailwind Forms plugin

### **Eksternal API**
- **OpenAI API v1**: GPT-4o-mini (configurable model)
- **HTTP Client**: Laravel Http (native)

### **Libraries**
- **PHPSpreadsheet**: ^5.10 (Excel/CSV export)
- **Laravel Breeze**: ^2.4 (Authentication scaffolding)
- **Laravel Tinker**: ^3.0 (REPL debugging)

### **Development Tools**
- **Testing**: PHPUnit ^12.5.12
- **Linting**: Laravel Pint ^1.27
- **Fake Data**: FakerPHP ^1.23

---

## Setup & Instalasi

### **Prasyarat**
```bash
php -v        # PHP 8.3+
composer -V   # Composer
```

### **Step-by-Step Installation**

#### 1. Instalasi Laravel & Dependensi
```bash
laravel new grading && cd grading
# Pilih Breeze (Blade) + SQLite/MySQL

composer require phpoffice/phpspreadsheet
```

#### 2. Copy Files dari Repository
```bash
# Salin seluruh isi folder ke root proyek
# PERHATIAN: Timpa routes/web.php
```

#### 3. Konfigurasi `.env`
```env
APP_NAME=Grading
APP_DEBUG=true
APP_URL=http://localhost:8000

QUEUE_CONNECTION=database
CACHE_STORE=database

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini
OPENAI_BASE_URL=https://api.openai.com/v1
OPENAI_RPM=30                    # Requests per minute (sesuai tier OpenAI)
OPENAI_VERIFY_SSL=true
OPENAI_USE_JSON_FORMAT=true
```

#### 4. Konfigurasi `config/services.php`
```php
'openai' => [
    'key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    'rpm' => env('OPENAI_RPM', 30),
    'verify_ssl' => env('OPENAI_VERIFY_SSL', true),
    'use_json_format' => env('OPENAI_USE_JSON_FORMAT', true),
],
```

#### 5. Konfigurasi `app/Providers/AppServiceProvider.php`
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

public function boot(): void
{
    RateLimiter::for('openai', fn () => 
        Limit::perMinute((int) config('services.openai.rpm', 30))
    );
}
```

#### 6. Migrasi Database
```bash
php artisan migrate

# Jika Laravel < 11, jalankan juga:
php artisan queue:batches-table
```

#### 7. Setup Akun Guru
```bash
php artisan tinker
>>> \App\Models\User::where('email','guru@contoh.com')->update(['role'=>'teacher']);
>>> exit()
```

#### 8. Jalankan Aplikasi
```bash
# Terminal 1: Web server
php artisan serve

# Terminal 2: Queue worker (WAJIB aktif)
php artisan queue:work --tries=0 --timeout=90
```

**Penjelasan flag queue:work:**
- `--tries=0`: Gunakan retry logic dari job (backoff + retryUntil)
- `--timeout=90`: 90 detik timeout per job (AI response max 120s)

### **Production Setup**
```bash
# Jalankan queue worker via Supervisor
# Config: /etc/supervisor/conf.d/laravel-queue.conf
[program:laravel-queue]
process_name=%(program_name)s_%(process_num)02d
command=php artisan queue:work --tries=0 --timeout=90
autostart=true
autorestart=true
numprocs=4
redirect_stderr=true
stdout_logfile=/var/log/laravel-queue.log
```

---

## Komponen Utama

### **1. Controllers**

#### `Teacher\ExamController`
| Method | Route | Fungsi |
|--------|-------|--------|
| `index()` | GET /guru/exams | List ujian guru |
| `store()` | POST /guru/exams | Buat ujian baru |
| `show()` | GET /guru/exams/{id} | Detail ujian + soal |
| `togglePublish()` | POST /guru/exams/{id}/publish | Publikasikan/sembunyikan |
| `destroy()` | DELETE /guru/exams/{id} | Hapus ujian |

#### `Teacher\QuestionController`
| Method | Route | Fungsi |
|--------|-------|--------|
| `store()` | POST /guru/exams/{exam}/questions | Tambah soal |
| `update()` | PUT /guru/questions/{id} | Edit soal |
| `destroy()` | DELETE /guru/questions/{id} | Hapus soal |

#### `Teacher\GradingController`
| Method | Route | Fungsi |
|--------|-------|--------|
| `results()` | GET /guru/exams/{id}/results | Tampil hasil penilaian |
| `start()` | POST /guru/exams/{id}/grade | Mulai penilaian batch AI |
| `progress()` | GET /guru/exams/{id}/progress | Monitor progress (AJAX) |
| `export()` | GET /guru/exams/{id}/export/{format} | Export .xlsx/.csv |

#### `Student\ExamController`
| Method | Route | Fungsi |
|--------|-------|--------|
| `index()` | GET /siswa/exams | List ujian publish |
| `show()` | GET /siswa/exams/{id} | Tampil soal ujian |
| `submit()` | POST /siswa/exams/{id} | Submit jawaban |

### **2. Models**

#### `User`
```php
- role: 'teacher' | 'student'
- exams() ← created exams (teacher only)
- submissions() ← taken exams (student only)
```

#### `Exam`
```php
- teacher_id: FK
- title, description
- is_published: bool
- grading_batch_id: string (track batch job)
- questions() → hasMany(Question)
- submissions() → hasMany(Submission)
- answers() → Answers dari semua submission ujian ini
- ensureOwner(): verify teacher ownership
```

#### `Question`
```php
- exam_id: FK
- position: int
- body: text (pertanyaan)
- reference_answer: text
- rubric_0 to rubric_4: text descriptions
- rubricText(): format all rubrics as string
```

#### `Submission`
```php
- exam_id, student_id: FK (unique)
- submitted_at: timestamp
- answers() → hasMany(Answer)
```

#### `Answer`
```php
- submission_id, question_id: FK
- answer_text: text (jawaban siswa)
- status: pending|queued|processing|graded|failed
- ai_score: 0-4
- ai_reason: text
- ai_raw: json (raw API response)
- error: text (jika failed)
- graded_at: timestamp
```

### **3. Jobs**

#### `GradeAnswerJob`
```php
- Implements: ShouldQueue
- Traits: Batchable, Queueable, InteractsWithQueue
- Properties:
  - maxExceptions = 5
  - backoff = [20, 60, 120, 240, 480]
  - retryUntil = +3 hours
  - middleware: RateLimited('openai')

- handle(OpenAiGrader): Grade 1 answer dengan AI
- failed(Throwable): Update status='failed' + error message
```

### **4. Services**

#### `OpenAiGrader`
```php
- grade(Question, string): array
  Input:
    - Question object (body, reference_answer, rubric_*)
    - Student answer text
  
  Process:
    1. Buat system prompt (instruksi penilaian)
    2. Buat user prompt (pertanyaan, acuan, rubrik, jawaban)
    3. POST ke OpenAI /chat/completions
       - Model: gpt-4o-mini
       - Temperature: 0 (deterministic)
       - Response format: json_object
    4. Parse JSON response
    5. Validasi score (0-4)
    6. Return: { score, reason, raw }
  
  Error Handling:
    - Throw RuntimeException jika format invalid
```

#### `GradingExporter`
```php
- download(Exam, format): StreamResponse
  
  Format: 'xlsx' | 'csv'
  
  Output Spreadsheet:
    - 11 columns (headers di atas)
    - Rows: setiap Answer + Submission + Question info
    - Col J: Data validation (0-4 bilangan bulat)
    - Col K: Formula =IF(J{row}="","",J{row}/4*100)
    - Freeze pane di header
    - Wrap text untuk readability
    - Width otomatis per kolom
  
  Safety:
    - safe(): proteksi formula injection
      Jika jawaban dimulai [=+-@\t\r], prepend '
```

### **5. Middleware**

#### `EnsureRole`
```php
- Validasi user memiliki role yang sesuai
- Digunakan di route groups:
  - middleware(['auth', EnsureRole::class . ':teacher'])
  - middleware(['auth', EnsureRole::class . ':student'])
```

---

## API Routes

### **Authentication Routes** (via Laravel Breeze)
```
POST   /register              Register user
POST   /login                 Login
POST   /logout                Logout
```

### **Dashboard (Auto-redirect)**
```
GET    /                      → /dashboard
GET    /dashboard             → teacher.exams.index | student.exams.index
```

### **Teacher Routes** (`/guru`, role: teacher)
```
GET    /guru/exams                              List exams
POST   /guru/exams                              Create exam
GET    /guru/exams/{exam}                       Show exam (edit questions)
DELETE /guru/exams/{exam}                       Delete exam
POST   /guru/exams/{exam}/publish               Toggle publish

POST   /guru/exams/{exam}/questions             Add question
PUT    /guru/questions/{question}               Update question
DELETE /guru/questions/{question}               Delete question

GET    /guru/exams/{exam}/results               Show results page
POST   /guru/exams/{exam}/grade                 Start AI grading batch
GET    /guru/exams/{exam}/progress              Progress JSON (AJAX)
GET    /guru/exams/{exam}/export/{format}       Export (xlsx|csv)
```

### **Student Routes** (`/siswa`, role: student)
```
GET    /siswa/exams                             List published exams
GET    /siswa/exams/{exam}                      Show exam (take test)
POST   /siswa/exams/{exam}                      Submit answers
```

---

## Catatan Penting

### 🔐 **Security Considerations**
1. **Formula Injection**: Jawaban siswa yang dimulai dengan `=`, `+`, `-`, `@` otomatis di-escape dengan `'` saat export
2. **Rate Limiting**: Dibatasi via RateLimiter ('openai') sesuai tier OpenAI akun
3. **Access Control**: 
   - Guru hanya bisa akses ujian mereka sendiri (`ensureOwner()`)
   - Siswa tidak bisa submit ulang ujian yang sudah dikerjakan
   - Ujian hanya bisa diambil jika `is_published = true`

### ⚠️ **Known Issues & Workarounds**
1. **CSV Formula Error di Excel Indonesia**
   - Excel regional Indonesia memakai `;` untuk separator argument rumus
   - Solusi: Gunakan `.xlsx` untuk hasil terbaik, hindari `.csv`

2. **Jawaban Kosong**
   - Otomatis diberi skor 0 tanpa API call
   - Hemat quota OpenAI & mempercepat batch

3. **Queue Worker Wajib Aktif**
   - Tanpa worker, penilaian batch tidak akan diproses
   - Monitor logs: `php artisan pail` atau `tail -f storage/logs/laravel.log`

### 📊 **Best Practices**

1. **Batch Size Management**
   - Sistem bisa handle ribuan answers sekaligus
   - Rate limiter otomatis mengatur kecepatan
   - Jangan kuatir batch besar—dibatasi oleh RPM config

2. **Rubrik Skor**
   - Buat rubrik yang jelas & objective untuk setiap level (0-4)
   - Semakin spesifik rubrik, semakin akurat penilaian AI

3. **Reference Answer**
   - Opsional tapi sangat membantu AI
   - Berikan key points/outline, bukan hanya format jawaban

4. **Monitoring Penilaian**
   - Progress bar polling setiap 3 detik
   - Guru bisa keluar halaman; batch tetap berjalan di background

5. **Export & Review**
   - Selalu export sebelum finalisasi nilai
   - Guru review output AI di kolom "Skor AI" & "Alasan AI"
   - Isi kolom "Nilai Fix Guru" jika ada revisi, atau biarkan kosong untuk otomatis pakai skor AI

### 🔧 **Configuration Tips**

#### Ubah Model OpenAI
```env
OPENAI_MODEL=gpt-4
# atau model lainnya dari OpenAI
```

#### Ubah RPM Limit
```env
OPENAI_RPM=60  # Untuk tier lebih tinggi
```

#### Ubah Formula Export
```php
// di GradingExporter.php
const FORMULA = '=IF({c}="","",{c}/4*100)';
// Contoh: Skala 1-100 (tidak 0-100)
const FORMULA = '=IF({c}="","",1+{c}/4*99)';
```

#### Ubah Backoff Strategy
```php
// di GradeAnswerJob.php
public function backoff(): array 
{ 
    return [20, 60, 120, 240, 480];  // Custom interval (detik)
}
```

### 📈 **Performance Tips**

1. **Database Indexing**
   - `answers.status` sudah terindex untuk query cepat
   - Pertimbangkan index pada `answers.submission_id`, `answers.question_id`

2. **Queue Processing**
   - Jalankan multiple workers: `numprocs=4` di Supervisor
   - Monitor CPU usage; sesuaikan jumlah workers

3. **Caching**
   - Cache store: database (already configured)
   - RateLimiter menggunakan cache untuk hit counting

---

## 📝 Ringkasan Fitur

| Fitur | Status | Catatan |
|-------|--------|---------|
| Manajemen ujian | ✅ Complete | CRUD + publish/unpublish |
| Manajemen soal | ✅ Complete | Rubrik 0-4 + reference answer |
| Pengerjaan siswa | ✅ Complete | Prevent re-submit |
| Penilaian AI otomatis | ✅ Complete | Batch + rate limit + retry |
| Monitoring progress | ✅ Complete | Real-time via AJAX |
| Export hasil | ✅ Complete | Excel & CSV dengan formula |
| Validasi formula injection | ✅ Complete | Safe export |
| Multi-role authentication | ✅ Complete | Teacher & Student |
| Rate limiting | ✅ Complete | Per-minute throttling |
| Error handling | ✅ Complete | Retry exponential backoff |

---

**Dibuat**: October 24, 2026  
**Versi**: 1.0  
**Status**: Production Ready
