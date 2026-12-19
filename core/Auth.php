<?php

declare(strict_types=1);

namespace core;

use app\models\User;

/**
 * AvnoraPHP Framework Core - Authentication Service
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Handles user login, logout, and session state.
 * ---
 */
class Auth
{
    private static ?User $user = null;

    public static function attempt(string $email, string $password): bool
    {
        $user = User::findOne(['email' => $email]);
        if (!$user) {
            return false;
        }

        if (password_verify($password, $user->password)) {
            if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
                $user->password = password_hash($password, PASSWORD_DEFAULT);
                $user->save();
            }
            return self::login($user);
        }

        return false;
    }

    public static function login(User $user): bool
    {
        Application::$app->session->regenerate();
        self::$user = $user;
        Application::$app->session->set('user', $user->id);
        return true;
    }

    public static function logout(): void
    {
        self::$user = null;
        Application::$app->session->remove('user');
        Application::$app->session->regenerate();
    }

    public static function isGuest(): bool
    {
        return !self::user();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int)$user->id : null;
    }

    public static function user(): ?User
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $userId = Application::$app->session->get('user');
        if ($userId) {
            self::$user = User::findOne(['id' => $userId]) ?: null;
        }

        if (self::$user === null) {
            self::$user = self::userFromToken();
        }

        return self::$user;
    }

    /**
     * Ensure personal_access_tokens table exists (zero-config Sanctum-style API tokens).
     */
    private static function ensureTokensTable(): void
    {
        if (!Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('user_id');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public static function createToken(User $user, string $name = 'api', array $abilities = ['*']): string
    {
        self::ensureTokensTable();
        $plain = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plain);
        $now = date('Y-m-d H:i:s');

        Application::$app->db->table('personal_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => $name,
            'token' => $hash,
            'abilities' => json_encode($abilities),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $user->id . '|' . $plain;
    }

    public static function userFromToken(?string $bearer = null): ?User
    {
        if ($bearer === null) {
            $header = Application::$app->request->header('Authorization', '');
            if (!is_string($header) || !str_starts_with($header, 'Bearer ')) {
                return null;
            }
            $bearer = substr($header, 7);
        }

        if ($bearer === '' || !Schema::hasTable('personal_access_tokens')) {
            return null;
        }

        $plain = str_contains($bearer, '|') ? explode('|', $bearer, 2)[1] : $bearer;
        $hash = hash('sha256', $plain);

        $record = Application::$app->db->table('personal_access_tokens')
            ->where('token', $hash)
            ->first();

        if (!$record || !hash_equals((string)$record['token'], $hash)) {
            return null;
        }

        Application::$app->db->table('personal_access_tokens')
            ->where('id', $record['id'])
            ->update(['last_used_at' => date('Y-m-d H:i:s')]);

        return User::findOne(['id' => $record['user_id']]) ?: null;
    }

    public static function revokeToken(string $bearer): bool
    {
        if ($bearer === '' || !Schema::hasTable('personal_access_tokens')) {
            return false;
        }
        $plain = str_contains($bearer, '|') ? explode('|', $bearer, 2)[1] : $bearer;
        $hash = hash('sha256', $plain);

        return Application::$app->db->table('personal_access_tokens')
            ->where('token', $hash)
            ->delete();
    }
}
