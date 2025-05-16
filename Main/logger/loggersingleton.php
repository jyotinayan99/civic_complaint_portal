<?php

require_once __DIR__ . '/../logger/filelogger.php';
require_once __DIR__ . '/../logger/loglevel.php';

class LoggerSingleton {
    private static ?LoggerInterface $instance = null;

    public static function getInstance(?string $logFilePath = null, string $logLevel = LogLevel::DEBUG): LoggerInterface {
        if (self::$instance === null) {
            $logFilePath = $logFilePath ?? __DIR__ . '/../logs/app.log';
            self::$instance = new FileLogger($logFilePath, $logLevel);
        }
        return self::$instance;
    }

    public static function setInstance(LoggerInterface $logger): void {
        self::$instance = $logger;
    }
}
