<?php
//inclusions
require_once __DIR__ . '/logger/filelogger.php';
require_once __DIR__ . '/logger/loglevel.php';
require_once __DIR__ . '/logger/loggersingleton.php';
require_once __DIR__ . '/startup.php';

//functions
function checkStartup(): void {
    doStartupChecks();
}

function loadMain(string $filePath): void {
    if (file_exists($filePath)) {
        echo file_get_contents($filePath);
    } else {
        http_response_code(404);
        $logger->log(LogLevel::ERROR, "Main page not found error");
        echo "<h1>404 - Page Not Found</h1>";
    }
}

//startup code
$logFilePath = __DIR__ . '/logs/app.log';
$mainHtmlPath = __DIR__ . '/static/html/main.html';
$logger = LoggerSingleton::getInstance();

checkStartup();
loadMain($mainHtmlPath);