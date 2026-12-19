<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - OpenAPI 3.0 Spec Generator
 */
class OpenApi
{
    public static function generate(?Router $router = null, ?string $title = null, string $version = '1.0.0'): array
    {
        $router ??= Application::$app->router;
        $title ??= (string)(Application::$app->config['app_name'] ?? 'AvnoraPHP API');

        $paths = [];
        foreach ($router->getRoutes() as $method => $routes) {
            foreach ($routes as $path => $callbacks) {
                $openApiPath = $path;
                $parameters = [];
                if (preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $path, $matches)) {
                    foreach ($matches[1] as $param) {
                        $parameters[] = [
                            'name' => $param,
                            'in' => 'path',
                            'required' => true,
                            'schema' => ['type' => 'string'],
                        ];
                    }
                }

                $operation = [
                    'summary' => strtoupper($method) . ' ' . $path,
                    'responses' => [
                        '200' => ['description' => 'Successful response'],
                    ],
                ];
                if (!empty($parameters)) {
                    $operation['parameters'] = $parameters;
                }

                $paths[$openApiPath][strtolower($method)] = $operation;
            }
        }

        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => $title,
                'version' => $version,
            ],
            'paths' => $paths,
        ];
    }

    public static function toJson(?Router $router = null): string
    {
        return (string)json_encode(self::generate($router), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public static function renderUi(?Router $router = null): string
    {
        $spec = self::generate($router);
        $title = htmlspecialchars((string)($spec['info']['title'] ?? 'AvnoraPHP API'), ENT_QUOTES, 'UTF-8');
        $rows = '';

        foreach ($spec['paths'] as $path => $methods) {
            foreach ($methods as $method => $op) {
                $m = strtoupper($method);
                $p = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
                $s = htmlspecialchars((string)($op['summary'] ?? ''), ENT_QUOTES, 'UTF-8');
                $rows .= "<div class=\"ep\"><span class=\"m m-{$method}\">{$m}</span><code>{$p}</code><span class=\"sum\">{$s}</span></div>";
            }
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>{$title} — API Docs</title>
<style>
  body{margin:0;background:#0B0D0E;color:#F3F5F6;font-family:Inter,system-ui,sans-serif;padding:2.5rem 1.5rem;}
  .wrap{max-width:900px;margin:0 auto;}
  h1{margin:0 0 0.4rem;font-size:1.75rem;}
  p{color:#B3B8BC;margin:0 0 1.75rem;}
  .ep{display:flex;align-items:center;gap:1rem;background:#16181A;border:1px solid #2B2E31;border-radius:10px;padding:0.85rem 1.1rem;margin-bottom:0.65rem;}
  .m{font-family:ui-monospace,Consolas,monospace;font-size:0.75rem;font-weight:700;padding:0.25rem 0.55rem;border-radius:6px;background:rgba(151,100,225,0.18);color:#C9ACFE;min-width:60px;text-align:center;}
  code{font-family:ui-monospace,Consolas,monospace;font-size:0.9rem;color:#F3F5F6;}
  .sum{margin-left:auto;color:#92989D;font-size:0.82rem;}
</style>
</head>
<body>
  <div class="wrap">
    <h1>{$title} — OpenAPI 3.0</h1>
    <p>Auto-generated from registered AvnoraPHP routes. <a href="/docs/openapi.json" style="color:#C9ACFE;">Download openapi.json</a></p>
    {$rows}
  </div>
</body>
</html>
HTML;
    }
}
