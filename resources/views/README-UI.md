# Update tampilan AutoGrade

Salin folder `resources/` ke root proyek Laravel (pilih Replace/timpa).
Setelah itu jalankan: php artisan view:clear

File yang diganti/ditambah:
- layouts/main.blade.php        (kerangka halaman guru & siswa)
- layouts/guest.blade.php       (halaman login & daftar Breeze)
- components/score-chip.blade.php (lingkaran skor 0-4, baru)
- teacher/exams/*  student/exams/*

Catatan: tampilan memakai Tailwind CDN + Google Fonts, jadi butuh koneksi internet.
Halaman buatan kita tidak lagi bergantung pada `npm run build`.
