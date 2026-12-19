<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Server-Sent Events (SSE) Real-Time Streaming
 */
class Sse
{
    public static function formatEvent(string $event, mixed $data, ?string $id = null): string
    {
        $payload = is_string($data) ? $data : (string)json_encode($data);
        $out = '';
        if ($id !== null) {
            $out .= "id: {$id}\n";
        }
        $out .= "event: {$event}\n";
        foreach (explode("\n", $payload) as $line) {
            $out .= "data: {$line}\n";
        }
        return $out . "\n";
    }

    public static function stream(callable $producer): never
    {
        if (!headers_sent()) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no');
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        $emit = function (string $event, mixed $data, ?string $id = null): void {
            echo self::formatEvent($event, $data, $id);
            @flush();
        };

        $producer($emit);
        exit;
    }
}
