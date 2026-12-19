<?php

declare(strict_types=1);

namespace core\middlewares;

use core\Auth;
use core\Request;
use core\Response;

class RoleMiddleware
{
    /** @var array<int, string> */
    protected array $roles;

    public function __construct(string|array $roles)
    {
        $this->roles = is_array($roles) ? $roles : [$roles];
    }

    public function __invoke(Request $request, Response $response, callable $next)
    {
        $user = Auth::user();
        $userRole = $user->role ?? null;

        if (!$user || ($userRole !== null && !in_array((string)$userRole, $this->roles, true)) || $userRole === null) {
            $response->status(403);
            if ($request->isJson() || $request->isAjax()) {
                $response->json(['message' => 'Forbidden. Insufficient role permissions.']);
            }
            $response->send('403 | Forbidden.');
        }

        return $next();
    }
}
