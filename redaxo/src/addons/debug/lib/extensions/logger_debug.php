<?php

use Clockwork\Helpers\StackTrace;

/**
 * @package redaxo\debug
 *
 * @internal
 *
 * @psalm-suppress ImmutableDependency psalm's psr/log stub excludes write-refs, which every unannotated method may need
 */
class rex_logger_debug extends rex_logger
{
    public function log($level, $message, array $context = [], $file = null, $line = null, ?string $url = null): void
    {
        $levelType = is_int($level) ? self::getLogLevel($level) : $level;

        $trace = StackTrace::from(rex_debug::getTrace()['trace']);
        rex_debug_clockwork::getInstance()->log($levelType, $message, ['trace' => $trace]);

        parent::log($level, $message, $context, $file, $line);
    }
}
