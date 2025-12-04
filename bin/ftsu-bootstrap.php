<?php

(static function (): void {
    $paths = [
        dirname(__DIR__, 3) . "/autoload.php",
        dirname(__DIR__, 2) . "/vendor/autoload.php",
        dirname(__DIR__) . "/vendor/autoload.php",
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            $autoloadPath = $path;
            break;
        }
    }

    if (!isset($autoloadPath)) {
        fwrite(STDERR, "Could not locate autoload.php");
        exit(1);
    }

    if (!\defined('DS')) {
        \define('DS', DIRECTORY_SEPARATOR);
    }

    if (!\defined('BP')) {
        \define('BP', \dirname($autoloadPath, 2));
    }
    if (!defined('FTSU_BP')) {
        \define('FTSU_BP', \dirname($autoloadPath, 2));
    }
    if (!\defined('VENDOR_PATH')) {
        \define('VENDOR_PATH', BP . '/app/etc/vendor_path.php');
    }
    if (!\defined('FTSU_VENDOR_PATH')) {
        \define('FTSU_VENDOR_PATH', \dirname($autoloadPath));
    }
    if (!\defined('FTSU_AUTOLOAD_PATH')) {
        \define('FTSU_AUTOLOAD_PATH', $autoloadPath);
    }
    if (!\defined('FTSU_BIN_DIR')) {
        \define('FTSU_BIN_DIR', __DIR__);
    }

    require $autoloadPath;

    date_default_timezone_set('UTC');
    \Flyokai\Misc\ProfilerFacade::setEnabled(false);

})();

use function Amp\Internal\formatStacktrace;

function dumpDebugBacktrace(): void
{
    echo "\n".debugBacktrace()."\n\n";
}

function debugBacktrace(): string
{
    $trace = \debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS);
    \array_shift($trace);
    return formatStacktrace($trace);
}
