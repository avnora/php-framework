<?php

declare(strict_types=1);

use core\Application;
use core\Attributes\Get;
use core\Audit;
use core\Blueprint;
use core\Cache;
use core\Debugger;
use core\Dto;
use core\Event;
use core\Feature;
use core\Gate;
use core\Health;
use core\Lang;
use core\Lock;
use core\OpenApi;
use core\Queue;
use core\Resource;
use core\Scheduler;
use core\Schema;
use core\SignedUrl;
use core\Sse;
use core\Storage;
use core\TestCase;
use core\Totp;

class CoreTest extends TestCase
{
    public function testQueryBuilderIsolation(): void
    {
        $db = Application::$app->db;
        $q1 = $db->table('users')->where('id', 1);
        $q2 = $db->table('posts')->where('status', 'published');

        $this->assertTrue($q1 !== $q2);
    }

    public function testNamedRoutesAndRouteHelper(): void
    {
        Application::$app->router->get('/items/{id}', fn() => 'ok')->name('items.show');
        $this->assertSame('/items/99', route('items.show', ['id' => 99]));
    }

    public function testSchemaCreateHasTableAndDrop(): void
    {
        $table = '_avnora_test_items';
        Schema::dropIfExists($table);
        $this->assertFalse(Schema::hasTable($table));

        Schema::create($table, function (Blueprint $bp) {
            $bp->id();
            $bp->string('title');
            $bp->boolean('active')->default(true);
            $bp->timestamps();
        });

        $this->assertTrue(Schema::hasTable($table));
        Schema::dropIfExists($table);
        $this->assertFalse(Schema::hasTable($table));
    }

    public function testAutoWiringContainer(): void
    {
        $svc = Application::$app->make(\core\Security::class);
        $this->assertTrue($svc instanceof \core\Security);
    }

    public function testCachePutRememberAndForget(): void
    {
        Cache::forget('avnora_test_key');
        $val = Cache::remember('avnora_test_key', 60, fn() => 'cached_ok');
        $this->assertSame('cached_ok', $val);
        $this->assertSame('cached_ok', Cache::get('avnora_test_key'));
        $this->assertTrue(Cache::forget('avnora_test_key'));
    }

    public function testQueuePushAndWorkOnce(): void
    {
        $jobClass = new class {
            public static string $handled = '';
            public function handle(array $payload): void
            {
                self::$handled = $payload['msg'] ?? '';
            }
        };
        $className = get_class($jobClass);
        Queue::push($className, ['msg' => 'hello_queue']);
        $res = Queue::workOnce();
        $this->assertNotNull($res);
        $this->assertSame('processed', $res['status']);
        $this->assertSame('hello_queue', $jobClass::$handled);
    }

    public function testDebuggerRendersException(): void
    {
        $html = Debugger::render(new \RuntimeException('Sample failure', 500));
        $this->assertTrue(str_contains($html, '500'));
    }

    public function testEventBusAndScheduler(): void
    {
        Event::clear('user.created');
        $fired = 0;
        Event::listen('user.created', function () use (&$fired) { $fired++; });
        Event::dispatch('user.created', ['id' => 1]);
        $this->assertSame(1, $fired);

        $scheduler = new Scheduler();
        $ran = false;
        $scheduler->call('cleanup', function () use (&$ran) { $ran = true; })->everyMinute();
        $executed = $scheduler->runDue();
        $this->assertTrue($ran);
        $this->assertSame(['cleanup'], $executed);
    }

    public function testStorageResourceAndDbProfiler(): void
    {
        Storage::put('test/hello.txt', 'avnora');
        $this->assertTrue(Storage::exists('test/hello.txt'));
        $this->assertSame('avnora', Storage::get('test/hello.txt'));
        Storage::delete('test/hello.txt');

        $res = new class(['id' => 1, 'email' => 'a@b.com', 'password' => 'secret']) extends Resource {
            public function toArray(): array
            {
                return ['id' => $this->resource['id'], 'email' => $this->resource['email']];
            }
        };
        $arr = $res->toArray();
        $this->assertFalse(array_key_exists('password', $arr));

        $db = Application::$app->db;
        $db->enableQueryLog(true);
        $db->resetQueryLog();
        $db->fetchOne('SELECT 1');
        $this->assertCount(1, $db->getQueryLog());
        $db->enableQueryLog(false);
    }

    public function testOpenApiAndHealth(): void
    {
        $spec = OpenApi::generate();
        $this->assertSame('3.0.3', $spec['openapi']);

        $health = Health::check();
        $this->assertSame('ok', $health['status']);
        $this->assertTrue($health['checks']['database']['ok']);
    }

    public function testGateAndWorkerReset(): void
    {
        Gate::clear();
        $this->assertFalse(Gate::allows('admin'));

        Application::$app->resetRequestState();
        $this->assertNull(Application::$app->controller);
    }

    public function testAttributeRoutingAndDto(): void
    {
        $ctrl = new class {
            #[Get('/attr-test', name: 'attr.test')]
            public function index(): string { return 'ok'; }
        };
        Application::$app->router->registerAttributes([get_class($ctrl)]);
        $this->assertSame('/attr-test', route('attr.test'));

        $dtoClass = new class extends Dto {
            public int $age;
            public string $name;
        };
        $hydrated = $dtoClass::fromArray(['age' => '25', 'name' => 'Imran']);
        $this->assertSame(25, $hydrated->age);
        $this->assertSame('Imran', $hydrated->name);
    }

    public function testLockSignedUrlAndAudit(): void
    {
        $ran = Lock::run('test_lock', 5, fn() => 'locked_ok');
        $this->assertSame('locked_ok', $ran);

        $url = SignedUrl::create('/download/1', 60);
        $this->assertTrue(SignedUrl::verify($url));
        $this->assertFalse(SignedUrl::verify($url . 'tampered'));

        Audit::record('updated', 'User', 1, ['role' => 'admin']);
        $logs = Audit::forEntity('User', 1);
        $this->assertTrue(count($logs) >= 1);
    }

    public function testTotpFeatureFlagsAndLang(): void
    {
        $secret = Totp::generateSecret();
        $code = Totp::code($secret);
        $this->assertTrue(Totp::verify($secret, $code));
        $this->assertFalse(Totp::verify($secret, '000000'));

        Feature::define('beta', fn($u) => $u === 'vip');
        $this->assertTrue(Feature::active('beta', 'vip'));
        $this->assertFalse(Feature::active('beta', 'guest'));

        $this->assertSame('messages.welcome', __('messages.welcome'));
    }

    public function testSseAndOpenApiUi(): void
    {
        $frame = Sse::formatEvent('ping', ['ok' => true], '1');
        $this->assertTrue(str_contains($frame, "id: 1\n"));
        $this->assertTrue(str_contains($frame, "event: ping\n"));
        $this->assertTrue(str_contains($frame, 'data: {"ok":true}'));

        $ui = OpenApi::renderUi();
        $this->assertTrue(str_contains($ui, 'OpenAPI 3.0'));
    }

    public function testDbModelSaveFindAndDelete(): void
    {
        Schema::dropIfExists('_t_notes');
        Schema::create('_t_notes', function (Blueprint $bp) {
            $bp->id();
            $bp->string('title');
        });
        $db = Application::$app->db;
        $db->table('_t_notes')->insert(['title' => 'First']);
        $row = $db->table('_t_notes')->where('title', 'First')->first();
        $this->assertSame('First', $row['title']);
        $db->table('_t_notes')->where('id', $row['id'])->update(['title' => 'Updated']);
        $this->assertSame('Updated', $db->table('_t_notes')->find($row['id'])['title']);
        $db->table('_t_notes')->where('id', $row['id'])->delete();
        $this->assertSame(0, $db->table('_t_notes')->count());
        Schema::dropIfExists('_t_notes');
    }

    public function testSoftDeletesTrait(): void
    {
        Schema::dropIfExists('_t_soft');
        Schema::create('_t_soft', function (Blueprint $bp) {
            $bp->id();
            $bp->string('name');
            $bp->timestamp('deleted_at')->nullable();
        });
        Application::$app->db->table('_t_soft')->insert(['name' => 'A']);
        $model = new class extends \core\DbModel {
            use \core\Traits\SoftDeletes;
            public string $name = '';
            public static function tableName(): string { return '_t_soft'; }
            public function attributes(): array { return ['name']; }
            public function rules(): array { return []; }
            public static function primaryKey(): string { return 'id'; }
        };
        $model->id = 1;
        $this->assertFalse($model->trashed());
        $model->softDelete();
        $this->assertTrue($model->trashed());
        $model->restore();
        $this->assertFalse($model->trashed());
        Schema::dropIfExists('_t_soft');
    }

    public function testDatabaseTransactionCommitAndRollback(): void
    {
        Schema::dropIfExists('_t_tx');
        Schema::create('_t_tx', function (Blueprint $bp) {
            $bp->id();
            $bp->string('v');
        });
        $db = Application::$app->db;
        $db->transaction(fn($d) => $d->table('_t_tx')->insert(['v' => 'committed']));
        try {
            $db->transaction(function ($d) {
                $d->table('_t_tx')->insert(['v' => 'rolledback']);
                throw new \RuntimeException('abort');
            });
        } catch (\RuntimeException) {}
        $this->assertSame(1, $db->table('_t_tx')->count());
        Schema::dropIfExists('_t_tx');
    }

    public function testDatabaseSlowQueryProfiler(): void
    {
        $db = Application::$app->db;
        $db->enableQueryLog(true);
        $db->resetQueryLog();
        $db->fetchOne('SELECT 1');
        $this->assertCount(0, $db->slowQueries(5000.0));
        $db->enableQueryLog(false);
    }

    public function testSecurityEncryptDecryptAndSafePath(): void
    {
        if ((string)env('APP_KEY', '') === '') {
            putenv('APP_KEY=' . base64_encode(random_bytes(32)));
        }
        $cipher = \core\Security::encrypt('avnora-secret');
        $this->assertSame('avnora-secret', \core\Security::decrypt($cipher));
        $this->assertNull(\core\Security::safePath(Application::$ROOT_DIR, '../../etc/passwd'));
        $this->assertNotNull(\core\Security::safePath(Application::$ROOT_DIR, 'composer.json'));
    }

    public function testSecurityPasswordHashAndToken(): void
    {
        $hash = \core\Security::hashPassword('secret123');
        $this->assertTrue(\core\Security::verifyPassword('secret123', $hash));
        $this->assertSame(64, strlen(\core\Security::randomToken(32)));
    }

    public function testRouterGroupsAndPatchDelete(): void
    {
        $r = Application::$app->router;
        $r->group(['prefix' => 'v1'], function ($router) {
            $router->patch('/items/{id}', fn() => 'patched')->name('v1.items.patch');
        });
        $this->assertSame('/v1/items/5', route('v1.items.patch', ['id' => 5]));
    }

    public function testCsrfMiddlewareAllowsGet(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $mw = new \core\middlewares\CsrfMiddleware();
        $res = $mw(new \core\Request(), new \core\Response(), fn() => 'allowed');
        $this->assertSame('allowed', $res);
    }

    public function testIdempotencyMiddlewareReplaysCache(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/api/pay';
        $_SERVER['HTTP_IDEMPOTENCY_KEY'] = 'key_' . uniqid();
        $mw = new \core\middlewares\IdempotencyMiddleware();
        $calls = 0;
        $next = function () use (&$calls) { $calls++; return 'charged'; };
        $first = $mw(new \core\Request(), new \core\Response(), $next);
        $second = $mw(new \core\Request(), new \core\Response(), $next);
        $this->assertSame('charged', $first);
        $this->assertSame('charged', $second);
        $this->assertSame(1, $calls);
        unset($_SERVER['HTTP_IDEMPOTENCY_KEY']);
    }

    public function testAuthTokenCreateAndRevoke(): void
    {
        $user = new \app\models\User();
        $user->id = 999;
        $token = \core\Auth::createToken($user, 'test');
        $this->assertTrue(str_contains($token, '|'));
        $this->assertTrue(\core\Auth::revokeToken($token));
    }

    public function testRequestValidationPassesAndFails(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['email' => 'dev@avnora.com', 'role' => 'admin'];
        $req = new \core\Request();
        $clean = $req->validate(['email' => 'required|email', 'role' => 'in:admin,user']);
        $this->assertSame('dev@avnora.com', $clean['email']);

        $_POST = ['email' => 'invalid'];
        $threw = false;
        try {
            $req->validate(['email' => 'required|email']);
        } catch (\core\ValidationException) {
            $threw = true;
        }
        $this->assertTrue($threw);
        $_POST = [];
    }

    public function testCorsMiddlewareSetsHeaders(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $mw = new \core\middlewares\CorsMiddleware();
        $out = $mw(new \core\Request(), new \core\Response(), fn() => 'ok');
        $this->assertSame('ok', $out);
    }

    public function testGateAuthorizeThrowsOnDeny(): void
    {
        Gate::clear();
        $threw = false;
        try {
            Gate::authorize('delete-all');
        } catch (\RuntimeException $e) {
            $threw = $e->getCode() === 403;
        }
        $this->assertTrue($threw);
    }

    public function testQueryBuilderPagination(): void
    {
        Schema::dropIfExists('_t_pag');
        Schema::create('_t_pag', function (Blueprint $bp) {
            $bp->id();
            $bp->string('name');
        });
        $db = Application::$app->db;
        for ($i = 1; $i <= 5; $i++) {
            $db->table('_t_pag')->insert(['name' => "Item $i"]);
        }
        $page = $db->table('_t_pag')->paginate(2, 2);
        $this->assertSame(5, $page['total']);
        $this->assertCount(2, $page['data']);
        $this->assertSame(3, $page['last_page']);
        Schema::dropIfExists('_t_pag');
    }

    public function testUtilsEscapingAndHelpers(): void
    {
        $this->assertSame('&lt;script&gt;', e('<script>'));
        $this->assertSame(Application::$app, app());
    }
}
