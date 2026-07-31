<?php

namespace App\Services\Nfce;

use App\Models\NfceImportLog;

class NfceImportLogger
{
    private NfceImportLog $log;

    private float $startTime;

    public function __construct(
        private readonly int $userId,
        private readonly string $url,
        private readonly string $token,
    ) {
        $this->startTime = microtime(true);
        $this->log = NfceImportLog::firstOrCreate(
            ['token' => $token],
            [
                'user_id' => $userId,
                'url' => $url,
                'status' => 'processing',
                'log_lines' => [],
            ],
        );
    }

    public static function start(int $userId, string $url, string $token): self
    {
        return new self($userId, $url, $token);
    }

    public function getLogId(): int
    {
        return $this->log->id;
    }

    public function info(string $message, array $context = []): self
    {
        return $this->addLine('info', $message, $context);
    }

    public function warning(string $message, array $context = []): self
    {
        return $this->addLine('warning', $message, $context);
    }

    public function error(string $message, array $context = []): self
    {
        return $this->addLine('error', $message, $context);
    }

    public function addLine(string $level, string $message, array $context = []): self
    {
        $lines = $this->log->log_lines ?? [];
        $lines[] = [
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'created_at' => now()->toIso8601String(),
        ];
        $this->log->log_lines = $lines;
        $this->log->save();
        return $this;
    }

    public function setResponseData(?array $data): self
    {
        $this->log->response_data = $data;
        $this->log->save();
        return $this;
    }

    public function finished(string $status = 'completed', ?string $errorMessage = null): void
    {
        $this->log->status = $status;
        $this->log->duration_ms = (int) round((microtime(true) - $this->startTime) * 1000);
        if ($errorMessage) {
            $this->log->error_message = $errorMessage;
        }
        $this->log->save();
    }
}
