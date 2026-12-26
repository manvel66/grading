# Laravel Automatic Short Answer Grading (OpenAI + Batch Queue)

File di folder ini adalah "overlay" untuk proyek Laravel 11/12 baru.

## Instalasi
```bash
laravel new grading && cd grading        # pilih Breeze (Blade) + SQLite/MySQL
composer require phpoffice/phpspreadsheet
# salin isi folder ini ke root proyek (timpa routes/web.php)
```

### 1. .env
```
QUEUE_CONNECTION=database
CACHE_STORE=database        # dipakai RateLimiter
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini
OPENAI_RPM=30               # maks request AI per menit (sesuaikan dgn tier akun)
```

### 2. config/services.php  (tambahkan di dalam array)
```php
'openai' => [
    'key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    'rpm' => env('OPENAI_RPM', 30),
],
```

### 3. app/Providers/AppServiceProvider.php  -> method boot()
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('openai', fn () => Limit::perMinute((int) config('services.openai.rpm', 30)));
```

### 4. Migrasi & akun guru
```bash
php artisan migrate        # (Laravel 10: jalankan juga php artisan queue:batches-table)
php artisan tinker
>>> \App\Models\User::where('email','guru@contoh.com')->update(['role'=>'teacher']);
```
Registrasi lewat Breeze otomatis berperan `student`. Daftarkan akun guru dulu, lalu ubah rolenya seperti di atas.

### 5. Jalankan
```bash
php artisan serve
php artisan queue:work --tries=0 --timeout=90      # WAJIB aktif agar penilaian AI berjalan
```
(Produksi: jalankan queue:work via Supervisor.)

### Windows: worker otomatis jalan (tanpa admin)

Supaya guru tidak perlu membuka terminal, pasang sekali:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\install-queue-worker.ps1
```

Skrip ini memasang shortcut di folder **Startup** Windows yang menjalankan
`scripts\queue-worker.vbs` (tersembunyi) -> `scripts\queue-worker.bat` yang
menjaga `php artisan queue:work` tetap hidup (otomatis restart bila berhenti).

- Log worker: `storage\logs\queue-worker.log`
- Hentikan + hapus autostart: `powershell -ExecutionPolicy Bypass -File scripts\uninstall-queue-worker.ps1`
- Jalankan manual (tanpa autostart): klik dua kali `scripts\queue-worker.bat`

## Alur
1. Guru: buat ujian -> tambah soal + rubrik skor 0-4 + kunci jawaban -> Publikasikan.
2. Siswa: kerjakan di `/siswa/exams`, jawaban disimpan ke tabel `answers` (status `pending`).
3. Guru: halaman Hasil & Penilaian -> klik **Mulai Penilaian AI**.
   Semua jawaban dimasukkan sebagai `Bus::batch` (1 job = 1 jawaban). Worker memprosesnya dengan:
   - `RateLimited('openai')` -> dibatasi OPENAI_RPM request/menit
   - backoff bertahap (20s..480s) saat 429/5xx, `retryUntil` 3 jam
   - jawaban kosong otomatis skor 0 tanpa panggil API
   - progress bar live (polling 3 detik)
4. Export `.xlsx` / `.csv`. Kolom: ... | Output AI (JSON) | Skor AI | Alasan AI | **Nilai Fix Guru (kosong)** | **Nilai Akhir (rumus)**.
   Rumus otomatis: `=IF(J2="","",J2/4*100)`; ubah di konstanta `GradingExporter::FORMULA`.

## Catatan
- CSV: Excel dengan regional Indonesia memakai `;` sebagai pemisah argumen rumus, sehingga rumus di CSV bisa error. Gunakan `.xlsx` untuk hasil terbaik.
- Jawaban siswa disanitasi dari formula injection saat export dan di-prompt sebagai data (bukan instruksi).
# grading
