<?php

namespace App\Services;

use App\Support\AiError;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pengecek kondisi penyedia AI.
 *
 * Hasilnya disimpan sebentar di cache supaya pengecekan tidak membanjiri
 * penyedia AI (apalagi saat halaman dibuka berkali-kali atau di-refresh otomatis).
 */
class AiStatusChecker
{
    public function check(bool $fresh = false): array
    {
        $kunci = 'ai-status';

        if (!$fresh && Cache::has($kunci)) {
            return Cache::get($kunci);
        }

        $hasil = $this->probe();

        Cache::put($kunci, $hasil, now()->addSeconds(
            max(10, (int) config('services.ai.status_cache_seconds', 60))
        ));

        return $hasil;
    }

    private function probe(): array
    {
        $mulai = microtime(true);
        $url = rtrim((string) config('services.ai.base_url'), '/') . '/chat/completions';

        try {
            $res = Http::withToken(config('services.ai.key'))
                ->acceptJson()->connectTimeout(8)->timeout(20)
                ->withOptions([
                    'verify' => config('services.ai.verify_ssl', true),
                ])
                ->withHeaders([
                    'User-Agent' => 'Laravel-Grading-App/1.0',
                ])
                ->post($url, [
                    'model' => config('services.ai.model'),
                    'max_tokens' => 1,
                    'temperature' => 0,
                    'stream' => false,
                    'messages' => [
                        ['role' => 'user', 'content' => 'ping'],
                    ],
                ]);

            $latensi = $this->latensi($mulai);

            if ($res->successful()) {
                return [
                    'ok' => true,
                    'code' => $res->status(),
                    'message' => 'Layanan AI sedang normal.',
                    'latency_ms' => $latensi,
                    'checked_at' => now()->format('H:i:s'),
                ];
            }

            return [
                'ok' => false,
                'code' => $res->status(),
                'message' => AiError::dariKode($res->status()),
                'latency_ms' => $latensi,
                'checked_at' => now()->format('H:i:s'),
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'code' => 0,
                'message' => AiError::dariPesan($e->getMessage()),
                'latency_ms' => $this->latensi($mulai),
                'checked_at' => now()->format('H:i:s'),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'code' => 0,
                'message' => AiError::dariPesan($e->getMessage()),
                'latency_ms' => $this->latensi($mulai),
                'checked_at' => now()->format('H:i:s'),
            ];
        }
    }

    private function latensi(float $mulai): int
    {
        return (int) round((microtime(true) - $mulai) * 1000);
    }
}
