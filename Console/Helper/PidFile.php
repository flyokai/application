<?php

namespace Flyokai\Application\Console\Helper;

trait PidFile
{
    protected function fileToPid(string $pidFile): int
    {
        if (!file_exists($pidFile)) {
            throw new \InvalidArgumentException("PID file not found");
        }
        $pid = intval(file_get_contents($pidFile));
        if ($pid <= 0) {
            throw new \InvalidArgumentException("Invalid PID file content");
        }
        return $pid;
    }
}
