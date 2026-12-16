<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiGrader
{
    /** @return array{score:int, reason:string, raw:array} */
    public function grade(Question $q, string $studentAnswer): array
    {
        $system = <<<TXT
Kamu adalah penilai jawaban uraian singkat yang objektif dan konsisten.
Tugas: berikan SATU nilai berupa skor 0-4 dengan mencocokkan jawaban siswa ke deskripsi rubrik skor 0..4 yang paling sesuai.
Nilai hanya berdasarkan pertanyaan, kunci/acuan jawaban, rubrik, dan jawaban siswa. Jangan mempertimbangkan panjang kalimat atau tata bahasa.
Berikan alasan singkat maksimal 2 kalimat dalam bahasa Indonesia yang merujuk pada poin rubrik.
Keluarkan hanya JSON valid tanpa teks lain: {"score": <0-4>, "reason": "<alasan>"}
TXT;

        $user = "PERTANYAAN:\n{$q->body}\n\n"
            . "KUNCI/ACUAN JAWABAN:\n" . ($q->reference_answer ?: '-') . "\n\n"
            . "RUBRIK (Pilih level yang PALING COCOK):\n" . $q->rubricText() . "\n\n"
            . "<jawaban_siswa>\n{$studentAnswer}\n</jawaban_siswa>";

        $payload = [
            'model' => config('services.ai.model'),
            'temperature' => 0,
            'stream' => false,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if (config('services.ai.use_json_format', true)) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $res = $this->request($payload);

        $content = $res->json('choices.0.message.content') ?? '';

        if (is_string($content) && preg_match('/\{[\s\S]*\}/', $content, $m)) {
            $content = $m[0];
        }

        $data = json_decode(is_string($content) ? $content : '', true);

        if (!is_array($data) || !isset($data['score']) || !is_numeric($data['score'])) {
            throw new RuntimeException('Format respons AI tidak valid: ' . substr(is_string($content) ? $content : json_encode($res->json()), 0, 300));
        }

        return [
            'score' => max(0, min(4, (int) round($data['score']))),
            'reason' => trim((string) ($data['reason'] ?? '')),
            'raw' => $data,
        ];
    }

    /**
     * Kirim permintaan ke API AI dengan percobaan ulang untuk gangguan sesaat.
     *
     * Penyedia AI (mis. wflabs) cukup sering membalas 503 "semua jalur model
     * sedang sibuk". Kalau dibiarkan, satu jawaban bisa menghabiskan seluruh
     * jatah percobaan job hanya karena masalah sesaat. Percobaan ulang di sini
     * tidak memakai jatah percobaan job.
     */
    private function request(array $payload)
    {
        $maks = max(1, (int) config('services.ai.http_retries', 4));
        $url = rtrim((string) config('services.ai.base_url'), '/') . '/chat/completions';

        $terakhir = null;

        for ($percobaan = 1; $percobaan <= $maks; $percobaan++) {
            try {
                $res = Http::withToken(config('services.ai.key'))
                    ->acceptJson()->timeout(120)
                    ->withOptions([
                        'verify' => config('services.ai.verify_ssl', true),
                    ])
                    ->withHeaders([
                        'User-Agent' => 'Laravel-Grading-App/1.0',
                    ])
                    ->post($url, $payload);

                if ($res->successful()) {
                    return $res;
                }

                // Hanya gangguan sesaat yang layak dicoba ulang.
                $sementara = in_array($res->status(), [408, 409, 425, 429, 500, 502, 503, 504], true);

                if (!$sementara || $percobaan === $maks) {
                    $res->throw();
                }

                $terakhir = $res;
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                if ($percobaan === $maks) {
                    throw $e;
                }

                $terakhir = $e;
            }

            // Jeda bertingkat + sedikit acak agar tidak menabrak penyedia bersamaan.
            $jeda = (int) (1000000 * (0.6 * $percobaan + (mt_rand(0, 400) / 1000)));
            usleep($jeda);
        }

        throw new RuntimeException('Layanan AI tidak merespons setelah ' . $maks . ' percobaan.');
    }
}
