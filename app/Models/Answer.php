<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $guarded = [];
    protected $casts = ['ai_raw' => 'array', 'graded_at' => 'datetime'];

    public function submission() { return $this->belongsTo(Submission::class); }
    public function question() { return $this->belongsTo(Question::class); }

    /**
     * Ringkasan pesan error yang aman ditampilkan ke guru.
     * Data lama bisa berisi stack trace panjang, jadi dipotong di baris pertama.
     */
    public function errorSummary(): ?string
    {
        $teks = trim((string) $this->error);

        if ($teks === '') return null;

        $baris = strtok($teks, "\n");
        $baris = trim(is_string($baris) ? $baris : $teks);

        // Buang jejak lokasi file di akhir pesan (" in C:\..." atau " in /var/...").
        $posisi = strpos($baris, ' in C:');
        if ($posisi === false) $posisi = strpos($baris, ' in /');
        if ($posisi !== false) $baris = trim(substr($baris, 0, $posisi));

        return \Illuminate\Support\Str::limit($baris, 140);
    }
}
