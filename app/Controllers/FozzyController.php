<?php
/**
 * FozzyController — Handles Gemini AI chat requests for Fozzy the HR Portal Mascot.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;

class FozzyController extends Controller
{
    private const MAX_WORDS = 25;

    /**
     * Real-life partner fallback messages when Fozzy is busy, napping, or unreachable.
     */
    private const PARTNER_BUSY_REPLIES = [
        "I'm super busy right now! ☕😅 Try again in a moment—you've got this! 💪✨",
        "Shh... I'm sleeping right now! 😴💤 Wake me up again in a minute, superstar! 🌟✨",
        "Just stepped out for coffee! ☕😄 Message me again shortly—keep shining bright! 💖✨",
        "My hands are full right now! 🙌😅 Ping me again soon, partner! 🚀💪",
    ];

    /**
     * Handle POST /api/fozzy/chat
     */
    public function chat(): void
    {
        if (!Csrf::validate()) {
            $this->json(['success' => false, 'error' => "Oops, I dozed off for a second! 😴🔄 Refresh the page and wake me up! ✨"], 419);
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $message = trim((string) ($payload['message'] ?? ''));
        if ($message === '') {
            $this->json(['success' => false, 'error' => "Say something first, partner! 😊💬 What are we tackling today?"], 422);
        }
        $message = mb_substr($message, 0, 500);

        $user = $this->auth();
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        $userName = trim((string) ($user['name'] ?? 'Friend'));
        $userRole = function_exists('activeRole') ? activeRole() : (string) ($user['role'] ?? 'employee');

        $apiKey = trim((string) ($_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?: ''));
        if ($apiKey === '') {
            $errMsg = "Shh... I'm still sleeping right now! 😴☕ Try again soon, superstar! ✨";
            $this->logChatExchange($userId, $userName, $userRole, $message, $errMsg, 'missing_api_key', true);
            $this->json(['success' => false, 'error' => $errMsg], 500);
        }

        $systemPrompt = "You are Fozzy, the cheerful, warm, motivating AI partner inside UFOSE HRM Portal. "
            . "You are chatting with {$userName}. "
            . "STRICT RULES: "
            . "1) Every reply MUST be 25 words or fewer (strict maximum: 25 words). "
            . "2) Include uplifting, motivating emojis in EVERY single message. "
            . "3) Talk like a supportive real-life partner—friendly, natural, energizing, and helpful. "
            . "4) Match the user's language naturally: if they write in Sinhala (සිංහල) or Singlish (Sri Lankan Romanized Sinhala such as 'kohomada', 'oyata kohomada', 'mokada karanne', 'ela', 'hari'), reply naturally in Sinhala or Singlish to match them; otherwise reply in English.";

        // Include recent conversation turns cleanly if sent
        $contents = [];
        $history = is_array($payload['history'] ?? null) ? array_slice($payload['history'], -6) : [];
        foreach ($history as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = ($turn['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role'  => $role,
                    'parts' => [['text' => mb_substr($text, 0, 500)]],
                ];
            }
        }
        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $message]],
        ];

        $requestBody = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature'     => 0.75,
                'maxOutputTokens' => 220,
            ],
        ];

        // Release PHP session lock before making external HTTPS call
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $result = $this->callGemini($apiKey, $requestBody);
        if (!$result['ok']) {
            $fallback = $result['error'] ?? $this->pickPartnerFallback();
            $this->logChatExchange($userId, $userName, $userRole, $message, $fallback, 'fallback', true);
            $this->json([
                'success' => false,
                'error'   => $fallback,
            ], 502);
        }

        $reply = $this->enforceReplyConstraints($result['text']);
        $this->logChatExchange($userId, $userName, $userRole, $message, $reply, (string) ($result['model'] ?? 'gemini'), false);
        $this->json([
            'success' => true,
            'reply'   => $reply,
        ]);
    }

    /**
     * Dispatch request to Gemini API using high-quota models from user's AI Studio tier.
     */
    private function callGemini(string $apiKey, array $baseBody): array
    {
        $models = [
            'gemini-3.5-flash-lite',
            'gemini-3.6-flash',
            'gemma-4-26b-a4b-it',
            'gemma-4-31b-it',
            'gemini-3.8-flash',
        ];

        $headers = [
            'Content-Type: application/json',
            'X-goog-api-key: ' . $apiKey,
            'Expect:',
        ];

        foreach ($models as $model) {
            $payload = $baseBody;
            if ($model === 'gemini-3.8-flash') {
                $payload['generationConfig']['thinkingConfig'] = ['thinkingLevel' => 'LOW'];
            }
            if (str_starts_with($model, 'gemma-')) {
                $sysText = $payload['system_instruction']['parts'][0]['text'] ?? '';
                unset($payload['system_instruction']);
                if ($sysText !== '' && isset($payload['contents'][0]['parts'][0]['text'])) {
                    $payload['contents'][0]['parts'][0]['text'] =
                        "Instructions: {$sysText}\n\n" . $payload['contents'][0]['parts'][0]['text'];
                }
            }
            $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);

            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $exec = $this->executeCurl($url, $headers, $jsonBody);

            if ($exec['response'] === false || $exec['curlErr'] !== '') {
                error_log("Fozzy Gemini cURL error ({$model}): " . $exec['curlErr']);
                continue;
            }

            $decoded = json_decode($exec['response'], true);
            if ($exec['httpCode'] >= 200 && $exec['httpCode'] < 300 && is_array($decoded)) {
                $parts = $decoded['candidates'][0]['content']['parts'] ?? [];
                $text = '';
                foreach ($parts as $part) {
                    if (empty($part['thought']) && isset($part['text'])) {
                        $text .= $part['text'];
                    }
                }
                $text = trim($text);
                if ($text !== '') {
                    return ['ok' => true, 'text' => $text, 'model' => $model];
                }
            }

            if (isset($decoded['error']['message'])) {
                error_log("Fozzy Gemini API error ({$model}, HTTP {$exec['httpCode']}): " . $decoded['error']['message']);
            }
        }

        return ['ok' => false, 'error' => $this->pickPartnerFallback()];
    }

    /**
     * Execute HTTPS POST via cURL, using native Windows CA store when available to avoid stale XAMPP CA bundles.
     */
    private function executeCurl(string $url, array $headers, string $jsonBody): array
    {
        $useNativeCa = (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA'));
        $attempt = $this->runCurlHandle($url, $headers, $jsonBody, $useNativeCa);

        // Retry with default CA bundle if CURLSSLOPT_NATIVE_CA is unsupported by this libcurl build
        if ($attempt['response'] === false && $useNativeCa && in_array($attempt['errno'], [4, 43], true)) {
            $attempt = $this->runCurlHandle($url, $headers, $jsonBody, false);
        }

        return $attempt;
    }

    private function runCurlHandle(string $url, array $headers, string $jsonBody, bool $nativeCa): array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        ];
        if ($nativeCa && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        $errno    = curl_errno($ch);
        curl_close($ch);

        return [
            'response' => $response,
            'httpCode' => $httpCode,
            'curlErr'  => $curlErr,
            'errno'    => $errno,
        ];
    }

    private function pickPartnerFallback(): string
    {
        $pool = self::PARTNER_BUSY_REPLIES;
        return $pool[array_rand($pool)];
    }

    /**
     * Restrict final output to 25 words max and guarantee motivating emoji presence.
     */
    private function enforceReplyConstraints(string $text): string
    {
        $clean = trim(str_replace(['**', '__', '`'], '', $text));
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        $words = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) > self::MAX_WORDS) {
            $words = array_slice($words, 0, self::MAX_WORDS);
            $clean = implode(' ', $words);
        }

        $hasEmoji = preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $clean) === 1;
        if (!$hasEmoji) {
            if (count($words) >= self::MAX_WORDS) {
                array_pop($words);
                $clean = implode(' ', $words);
            }
            $clean = rtrim($clean) . ' ✨💪';
        }

        return $clean;
    }

    /**
     * Persist every Fozzy user prompt & reply for confidential Admin review/model tuning.
     */
    private function logChatExchange(?int $userId, string $userName, string $userRole, string $userMessage, string $botReply, ?string $modelUsed, bool $isError): void
    {
        try {
            $db = Database::getInstance();
            if (empty($db->fetchAll("SHOW TABLES LIKE 'fozzy_chat_logs'"))) {
                $db->getConnection()->exec("
                    CREATE TABLE IF NOT EXISTS `fozzy_chat_logs` (
                      `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                      `user_id` INT UNSIGNED NULL,
                      `user_name` VARCHAR(120) NOT NULL,
                      `user_role` VARCHAR(40) NOT NULL DEFAULT 'employee',
                      `user_message` TEXT NOT NULL,
                      `bot_reply` TEXT NOT NULL,
                      `model_used` VARCHAR(80) NULL,
                      `is_error` TINYINT(1) NOT NULL DEFAULT 0,
                      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                      INDEX `idx_fcl_user` (`user_id`),
                      INDEX `idx_fcl_created` (`created_at`),
                      INDEX `idx_fcl_error` (`is_error`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ");
            }

            $db->insert('fozzy_chat_logs', [
                'user_id'      => $userId,
                'user_name'    => mb_substr($userName ?: 'Friend', 0, 120),
                'user_role'    => mb_substr($userRole ?: 'employee', 0, 40),
                'user_message' => $userMessage,
                'bot_reply'    => $botReply,
                'model_used'   => $modelUsed ? mb_substr($modelUsed, 0, 80) : null,
                'is_error'     => $isError ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('Fozzy chat logging error: ' . $e->getMessage());
        }
    }
}
