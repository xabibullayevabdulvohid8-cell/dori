<?php

declare(strict_types=1);

namespace DoriBot;

use CURLFile;
use RuntimeException;
use Throwable;

/**
 * Multi-provider Speech-to-Text service (Uzbekvoice.ai, OpenAI Whisper, Gemini Audio, plus local zero-key fallback).
 */
final class SpeechToTextService
{
    public function isConfigured(): bool
    {
        return $this->uzbekvoiceKey() !== ''
            || $this->openAiKey() !== ''
            || $this->geminiKey() !== ''
            || $this->hasLocalFallback();
    }

    /**
     * @return array{text: string, provider: string}
     */
    public function transcribe(string $audioPath, string $mimeType = 'audio/ogg', string $langHint = 'uz'): array
    {
        if (!is_file($audioPath) || filesize($audioPath) === 0) {
            throw new RuntimeException('Audio file is missing or empty');
        }

        $preferred = strtolower(Env::get('STT_PROVIDER', 'auto'));
        $chain = match ($preferred) {
            'uzbekvoice' => ['uzbekvoice', 'openai', 'gemini', 'local'],
            'openai' => ['openai', 'uzbekvoice', 'gemini', 'local'],
            'gemini' => ['gemini', 'uzbekvoice', 'openai', 'local'],
            'local' => ['local'],
            default => ['uzbekvoice', 'openai', 'gemini', 'local'],
        };

        $errors = [];
        foreach ($chain as $provider) {
            try {
                $text = match ($provider) {
                    'uzbekvoice' => $this->uzbekvoiceKey() !== '' ? $this->transcribeUzbekvoice($audioPath, $mimeType) : null,
                    'openai' => $this->openAiKey() !== '' ? $this->transcribeOpenAi($audioPath, $mimeType) : null,
                    'gemini' => $this->geminiKey() !== '' ? $this->transcribeGemini($audioPath, $mimeType) : null,
                    'local' => $this->hasLocalFallback() ? $this->transcribeLocal($audioPath, $langHint) : null,
                    default => null,
                };

                if ($text !== null && trim($text) !== '') {
                    return [
                        'text' => trim($text),
                        'provider' => $provider,
                    ];
                }
            } catch (Throwable $e) {
                $errors[] = $provider . ': ' . $e->getMessage();
            }
        }

        if ($errors !== []) {
            throw new RuntimeException('STT failed: ' . implode(' | ', $errors));
        }

        throw new RuntimeException('No STT provider available');
    }

    private function transcribeLocal(string $audioPath, string $langHint = 'uz'): string
    {
        $pythonBin = $this->findPythonBinary();
        $helper = __DIR__ . DIRECTORY_SEPARATOR . 'stt_helper.py';
        if ($pythonBin === null || !is_file($helper)) {
            throw new RuntimeException('Local STT helper not found');
        }

        $lang = in_array($langHint, ['uz', 'ru', 'en'], true) ? $langHint : 'uz';
        $cmd = [$pythonBin, $helper, $audioPath, $lang];
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            throw new RuntimeException('Failed to start local STT process');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = '';
        $stderr = '';
        $exitCode = -1;
        $timedOut = false;
        $deadline = microtime(true) + 15.0; // Hard 15s cap so STT can never freeze bot.php
        while (true) {
            $status = proc_get_status($proc);
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            if (!$status['running']) {
                $exitCode = (int) $status['exitcode'];
                break;
            }
            if (microtime(true) >= $deadline) {
                $timedOut = true;
                @proc_terminate($proc);
                break;
            }
            usleep(50000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        $closedCode = proc_close($proc);
        if ($exitCode < 0 && !$timedOut) {
            $exitCode = $closedCode;
        }
        if ($timedOut) {
            throw new RuntimeException('Local STT timed out after 15s');
        }

        if ($exitCode !== 0) {
            throw new RuntimeException('Local STT error (' . $exitCode . '): ' . trim($stderr));
        }

        $decoded = json_decode(trim($stdout), true);
        if (is_array($decoded)) {
            $alts = is_array($decoded['alternatives'] ?? null) ? $decoded['alternatives'] : [];
            $primary = trim((string) ($decoded['text'] ?? ($alts[0] ?? '')));
            // If primary guess has no known medicine name, prefer an alternative hypothesis that matches a real medicine!
            if ($primary !== '' && $alts !== [] && class_exists(MedicineDictionary::class) && !MedicineDictionary::hasKnownMedicine($primary)) {
                foreach ($alts as $alt) {
                    $altStr = trim((string) $alt);
                    if ($altStr !== '' && MedicineDictionary::hasKnownMedicine($altStr)) {
                        return $altStr;
                    }
                }
            }
            if ($primary !== '') {
                return $primary;
            }
        }

        $text = trim($stdout);
        if ($text === '') {
            throw new RuntimeException('Empty local STT transcript');
        }

        return $text;
    }

    private function hasLocalFallback(): bool
    {
        return $this->findPythonBinary() !== null && is_file(__DIR__ . DIRECTORY_SEPARATOR . 'stt_helper.py');
    }

    private function findPythonBinary(): ?string
    {
        $envPy = trim(Env::get('PYTHON_BIN', ''));
        if ($envPy !== '' && is_file($envPy)) {
            return $envPy;
        }

        $candidates = [
            'C:\\Users\\Abdulvohid\\AppData\\Local\\Programs\\Python\\Python314\\python.exe',
            'C:\\Python314\\python.exe',
            'C:\\Python313\\python.exe',
            'C:\\Python312\\python.exe',
            '/opt/venv/bin/python',
            '/usr/bin/python3',
            '/usr/local/bin/python3',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function transcribeUzbekvoice(string $audioPath, string $mimeType): string
    {
        $postFields = [
            'file' => new CURLFile($audioPath, $mimeType, basename($audioPath)),
            'model' => Env::get('UZBEKVOICE_MODEL', 'general'),
            'language' => Env::get('UZBEKVOICE_LANGUAGE', 'uz-ru'),
            'blocking' => 'true',
            'return_offsets' => 'false',
            'run_diarization' => 'false',
        ];

        $decoded = $this->curlRequest(
            'https://uzbekvoice.ai/api/v1/stt',
            ['Authorization: ' . $this->uzbekvoiceKey()],
            $postFields
        );

        $text = (string) ($decoded['result']['text'] ?? $decoded['text'] ?? '');
        if ($text === '') {
            throw new RuntimeException('Empty transcription returned by Uzbekvoice.ai');
        }

        return $text;
    }

    private function transcribeOpenAi(string $audioPath, string $mimeType): string
    {
        $postFields = [
            'file' => new CURLFile($audioPath, $mimeType, basename($audioPath)),
            'model' => Env::get('OPENAI_STT_MODEL', 'whisper-1'),
        ];

        $decoded = $this->curlRequest(
            'https://api.openai.com/v1/audio/transcriptions',
            ['Authorization: Bearer ' . $this->openAiKey()],
            $postFields
        );

        return (string) ($decoded['text'] ?? '');
    }

    private function transcribeGemini(string $audioPath, string $mimeType): string
    {
        $raw = file_get_contents($audioPath);
        if ($raw === false) {
            throw new RuntimeException('Unable to read audio file for Gemini');
        }

        $model = Env::get('GEMINI_MODEL', 'gemini-2.5-flash');
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($this->geminiKey())
        );

        $body = json_encode([
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => 'Transcribe this voice message verbatim in the exact spoken language (Uzbek Latin script if Uzbek, Cyrillic if Russian). Return only the transcript text, with no extra commentary.',
                        ],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => base64_encode($raw),
                            ],
                        ],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $decoded = $this->curlRequest(
            $url,
            ['Content-Type: application/json; charset=utf-8'],
            (string) $body
        );

        return (string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '');
    }

    /**
     * @param array<int, string> $headers
     * @param array<string, mixed>|string $postFields
     * @return array<string, mixed>
     */
    private function curlRequest(string $url, array $headers, array|string $postFields): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $errno !== 0) {
            throw new RuntimeException('cURL error: ' . $error);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON (' . $httpCode . '): ' . substr((string) $raw, 0, 200));
        }

        if ($httpCode >= 400) {
            $msg = (string) ($decoded['error']['message'] ?? $decoded['detail'] ?? $decoded['message'] ?? ('HTTP ' . $httpCode));
            throw new RuntimeException($msg);
        }

        return $decoded;
    }

    private function uzbekvoiceKey(): string
    {
        return trim(Env::get('UZBEKVOICE_API_KEY', ''));
    }

    private function openAiKey(): string
    {
        return trim(Env::get('OPENAI_API_KEY', ''));
    }

    private function geminiKey(): string
    {
        return trim(Env::get('GEMINI_API_KEY', ''));
    }
}
