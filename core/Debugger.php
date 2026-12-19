<?php

declare(strict_types=1);

namespace core;

use Throwable;

/**
 * AvnoraPHP Framework Core - Interactive Developer Debugger
 * Renders a code-frame + stack trace + request inspector when APP_DEBUG=true,
 * and a safe, branded error page in production.
 */
class Debugger
{
    public static function isDebug(): bool
    {
        $val = env('APP_DEBUG', false);
        return in_array(strtolower((string)$val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function render(Throwable $e): string
    {
        $code = (int)$e->getCode();
        if ($code < 100 || $code > 599) {
            $code = 500;
        }

        if (!self::isDebug()) {
            return self::renderProduction($code, $e->getMessage());
        }

        $class = htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $file = $e->getFile();
        $line = $e->getLine();
        $relFile = htmlspecialchars(str_replace(Application::$ROOT_DIR . DIRECTORY_SEPARATOR, '', $file), ENT_QUOTES, 'UTF-8');

        $codeFrame = self::renderCodeFrame($file, $line);
        $traceHtml = self::renderTrace($e);

        $method = htmlspecialchars(strtoupper(Application::$app->request->getMethod()), ENT_QUOTES, 'UTF-8');
        $path = htmlspecialchars(Application::$app->request->getPath(), ENT_QUOTES, 'UTF-8');
        $phpVer = PHP_VERSION;
        $mem = round(memory_get_peak_usage(true) / 1048576, 2) . ' MB';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$code} | {$class}</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: #0B0D0E; color: #F3F5F6; font-family: "Inter", system-ui, sans-serif; line-height: 1.55; padding: 2rem 1.25rem; }
  .wrap { max-width: 1080px; margin: 0 auto; display: flex; flex-direction: column; gap: 1.25rem; }
  .top { background: #16181A; border: 1px solid #2B2E31; border-left: 4px solid #9764E1; border-radius: 12px; padding: 1.5rem 1.75rem; }
  .meta { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.75rem; font-size: 0.82rem; }
  .badge { background: rgba(151,100,225,0.16); color: #C9ACFE; border: 1px solid rgba(151,100,225,0.35); padding: 0.2rem 0.6rem; border-radius: 6px; font-family: ui-monospace, Consolas, monospace; font-weight: 600; }
  .code-pill { background: rgba(239,68,68,0.16); color: #FCA5A5; border: 1px solid rgba(239,68,68,0.35); padding: 0.2rem 0.6rem; border-radius: 6px; font-family: ui-monospace, Consolas, monospace; font-weight: 700; }
  h1 { font-size: 1.45rem; font-weight: 600; color: #FFFFFF; word-break: break-word; }
  .loc { margin-top: 0.65rem; font-family: ui-monospace, Consolas, monospace; font-size: 0.85rem; color: #B3B8BC; }
  .card { background: #16181A; border: 1px solid #2B2E31; border-radius: 12px; overflow: hidden; }
  .card-head { padding: 0.75rem 1.25rem; background: #1F2224; border-bottom: 1px solid #2B2E31; font-size: 0.82rem; font-weight: 600; color: #B3B8BC; text-transform: uppercase; letter-spacing: 0.06em; display: flex; justify-content: space-between; }
  .frame { font-family: ui-monospace, Consolas, monospace; font-size: 0.85rem; overflow-x: auto; padding: 0.5rem 0; }
  .line { display: flex; padding: 0.15rem 1.25rem; white-space: pre; }
  .line.err { background: rgba(151,100,225,0.20); border-left: 3px solid #9764E1; }
  .ln { width: 3.5rem; color: #70757A; user-select: none; flex-shrink: 0; }
  .line.err .ln { color: #C9ACFE; font-weight: 700; }
  .trace-item { padding: 0.75rem 1.25rem; border-bottom: 1px solid #2B2E31; font-family: ui-monospace, Consolas, monospace; font-size: 0.83rem; }
  .trace-item:last-child { border-bottom: none; }
  .trace-fn { color: #C9ACFE; font-weight: 600; }
  .trace-loc { color: #92989D; margin-top: 0.2rem; }
  .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; padding: 1.15rem 1.25rem; font-size: 0.85rem; }
  .kv-k { color: #92989D; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
  .kv-v { color: #F3F5F6; font-family: ui-monospace, Consolas, monospace; margin-top: 0.2rem; }
</style>
</head>
<body>
  <div class="wrap">
    <div class="top">
      <div class="meta">
        <span class="code-pill">HTTP {$code}</span>
        <span class="badge">{$class}</span>
        <span style="color:#92989D;">AvnoraPHP Debugger</span>
      </div>
      <h1>{$message}</h1>
      <div class="loc">at {$relFile}:{$line}</div>
    </div>

    <div class="card">
      <div class="card-head"><span>Code Frame</span><span>{$relFile}:{$line}</span></div>
      <div class="frame">{$codeFrame}</div>
    </div>

    <div class="card">
      <div class="card-head"><span>Request &amp; Runtime</span><span>PHP {$phpVer}</span></div>
      <div class="grid">
        <div><div class="kv-k">Method</div><div class="kv-v">{$method}</div></div>
        <div><div class="kv-k">Path</div><div class="kv-v">{$path}</div></div>
        <div><div class="kv-k">Peak Memory</div><div class="kv-v">{$mem}</div></div>
        <div><div class="kv-k">Environment</div><div class="kv-v">local / debug</div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><span>Stack Trace</span><span>Top Frames</span></div>
      <div>{$traceHtml}</div>
    </div>
  </div>
</body>
</html>
HTML;
    }

    private static function renderCodeFrame(string $file, int $errorLine, int $radius = 7): string
    {
        if (!is_file($file) || !is_readable($file)) {
            return '<div class="line"><span class="ln">-</span><span>Source file unavailable.</span></div>';
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
        $start = max(1, $errorLine - $radius);
        $end = min(count($lines), $errorLine + $radius);
        $out = '';

        for ($i = $start; $i <= $end; $i++) {
            $cls = $i === $errorLine ? 'line err' : 'line';
            $code = htmlspecialchars($lines[$i - 1] ?? '', ENT_QUOTES, 'UTF-8');
            $out .= "<div class=\"{$cls}\"><span class=\"ln\">{$i}</span><span>{$code}</span></div>";
        }

        return $out;
    }

    private static function renderTrace(Throwable $e): string
    {
        $frames = array_slice($e->getTrace(), 0, 12);
        if (empty($frames)) {
            return '<div class="trace-item"><div class="trace-loc">No stack frames available.</div></div>';
        }

        $html = '';
        foreach ($frames as $idx => $frame) {
            $fn = ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '{closure}') . '()';
            $fnEsc = htmlspecialchars($fn, ENT_QUOTES, 'UTF-8');
            $f = $frame['file'] ?? '[internal]';
            $f = str_replace(Application::$ROOT_DIR . DIRECTORY_SEPARATOR, '', $f);
            $l = $frame['line'] ?? 0;
            $locEsc = htmlspecialchars("{$f}:{$l}", ENT_QUOTES, 'UTF-8');
            $html .= "<div class=\"trace-item\"><div class=\"trace-fn\">#{$idx} {$fnEsc}</div><div class=\"trace-loc\">{$locEsc}</div></div>";
        }

        return $html;
    }

    private static function renderProduction(int $code, string $message): string
    {
        $safeMsg = $code === 404 ? 'The page you are looking for does not exist.' : 'An unexpected server error occurred.';
        return <<<HTML
        <div style="min-height:70vh;display:flex;align-items:center;justify-content:center;padding:2rem;">
            <div style="background:#16181A;border:1px solid #2B2E31;border-radius:14px;padding:2.5rem 3rem;max-width:560px;text-align:center;">
                <div style="font-size:4rem;font-weight:700;color:#9764E1;line-height:1;margin-bottom:0.75rem;">{$code}</div>
                <h1 style="font-size:1.5rem;color:#F3F5F6;margin-bottom:0.6rem;">System Notice</h1>
                <p style="color:#B3B8BC;margin-bottom:1.75rem;">{$safeMsg}</p>
                <a href="/" style="background:#9764E1;color:#101214;padding:0.65rem 1.4rem;border-radius:8px;text-decoration:none;font-weight:600;">Return Home</a>
            </div>
        </div>
HTML;
    }
}
