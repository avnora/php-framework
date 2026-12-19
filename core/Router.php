<?php

declare(strict_types=1);

namespace core;

use Exception;
use Throwable;

/**
 * AvnoraPHP Framework Core - Router Class
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Any changes will be lost during framework updates.
 * For application logic, use controllers, routes, and views in the /app folder.
 * ---
 */
class Router
{
    public Request $request;
    public Response $response;
    protected array $routes = [];
    protected array $namedRoutes = [];
    protected ?string $lastRoutePath = null;
    protected array $globalMiddleware = [];
    protected array $groupPrefix = [];
    protected array $groupMiddleware = [];

    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;

        // Security Framework (10-Layer Hardened Headers)
        if (!headers_sent()) {
            @header_remove('X-Powered-By');
        }
        $this->response->header('X-Content-Type-Options', 'nosniff');
        $this->response->header('X-Frame-Options', 'DENY');
        $this->response->header('X-XSS-Protection', '1; mode=block');
        $this->response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->response->header('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $this->response->header('Cross-Origin-Opener-Policy', 'same-origin');
        $this->response->header('Cross-Origin-Resource-Policy', 'same-origin');
        $this->response->header('X-Permitted-Cross-Domain-Policies', 'none');
        $this->response->header('Content-Security-Policy', "default-src 'self' https:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:; font-src 'self' https: data:; connect-src 'self' https:;");
        
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $this->response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }
    }

    /**
     * Route Group (Scalability like Express/Laravel)
     */
    public function group(array $options, callable $callback): void
    {
        $oldPrefix = $this->groupPrefix;
        $oldMiddleware = $this->groupMiddleware;

        if (isset($options['prefix'])) {
            $this->groupPrefix[] = trim($options['prefix'], '/');
        }

        if (isset($options['middleware'])) {
            $mids = is_array($options['middleware']) ? $options['middleware'] : [$options['middleware']];
            $this->groupMiddleware = array_merge($this->groupMiddleware, $mids);
        }

        $callback($this);

        $this->groupPrefix = $oldPrefix;
        $this->groupMiddleware = $oldMiddleware;
    }

    public function use($middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    private function addRoute(string $method, string $path, array $callbacks): self
    {
        $prefix = implode('/', $this->groupPrefix);
        $fullPath = $prefix ? '/' . $prefix . '/' . trim($path, '/') : $path;
        $fullPath = rtrim($fullPath, '/') ?: '/';
        
        $allCallbacks = array_merge($this->groupMiddleware, $callbacks);
        $this->routes[$method][$fullPath] = $allCallbacks;
        $this->lastRoutePath = $fullPath;
        return $this;
    }

    public function name(string $name): self
    {
        if ($this->lastRoutePath !== null) {
            $this->namedRoutes[$name] = $this->lastRoutePath;
        }
        return $this;
    }

    public function route(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new Exception("Route named '$name' is not defined.");
        }
        $path = $this->namedRoutes[$name];
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', (string)$value, $path);
        }
        return $path;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function get(string $path, ...$callbacks): self { return $this->addRoute('get', $path, $callbacks); }
    public function post(string $path, ...$callbacks): self { return $this->addRoute('post', $path, $callbacks); }
    public function put(string $path, ...$callbacks): self { return $this->addRoute('put', $path, $callbacks); }
    public function patch(string $path, ...$callbacks): self { return $this->addRoute('patch', $path, $callbacks); }
    public function delete(string $path, ...$callbacks): self { return $this->addRoute('delete', $path, $callbacks); }
    public function options(string $path, ...$callbacks): self { return $this->addRoute('options', $path, $callbacks); }
    public function any(string $path, ...$callbacks): self
    {
        foreach (['get', 'post', 'put', 'patch', 'delete'] as $method) {
            $this->addRoute($method, $path, $callbacks);
        }
        return $this;
    }

    /**
     * Register PHP 8 #[Get], #[Post], #[Put], #[Patch], #[Delete] attributes on controller classes.
     *
     * @param array<int, class-string> $controllers
     */
    public function registerAttributes(array $controllers): void
    {
        foreach ($controllers as $controllerClass) {
            if (!class_exists($controllerClass)) {
                continue;
            }
            $ref = new \ReflectionClass($controllerClass);
            foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $attrs = $method->getAttributes(Attributes\Route::class, \ReflectionAttribute::IS_INSTANCEOF);
                foreach ($attrs as $attr) {
                    /** @var Attributes\Route $routeAttr */
                    $routeAttr = $attr->newInstance();
                    $callbacks = array_merge($routeAttr->middleware, [[$controllerClass, $method->getName()]]);
                    $this->addRoute(strtolower($routeAttr->method), $routeAttr->path, $callbacks);
                    if ($routeAttr->name !== null) {
                        $this->name($routeAttr->name);
                    }
                }
            }
        }
    }

    public function resolve()
    {
        $path = $this->request->getPath();
        $method = $this->request->getMethod();
        $callbacks = $this->routes[$method][$path] ?? false;

        // Dynamic Routes {id} - Enhanced Precision
        if ($callbacks === false) {
            foreach ($this->routes[$method] ?? [] as $route => $cb) {
                if (strpos($route, '{') === false) continue;
                
                $routeRegex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([a-zA-Z0-9-_]+)', $route);
                if (preg_match("@^" . $routeRegex . "$@", $path, $matches)) {
                    array_shift($matches);
                    $callbacks = $cb;
                    $this->request->setRouteParams($matches);
                    break;
                }
            }
        }

        if ($callbacks === false) {
            $this->response->status(404);
            return $this->renderView('_error', [
                'exception' => new \Exception("The page you are looking for does not exist.", 404)
            ]);
        }

        // --- Optimized Middleware Pipeline (Express Style) ---
        $middlewareStack = array_merge($this->globalMiddleware, $callbacks);
        $index = 0;

        $next = function () use (&$middlewareStack, &$index, &$next) {
            if ($index >= count($middlewareStack)) return null;

            $callback = $middlewareStack[$index++];
            
            if (is_array($callback)) {
                if (!class_exists($callback[0])) {
                    throw new \Exception("Controller class '{$callback[0]}' not found.", 500);
                }
                $controller = new $callback[0]();
                
                if (!method_exists($controller, $callback[1])) {
                    throw new \Exception("Action '{$callback[1]}' not found in controller '{$callback[0]}'.", 500);
                }
                
                Application::$app->controller = $controller;
                $controller->action = $callback[1];

                foreach ($controller->getMiddlewares() as $middleware) {
                    $middleware->execute();
                }

                return call_user_func_array([$controller, $callback[1]], array_merge([$this->request], $this->request->getRouteParams()));
            }

            if (is_string($callback)) return $this->renderView($callback);

            if (is_callable($callback)) {
                return $callback($this->request, $this->response, $next);
            }

            // Existing compatibility with legacy middleware classes
            if (is_object($callback) && method_exists($callback, 'execute')) {
                return $callback->execute() ?? $next();
            }

            return null;
        };

        return $next();
    }

    public function renderView($view, $params = [])
    {
        $layoutContent = $this->layoutContent($view);
        $viewContent = $this->renderOnlyView($view, $params);
        return str_replace('{{content}}', $viewContent, $layoutContent);
    }

    protected function layoutContent($view = null)
    {
        $layout = 'main';
        if ($view === '_error' || strpos($view, 'errors/') === 0) {
            $layout = 'auth';
        } elseif (Application::$app->controller) {
            $layout = Application::$app->controller->layout;
        }

        ob_start();
        $layoutFile = Application::$ROOT_DIR . "/resources/views/layouts/$layout.php";
        if (file_exists($layoutFile)) {
            include_once $layoutFile;
        } else {
            return "{{content}}";
        }
        return (string)ob_get_clean();
    }

    protected function renderOnlyView($view, $params)
    {
        foreach ($params as $key => $value) {
            $$key = $value;
        }
        ob_start();
        $viewFile = Application::$ROOT_DIR . "/resources/views/$view.php";
        
        if (file_exists($viewFile)) {
            include $viewFile;
            return (string)ob_get_clean();
        } 

        // Clear buffer if file missing
        ob_get_clean();

        // Fallback: Internal Framework Views
        if ($view === '_error') {
            return $this->defaultErrorPage($params['exception'] ?? new \Exception("An unknown error occurred", 500));
        }

        return "<div class='error-notice' style='color:#ef4444; border:1px solid #ef4444; padding:1rem; border-radius:0.5rem; margin:1rem; font-family:sans-serif;'>
                <strong>AvnoraPHP Developer Trace:</strong> View '<code>$view</code>' not found at <code>resources/views/$view.php</code>
                </div>";
    }

    private function defaultErrorPage(\Throwable $exception): string
    {
        return Debugger::render($exception);
    }
}
