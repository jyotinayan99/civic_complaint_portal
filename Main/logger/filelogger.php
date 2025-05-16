<?php
require_once 'LoggerInterface.php';
require_once 'LogLevel.php';

class FileLogger implements LoggerInterface {
    private string $logFile;
    private string $minLevel;

    private array $levelPriority = [
        LogLevel::DEBUG => 1,
        LogLevel::INFO => 2,
        LogLevel::ERROR => 3,
    ];

    public function __construct(string $logFile, string $minLevel = LogLevel::DEBUG) {
        $this->logFile = $logFile;
        $this->minLevel = $minLevel;
        $this->ensureLogDirExists();
    }

    private function ensureLogDirExists(): void {
        $dir = dirname($this->logFile);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
    }

    public function log(string $level, string $message): void {
        if ($this->shouldLog($level)) {
            $time = date('Y-m-d H:i:s');
            $entry = "[$time] [$level] $message" . PHP_EOL;
            file_put_contents($this->logFile, $entry, FILE_APPEND);
        }
    }

    private function shouldLog(string $level): bool {
        return $this->levelPriority[$level] >= $this->levelPriority[$this->minLevel];
    }

    public function info(string $message): void {
        $this->log(LogLevel::INFO, $message);
    }

    public function error(string $message): void {
        $this->log(LogLevel::ERROR, $message);
    }

    public function debug(string $message): void {
        $this->log(LogLevel::DEBUG, $message);
    }
}
