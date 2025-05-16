<?php
require_once 'FileLogger.php';

class Logger {
    private static ?LoggerInterface $instance = null;

    public static function init(LoggerInterface $logger): void {
        self::$instance = $logger;
    }

    public static function info(string $message): void {
        self::getInstance()->info($message);
    }

    public static function error(string $message): void {
        self::getInstance()->error($message);
    }

    public static function debug(string $message): void {
        self::getInstance()->debug($message);
    }

    private static function getInstance(): LoggerInterface {
        if (self::$instance === null) {
            self::$instance = new FileLogger(__DIR__ . '/logs/app.log');
        }
        return self::$instance;
    }
}
