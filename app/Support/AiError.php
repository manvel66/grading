<?php

namespace App\Support;

/**
 * Penerjemah kesalahan layanan AI menjadi kalimat yang bisa dimengerti guru.
 *
 * Dipakai bersama oleh job penilaian (saat gagal) dan oleh pengecek status
 * layanan AI, supaya pesan yang muncul di layar selalu konsisten.
 */
class AiError
{
    /** Pesan untuk kode status HTTP dari layanan AI. */
    public static function dariKode(int $kode): string
    {
        return match (true) {
            $kode === 0 => 'Tidak dapat terhubung ke layanan AI.',
            $kode === 408, $kode === 504 => 'Layanan AI terlalu lama merespons (timeout).',
            $kode === 429 => 'Layanan AI sedang membatasi permintaan (terlalu sering).',
            $kode === 503 => 'Layanan AI sedang sibuk karena kapasitas penuh.',
            $kode === 502, $kode === 500 => 'Layanan AI mengalami gangguan di sisi penyedia.',
            in_array($kode, [401, 403], true) => 'Kunci API AI tidak valid atau tidak punya akses.',
            $kode === 404 => 'Model AI tidak ditemukan di layanan.',
            $kode >= 500 => 'Layanan AI mengalami gangguan di sisi penyedia.',
            $kode >= 400 => 'Permintaan ke layanan AI ditolak.',
            default => 'Layanan AI mengembalikan kesalahan.',
        };
    }

    /** Pesan dari teks exception (biasanya berisi "status code 503" + stack trace). */
    public static function dariPesan(string $pesan): string
    {
        if (preg_match('/status code (\d{3})/i', $pesan, $m)) {
            return self::dariKode((int) $m[1]);
        }

        if (str_contains($pesan, 'timed out') || str_contains($pesan, 'cURL error 28')) {
            return 'Koneksi ke layanan AI habis waktu (timeout).';
        }

        if (str_contains($pesan, 'Format respons AI tidak valid')) {
            return 'Respons AI tidak dapat dibaca (bukan JSON valid).';
        }

        if (str_contains($pesan, 'Connection refused')
            || str_contains($pesan, 'Could not resolve host')
            || str_contains($pesan, 'cURL error 6')
            || str_contains($pesan, 'cURL error 7')) {
            return 'Tidak dapat terhubung ke layanan AI. Periksa koneksi internet.';
        }

        return 'Jawaban gagal dinilai. Coba nilai ulang.';
    }
}
