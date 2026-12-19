<?php

declare(strict_types=1);

namespace core;

use Throwable;

/**
 * AvnoraPHP Framework Core - Application Class
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * This file bootstraps the AvnoraPHP kernel.
 * ---
 */
class Application
{
    public static string $ROOT_DIR;
    public static Application $app;
    
    public Router $router;
    public Request $request;
    public Response $response;
    public Session $session;
    public Database $db;
    public Mailer $mailer;
    public ?Controller $controller = null;
    public ?object $user = null;
    public array $config;
    
    protected array $container = [];

    public function __construct(string $rootPath, array $config)
    {
        $this->config = $config;
        self::$ROOT_DIR = $rootPath;
        self::$app = $this;

        // Core Components
        $this->request = new Request();
        $this->response = new Response();
        $this->session = new Session();
        $this->db = new Database($config['db']);
        $this->mailer = new Mailer($config['mail'] ?? []);
        $this->router = new Router($this->request, $this->response);

        // Restore authenticated user if session exists
        $this->user = Auth::user();

        date_default_timezone_set($config['timezone'] ?? 'UTC');
    }

    /**
     * Service Container - Binding
     */
    public function bind(string $key, callable $resolver): void
    {
        $this->container[$key] = $resolver;
    }

    /**
     * Service Container - Singelton
     */
    public function singleton(string $key, callable $resolver): void
    {
        $this->container[$key] = function() use ($resolver) {
            static $instance;
            if ($instance === null) {
                $instance = $resolver($this);
            }
            return $instance;
        };
    }

    /**
     * Service Container - Resolution (with Reflection auto-wiring)
     */
    public function make(string $key)
    {
        if (isset($this->container[$key])) {
            return ($this->container[$key])($this);
        }

        if (class_exists($key)) {
            $reflector = new \ReflectionClass($key);
            if (!$reflector->isInstantiable()) {
                throw new \RuntimeException("Class '$key' is not instantiable.");
            }
            $constructor = $reflector->getConstructor();
            if ($constructor === null) {
                return new $key();
            }
            $dependencies = [];
            foreach ($constructor->getParameters() as $param) {
                $type = $param->getType();
                if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                    $dependencies[] = $this->make($type->getName());
                } elseif ($param->isDefaultValueAvailable()) {
                    $dependencies[] = $param->getDefaultValue();
                } else {
                    throw new \RuntimeException("Cannot resolve dependency '\${$param->getName()}' for '$key'.");
                }
            }
            return $reflector->newInstanceArgs($dependencies);
        }

        return null;
    }

    public static function isGuest(): bool
    {
        return Auth::isGuest();
    }

    public function login($user): bool
    {
        $this->user = $user;
        return Auth::login($user);
    }

    public function logout(): void
    {
        $this->user = null;
        Auth::logout();
    }

    /**
     * Reset per-request state for persistent worker runtimes (FrankenPHP / RoadRunner / Swoole).
     */
    public function resetRequestState(): void
    {
        $this->request = new Request();
        $this->response = new Response();
        $this->router->request = $this->request;
        $this->router->response = $this->response;
        $this->controller = null;
        $this->user = null;
        $this->db->resetQueryLog();
    }

    public function run(): void
    {
        // Check Maintenance Mode
        if (file_exists(self::$ROOT_DIR . '/storage/framework/down')) {
            $this->response->status(503);
            if ($this->request->isJson()) {
                echo json_encode(['message' => 'Service Unavailable (Maintenance Mode)']);
                return;
            }
            echo "<h1>Application is currently under maintenance.</h1><p>Please try again in a few minutes.</p>";
            return;
        }

        $start = microtime(true);

        try {
            $output = $this->router->resolve();
            if (Debugger::isDebug() && !headers_sent()) {
                $ms = round((microtime(true) - $start) * 1000, 2);
                $mem = round(memory_get_peak_usage(true) / 1048576, 2);
                header("X-Avnora-Time: {$ms}ms");
                header("X-Avnora-Memory: {$mem}MB");
            }
            echo $output;
        } catch (ValidationException $e) {
            $this->response->status(422);
            if ($this->request->isJson() || $this->request->isAjax()) {
                header('Content-Type: application/json');
                echo json_encode([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors,
                ]);
                return;
            }
            $this->session->setFlash('errors', $e->errors);
            $referer = $_SERVER['HTTP_REFERER'] ?? '/';
            $this->response->redirect($referer);
        } catch (Throwable $e) {
            Logger::error("Fatal Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
            
            $code = (int)$e->getCode();
            $statusCode = ($code >= 100 && $code < 600) ? $code : 500;
            
            $this->response->status($statusCode);
            if ($this->request->isJson() || $this->request->isAjax()) {
                header('Content-Type: application/json');
                $payload = ['message' => Debugger::isDebug() ? $e->getMessage() : 'Server Error', 'code' => $statusCode];
                if (Debugger::isDebug()) {
                    $payload['exception'] = get_class($e);
                    $payload['file'] = $e->getFile();
                    $payload['line'] = $e->getLine();
                }
                echo json_encode($payload);
                return;
            }

            if (Debugger::isDebug()) {
                echo Debugger::render($e);
                return;
            }

            echo $this->router->renderView('_error', [
                'exception' => $e
            ]);
        }
    }
}
