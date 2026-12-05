<?php

namespace Controllers\API;

class DebugLog
{
    private array $input = [];

    public function __construct()
    {
        $this->requireDebugKey();
        $this->input = $this->getInput();
    }

    public function write(): void
    {
        $entry = [
            'time' => gmdate('c'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'headers' => $this->redact($this->headers()),
            'payload' => $this->redact($this->input),
        ];

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($line === false || false === @file_put_contents($this->logPath(), $line . PHP_EOL, FILE_APPEND | LOCK_EX)) {
            \System\Response::showJSONError('debug log write failed', 500);
        }

        \System\Response::okJSON(['written' => true]);
    }

    public function read(): void
    {
        $limit = max(1, min(500, (int)($this->input['limit'] ?? 100)));
        $path = $this->logPath();
        $lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES) : [];
        $lines = array_slice((array)$lines, -$limit);

        \System\Response::okJSON([
            'path' => 'logs/api-debug.log',
            'lines' => $lines,
            'count' => count($lines),
        ]);
    }

    public function clear(): void
    {
        $path = $this->logPath();
        if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0775, true)) {
            \System\Response::showJSONError('debug log directory is not writable', 500);
        }
        if (false === @file_put_contents($path, '', LOCK_EX)) {
            \System\Response::showJSONError('debug log clear failed', 500);
        }

        \System\Response::okJSON(['cleared' => true]);
    }

    private function requireDebugKey(): void
    {
        $configured = trim((string)($_ENV['API_DEBUG_KEY'] ?? $_ENV['DEBUG_LOG_API_KEY'] ?? ''));
        $headers = array_change_key_case($this->headers(), CASE_LOWER);
        $provided = trim((string)($headers['x-debug-key'] ?? $headers['debug-key'] ?? $headers['auth-key'] ?? ''));

        if ($configured === '' || $provided === '' || !hash_equals($configured, $provided)) {
            \System\Response::showJSONError('invalid debug key', 403);
        }
    }

    private function getInput(): array
    {
        $input = [];
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $input = $json;
            }
        }
        if (!empty($_GET)) {
            $input = array_merge($input, $_GET);
        }
        if (!empty($_POST)) {
            $input = array_merge($input, $_POST);
        }

        return $input;
    }

    private function headers(): array
    {
        return is_array(\System\Core::$headers) ? \System\Core::$headers : [];
    }

    private function logPath(): string
    {
        return PATH . '/logs/api-debug.log';
    }

    private function redact($value)
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                $result[$key] = $this->isSecretKey((string)$key) ? '[redacted]' : $this->redact($item);
            }
            return $result;
        }

        if (!is_string($value)) {
            return $value;
        }

        return preg_replace([
            '/"((?:auth[-_ ]?key|token|password|passwd|secret|api[_-]?key))"\s*:\s*"[^"]*"/iu',
            '/(Auth-Key\s*:\s*)[^\s,;]+/iu',
            '/((?:token|password|passwd|secret|api[_-]?key)\s*[=:]\s*)[^\s,;&]+/iu',
            '/(Bearer\s+)[A-Za-z0-9._~+\-\/]+=*/u',
        ], ['"$1":"[redacted]"', '$1[redacted]', '$1[redacted]', '$1[redacted]'], $value);
    }

    private function isSecretKey(string $key): bool
    {
        return preg_match('/auth[-_ ]?key|authorization|cookie|token|password|passwd|secret|api[-_ ]?key/i', $key) === 1;
    }
}
