<?php
/**
 * AvnoraPHP Framework Core - Global Helpers
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Global helper functions for the AvnoraPHP framework.
 * ---
 */
use core\Application;
use core\Auth;

if (!function_exists('app')) {
    function app(): Application {
        return Application::$app;
    }
}

if (!function_exists('auth')) {
    function auth() {
        return Auth::class;
    }
}

if (!function_exists('session')) {
    function session() {
        return app()->session;
    }
}

if (!function_exists('db')) {
    function db() {
        return app()->db;
    }
}

if (!function_exists('mailer')) {
    function mailer() {
        return app()->mailer;
    }
}

if (!function_exists('view')) {
    function view($view, $params = []) {
        return app()->router->renderView($view, $params);
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        app()->response->redirect($url);
        exit;
    }
}

if (!function_exists('response')) {
    function response() {
        return app()->response;
    }
}

if (!function_exists('json')) {
    function json($data, $code = 200) {
        app()->response->setStatusCode($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('request')) {
    function request() {
        return app()->request;
    }
}

if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
        return $value;
    }
}

if (!function_exists('url')) {
    function url($path = '') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        return rtrim($protocol . $host, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset($path = '') {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        $token = session()->get('csrf_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            session()->set('csrf_token', $token);
        }
        return $token;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_token" value="' . $token . '">';
    }
}

if (!function_exists('errors')) {
    function errors(?string $field = null): array|string|null {
        $all = session()->getFlash('errors');
        if (!is_array($all)) {
            return $field === null ? [] : null;
        }
        if ($field === null) {
            return $all;
        }
        return $all[$field][0] ?? null;
    }
}

if (!function_exists('old')) {
    function old($key) {
        return app()->request->getBody()[$key] ?? '';
    }
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = []): string {
        return app()->router->route($name, $params);
    }
}

if (!function_exists('dump')) {
    function dump(mixed ...$vars): void {
        if (PHP_SAPI === 'cli') {
            foreach ($vars as $var) {
                var_dump($var);
            }
            return;
        }
        echo '<pre style="background:#16181A;color:#F3F5F6;border:1px solid #2B2E31;border-left:4px solid #9764E1;padding:1rem;margin:0.75rem;border-radius:8px;font-family:ui-monospace,Consolas,monospace;font-size:13px;overflow:auto;">';
        foreach ($vars as $var) {
            ob_start();
            var_dump($var);
            echo htmlspecialchars((string)ob_get_clean(), ENT_QUOTES, 'UTF-8');
        }
        echo '</pre>';
    }
}

if (!function_exists('dd')) {
    function dd(mixed ...$vars): never {
        dump(...$vars);
        exit(1);
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = [], ?string $locale = null): string {
        return \core\Lang::get($key, $replace, $locale);
    }
}
