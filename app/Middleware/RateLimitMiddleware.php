<?php
/**
 * Rate Limit Middleware — prevents brute force on login/invite endpoints.
 * Simple session/file-based limiter: 5 attempts per minute per IP.
 */

namespace App\Middleware;

class RateLimitMiddleware
{
    private int $maxAttempts = 5;
    private int $decaySeconds = 60;

    public function handle(array $params = []): void
    {
        // Only rate-limit POST requests
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $ip = getClientIp();
        $key = 'rate_limit_' . md5($ip . '_' . $_SERVER['REQUEST_URI']);
        $storageDir = dirname(__DIR__, 2) . '/storage/logs/rate_limits';

        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        $file = $storageDir . '/' . $key . '.json';

        $data = ['attempts' => 0, 'reset_at' => time() + $this->decaySeconds];

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true) ?: $data;
        }

        // Reset if decay period has passed
        if (time() > ($data['reset_at'] ?? 0)) {
            $data = ['attempts' => 0, 'reset_at' => time() + $this->decaySeconds];
        }

        $data['attempts']++;
        file_put_contents($file, json_encode($data));

        if ($data['attempts'] > $this->maxAttempts) {
            http_response_code(429);
            echo json_encode([
                'error' => 'Too many attempts. Please try again in ' . ($data['reset_at'] - time()) . ' seconds.'
            ]);
            exit;
        }
    }
}
