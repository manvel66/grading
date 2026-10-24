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
            'model' => config('services.openai.model'),
            'temperature' => 0,
            'stream' => false,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if (config('services.openai.use_json_format', true)) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $res = Http::withToken(config('services.openai.key'))
            ->acceptJson()->timeout(120)
            ->withOptions([
                'verify' => config('services.openai.verify_ssl', true),
            ])
            ->withHeaders([
                'User-Agent' => 'Laravel-Grading-App/1.0',
            ])
            ->post(rtrim(config('services.openai.base_url'), '/') . '/chat/completions', $payload)
            ->throw();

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
}
