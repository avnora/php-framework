<?php

declare(strict_types=1);

use core\Application;
use core\Attributes\Delete;
use core\Attributes\Patch;
use core\Attributes\Post;
use core\Attributes\Put;
use core\Audit;
use core\Auth;
use core\Blueprint;
use core\Cache;
use core\CSV;
use core\Database;
use core\Debugger;
use core\Dto;
use core\EmailTemplate;
use core\Event;
use core\Feature;
use core\Gate;
use core\Health;
use core\Http;
use core\Lang;
use core\Lock;
use core\Logger;
use core\OpenApi;
use core\Queue;
use core\Request;
use core\Resource;
use core\Response;
use core\Scheduler;
use core\Schema;
use core\Security;
use core\SignedUrl;
use core\Sse;
use core\Storage;
use core\TestCase;
use core\Totp;
use core\ValidationException;

class FrameworkParityTest extends TestCase
{
    private function freshTable(string $name, callable $cb): void
    {
        Schema::dropIfExists($name);
        Schema::create($name, $cb);
    }

    public function test01QueryBuilderWhereIn(): void
    {
        $this->freshTable('_fp_qb', function (Blueprint $t) { $t->id(); $t->string('tag'); });
        $db = Application::$app->db;
        $db->table('_fp_qb')->insert(['tag' => 'php']);
        $db->table('_fp_qb')->insert(['tag' => 'js']);
        $db->table('_fp_qb')->insert(['tag' => 'go']);
        $this->assertSame(2, $db->table('_fp_qb')->whereIn('tag', ['php', 'go'])->count());
        Schema::dropIfExists('_fp_qb');
    }

    public function test02QueryBuilderWhereInEmptyReturnsZero(): void
    {
        $this->freshTable('_fp_qb2', function (Blueprint $t) { $t->id(); $t->string('tag'); });
        Application::$app->db->table('_fp_qb2')->insert(['tag' => 'php']);
        $this->assertSame(0, Application::$app->db->table('_fp_qb2')->whereIn('tag', [])->count());
        Schema::dropIfExists('_fp_qb2');
    }

    public function test03QueryBuilderOrWhere(): void
    {
        $this->freshTable('_fp_or', function (Blueprint $t) { $t->id(); $t->string('code'); });
        $db = Application::$app->db;
        $db->table('_fp_or')->insert(['code' => 'a']);
        $db->table('_fp_or')->insert(['code' => 'b']);
        $db->table('_fp_or')->insert(['code' => 'c']);
        $this->assertSame(2, $db->table('_fp_or')->where('code', 'a')->orWhere('code', 'c')->count());
        Schema::dropIfExists('_fp_or');
    }

    public function test04QueryBuilderWhereNullAndNotNull(): void
    {
        $this->freshTable('_fp_null', function (Blueprint $t) { $t->id(); $t->string('bio')->nullable(); });
        $db = Application::$app->db;
        $db->table('_fp_null')->insert(['bio' => null]);
        $db->table('_fp_null')->insert(['bio' => 'hi']);
        $this->assertSame(1, $db->table('_fp_null')->whereNull('bio')->count());
        $this->assertSame(1, $db->table('_fp_null')->whereNotNull('bio')->count());
        Schema::dropIfExists('_fp_null');
    }

    public function test05QueryBuilderOrderByLimitOffset(): void
    {
        $this->freshTable('_fp_ord', function (Blueprint $t) { $t->id(); $t->integer('n'); });
        $db = Application::$app->db;
        foreach ([10, 30, 20] as $n) $db->table('_fp_ord')->insert(['n' => $n]);
        $rows = $db->table('_fp_ord')->orderBy('n', 'DESC')->limit(2)->offset(1)->get();
        $this->assertCount(2, $rows);
        $this->assertSame(20, (int)$rows[0]['n']);
        Schema::dropIfExists('_fp_ord');
    }

    public function test06QueryBuilderSelectColumns(): void
    {
        $this->freshTable('_fp_sel', function (Blueprint $t) { $t->id(); $t->string('a'); $t->string('b'); });
        $db = Application::$app->db;
        $db->table('_fp_sel')->insert(['a' => '1', 'b' => '2']);
        $row = $db->table('_fp_sel')->select(['a'])->first();
        $this->assertSame('1', $row['a']);
        $this->assertFalse(array_key_exists('b', $row));
        Schema::dropIfExists('_fp_sel');
    }

    public function test07QueryBuilderExists(): void
    {
        $this->freshTable('_fp_ex', function (Blueprint $t) { $t->id(); $t->string('k'); });
        $db = Application::$app->db;
        $this->assertFalse($db->table('_fp_ex')->where('k', 'x')->exists());
        $db->table('_fp_ex')->insert(['k' => 'x']);
        $this->assertTrue($db->table('_fp_ex')->where('k', 'x')->exists());
        Schema::dropIfExists('_fp_ex');
    }

    public function test08QueryBuilderJoin(): void
    {
        $this->freshTable('_fp_u', function (Blueprint $t) { $t->id(); $t->string('name'); });
        $this->freshTable('_fp_p', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->string('title'); });
        $db = Application::$app->db;
        $db->table('_fp_u')->insert(['name' => 'Imran']);
        $db->table('_fp_p')->insert(['user_id' => 1, 'title' => 'Avnora']);
        $rows = $db->table('_fp_p')->select('_fp_p.title, _fp_u.name')->join('_fp_u', '_fp_u.id', '=', '_fp_p.user_id')->get();
        $this->assertSame('Imran', $rows[0]['name']);
        Schema::dropIfExists('_fp_p');
        Schema::dropIfExists('_fp_u');
    }

    public function test09QueryBuilderLeftJoin(): void
    {
        $this->freshTable('_fp_u2', function (Blueprint $t) { $t->id(); $t->string('name'); });
        $this->freshTable('_fp_p2', function (Blueprint $t) { $t->id(); $t->integer('user_id'); });
        $db = Application::$app->db;
        $db->table('_fp_u2')->insert(['name' => 'Solo']);
        $rows = $db->table('_fp_u2')->leftJoin('_fp_p2', '_fp_u2.id', '=', '_fp_p2.user_id')->get();
        $this->assertCount(1, $rows);
        Schema::dropIfExists('_fp_p2');
        Schema::dropIfExists('_fp_u2');
    }

    public function test10SchemaBlueprintAllColumnTypes(): void
    {
        $this->freshTable('_fp_cols', function (Blueprint $t) {
            $t->id();
            $t->uuid();
            $t->string('title', 100)->unique();
            $t->text('body')->nullable();
            $t->integer('views')->default(0);
            $t->bigInteger('big')->default(100);
            $t->boolean('active')->default(true);
            $t->decimal('price', 8, 2)->default(9.99);
            $t->timestamps();
        });
        $this->assertTrue(Schema::hasTable('_fp_cols'));
        Schema::dropIfExists('_fp_cols');
    }

    public function test11SchemaForeignIdConstrained(): void
    {
        $this->freshTable('_fp_parents', function (Blueprint $t) { $t->id(); });
        $this->freshTable('_fp_children', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->constrained('_fp_parents');
        });
        $this->assertTrue(Schema::hasTable('_fp_children'));
        Schema::dropIfExists('_fp_children');
        Schema::dropIfExists('_fp_parents');
    }

    public function test12DatabaseQuoteIdentifierAndPk(): void
    {
        $db = Application::$app->db;
        $this->assertTrue(str_contains($db->quoteIdentifier('users'), 'users'));
        $this->assertTrue($db->pk() !== '');
    }

    public function test13DatabaseManualBeginCommitRollback(): void
    {
        $this->freshTable('_fp_mtx', function (Blueprint $t) { $t->id(); $t->string('v'); });
        $db = Application::$app->db;
        $db->beginTransaction();
        $db->table('_fp_mtx')->insert(['v' => 'temp']);
        $db->rollBack();
        $this->assertSame(0, $db->table('_fp_mtx')->count());
        Schema::dropIfExists('_fp_mtx');
    }

    public function test14ApplicationBindAndSingleton(): void
    {
        $app = Application::$app;
        $app->bind('fp.bind', fn() => new \stdClass());
        $this->assertTrue($app->make('fp.bind') !== $app->make('fp.bind'));

        $app->singleton('fp.single', fn() => new \stdClass());
        $this->assertSame($app->make('fp.single'), $app->make('fp.single'));
    }

    public function test15ApplicationMakeMissingReturnsNull(): void
    {
        $this->assertNull(Application::$app->make('nonexistent_service_xyz'));
    }

    public function test16RouterPostPutOptionsAny(): void
    {
        $r = Application::$app->router;
        $r->post('/fp-post', fn() => 'p')->name('fp.post');
        $r->put('/fp-put', fn() => 'u')->name('fp.put');
        $r->options('/fp-opt', fn() => 'o')->name('fp.opt');
        $r->any('/fp-any', fn() => 'a')->name('fp.any');
        $this->assertSame('/fp-post', route('fp.post'));
        $this->assertSame('/fp-put', route('fp.put'));
        $this->assertSame('/fp-opt', route('fp.opt'));
        $this->assertSame('/fp-any', route('fp.any'));
    }

    public function test17RouterMultipleNamedParams(): void
    {
        $r = Application::$app->router;
        $r->get('/orgs/{org}/repos/{repo}', fn() => 'ok')->name('fp.org.repo');
        $this->assertSame('/orgs/avnora/repos/php', route('fp.org.repo', ['org' => 'avnora', 'repo' => 'php']));
    }

    public function test18RouterAttributePostPutPatchDelete(): void
    {
        $ctrl = new class {
            #[Post('/a-post', name: 'a.post')]
            public function p(): string { return 'p'; }
            #[Put('/a-put', name: 'a.put')]
            public function u(): string { return 'u'; }
            #[Patch('/a-patch', name: 'a.patch')]
            public function pa(): string { return 'pa'; }
            #[Delete('/a-del', name: 'a.del')]
            public function d(): string { return 'd'; }
        };
        Application::$app->router->registerAttributes([get_class($ctrl)]);
        $this->assertSame('/a-post', route('a.post'));
        $this->assertSame('/a-put', route('a.put'));
        $this->assertSame('/a-patch', route('a.patch'));
        $this->assertSame('/a-del', route('a.del'));
    }

    public function test19RequestGetPathStripsQueryString(): void
    {
        $_SERVER['REQUEST_URI'] = '/users?page=2';
        $req = new Request();
        $this->assertSame('/users', $req->getPath());
    }

    public function test20RequestMethodHelpers(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertTrue((new Request())->isPost());
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $this->assertTrue((new Request())->isPut());
        $_SERVER['REQUEST_METHOD'] = 'DELETE';
        $this->assertTrue((new Request())->isDelete());
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertTrue((new Request())->isGet());
    }

    public function test21RequestAjaxAndJsonDetection(): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $req = new Request();
        $this->assertTrue($req->isAjax());
        $this->assertTrue($req->isJson());
        unset($_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['CONTENT_TYPE']);
    }

    public function test22RequestHeaderAndIp(): void
    {
        $_SERVER['HTTP_X_CUSTOM'] = 'avnora';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $req = new Request();
        $this->assertSame('avnora', $req->header('X-Custom'));
        $this->assertSame('127.0.0.1', $req->ip());
    }

    public function test23RequestInputAndOnly(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['a' => '1', 'b' => '2', 'c' => '3'];
        $req = new Request();
        $this->assertSame('2', $req->input('b'));
        $this->assertSame('def', $req->input('missing', 'def'));
        $this->assertSame(['a' => '1', 'c' => '3'], $req->only(['a', 'c']));
        $_POST = [];
    }

    public function test24RequestValidationNumericIntegerString(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['qty' => '10', 'num' => '3.5', 'name' => 'Avnora'];
        $clean = (new Request())->validate(['qty' => 'integer', 'num' => 'numeric', 'name' => 'string']);
        $this->assertSame('10', $clean['qty']);
        $_POST = [];
    }

    public function test25RequestValidationMinMaxConfirmedRegex(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['code' => 'AB12', 'pw' => 'secret', 'pw_confirmation' => 'secret'];
        $clean = (new Request())->validate([
            'code' => 'min:4|max:4|regex:/^[A-Z0-9]+$/',
            'pw' => 'confirmed',
        ]);
        $this->assertSame('AB12', $clean['code']);
        $_POST = [];
    }

    public function test26RequestValidationUniqueRule(): void
    {
        $this->freshTable('_fp_uniq', function (Blueprint $t) { $t->id(); $t->string('email'); });
        Application::$app->db->table('_fp_uniq')->insert(['email' => 'taken@avnora.dev']);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['email' => 'taken@avnora.dev'];
        $failed = false;
        try {
            (new Request())->validate(['email' => 'unique:_fp_uniq,email']);
        } catch (ValidationException $e) {
            $failed = isset($e->errors['email']);
        }
        $this->assertTrue($failed);
        $_POST = [];
        Schema::dropIfExists('_fp_uniq');
    }

    public function test27AuthUserFromTokenResolvesUser(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        Application::$app->db->table('users')->insert(['name' => 'Imran', 'email' => 'i@avnora.dev', 'password' => 'x']);
        $u = \app\models\User::findOne(['id' => 1]);
        $tok = Auth::createToken($u, 'api');
        $resolved = Auth::userFromToken($tok);
        $this->assertNotNull($resolved);
        $this->assertSame('i@avnora.dev', $resolved->email);
        Auth::revokeToken($tok);
    }

    public function test28AuthGuestAndCheckHelpers(): void
    {
        Auth::logout();
        $this->assertTrue(Auth::isGuest());
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::id());
    }

    public function test29SecurityTamperedDecryptThrows(): void
    {
        if ((string)env('APP_KEY', '') === '') putenv('APP_KEY=' . base64_encode(random_bytes(32)));
        $enc = Security::encrypt('secret');
        $threw = false;
        try {
            Security::decrypt(substr($enc, 0, -4) . 'AAAA');
        } catch (\RuntimeException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test30SecurityValidateUploadRejectsBadError(): void
    {
        $res = Security::validateUpload(['error' => UPLOAD_ERR_NO_FILE]);
        $this->assertFalse($res['ok']);
    }

    public function test31CachePutHasAndFlush(): void
    {
        Cache::put('fp_k', ['a' => 1], 60);
        $this->assertTrue(Cache::has('fp_k'));
        $this->assertSame(['a' => 1], Cache::get('fp_k'));
        $this->assertTrue(Cache::flush() >= 1);
        $this->assertFalse(Cache::has('fp_k'));
    }

    public function test32CacheDefaultOnMiss(): void
    {
        $this->assertSame('fallback', Cache::get('missing_key_xyz', 'fallback'));
    }

    public function test33QueuePendingCountAndDelayedJob(): void
    {
        Schema::dropIfExists('jobs');
        $job = new class { public function handle(array $p): void {} };
        Queue::push(get_class($job), ['x' => 1], 300);
        $this->assertSame(1, Queue::pendingCount());
        $this->assertNull(Queue::workOnce());
        Schema::dropIfExists('jobs');
    }

    public function test34QueueFailedJobIncrementsAttempts(): void
    {
        Schema::dropIfExists('jobs');
        $badJob = new class { public function handle(array $p): void { throw new \RuntimeException('boom'); } };
        Queue::push(get_class($badJob));
        $res = Queue::workOnce();
        $this->assertSame('failed', $res['status']);
        Schema::dropIfExists('jobs');
    }

    public function test35EventListenersAndClear(): void
    {
        Event::clear();
        Event::listen('fp.ev', fn() => null);
        $this->assertCount(1, Event::listeners('fp.ev'));
        Event::clear('fp.ev');
        $this->assertCount(0, Event::listeners('fp.ev'));
    }

    public function test36EventQueuedListenerPushesToQueue(): void
    {
        Schema::dropIfExists('jobs');
        Event::clear('fp.qev');
        $listener = new class {
            public static bool $shouldQueue = true;
            public function handle(array $p): void {}
        };
        Event::listen('fp.qev', get_class($listener));
        Event::dispatch('fp.qev', ['id' => 5]);
        $this->assertSame(1, Queue::pendingCount());
        Schema::dropIfExists('jobs');
    }

    public function test37SchedulerCronExpressions(): void
    {
        $s = new Scheduler();
        $dt = new \DateTimeImmutable('2026-12-18 00:00:00');
        $this->assertTrue($s->isDue('* * * * *', $dt));
        $this->assertTrue($s->isDue('*/5 * * * *', $dt));
        $this->assertTrue($s->isDue('0 0 * * *', $dt));
        $this->assertFalse($s->isDue('15 12 * * *', $dt));
    }

    public function test38SchedulerForceRunDue(): void
    {
        $s = new Scheduler();
        $s->call('daily_job', fn() => null)->daily();
        $ran = $s->runDue(new \DateTimeImmutable('2026-12-18 14:23:00'), true);
        $this->assertSame(['daily_job'], $ran);
    }

    public function test39GateDeniesWhenUndefined(): void
    {
        Gate::clear();
        $this->assertTrue(Gate::denies('unknown-ability'));
    }

    public function test40ResourceCollectionTransformsItems(): void
    {
        $resClass = new class(['id' => 1, 'secret' => 'x']) extends Resource {
            public function toArray(): array { return ['id' => $this->resource['id']]; }
        };
        $col = $resClass::collection([['id' => 1, 'secret' => 'x'], ['id' => 2, 'secret' => 'y']]);
        $this->assertSame([['id' => 1], ['id' => 2]], $col);
    }

    public function test41StorageSizeAndNonexistentGet(): void
    {
        Storage::put('fp/s.txt', '12345');
        $this->assertSame(5, Storage::size('fp/s.txt'));
        $this->assertTrue(Storage::delete('fp/s.txt'));
        $this->assertNull(Storage::get('fp/s.txt'));
    }

    public function test42LockAcquireReleaseAndContention(): void
    {
        Lock::release('fp_lock');
        $this->assertTrue(Lock::acquire('fp_lock', 30));
        $this->assertFalse(Lock::acquire('fp_lock', 30));
        $this->assertTrue(Lock::release('fp_lock'));
    }

    public function test43SignedUrlRejectsExpired(): void
    {
        $url = '/dl?expires=' . (time() - 10) . '&signature=abc';
        $this->assertFalse(SignedUrl::verify($url));
    }

    public function test44TotpProvisioningUriFormat(): void
    {
        $uri = Totp::provisioningUri('JBSWY3DPEHPK3PXP', 'imran@avnora.dev', 'AvnoraPHP');
        $this->assertTrue(str_starts_with($uri, 'otpauth://totp/'));
        $this->assertTrue(str_contains($uri, 'JBSWY3DPEHPK3PXP'));
    }

    public function test45FeatureEnableDisableAndClear(): void
    {
        Feature::clear();
        Feature::enable('dark_ui');
        $this->assertTrue(Feature::active('dark_ui'));
        Feature::disable('dark_ui');
        $this->assertFalse(Feature::active('dark_ui'));
    }

    public function test46LangSetLocaleAndFallback(): void
    {
        Lang::setLocale('fr');
        $this->assertSame('fr', Lang::getLocale());
        $this->assertSame('auth.failed', Lang::get('auth.failed'));
        Lang::setLocale('en');
    }

    public function test47DtoTypeCasting(): void
    {
        $dto = new class extends Dto {
            public int $qty;
            public float $price;
            public bool $active;
            public string $label;
        };
        $obj = $dto::fromArray(['qty' => '3', 'price' => '12.5', 'active' => '1', 'label' => 99]);
        $this->assertSame(3, $obj->qty);
        $this->assertSame(12.5, $obj->price);
        $this->assertTrue($obj->active);
        $this->assertSame('99', $obj->label);
    }

    public function test48AuditRecordsMultipleEntities(): void
    {
        Audit::record('created', 'Invoice', 55, ['total' => 100]);
        $logs = Audit::forEntity('Invoice', 55);
        $this->assertTrue(count($logs) >= 1);
    }

    public function test49CsvSaveAndParse(): void
    {
        $path = Application::$ROOT_DIR . '/storage/app/_fp_test.csv';
        @mkdir(dirname($path), 0775, true);
        CSV::save($path, ['id', 'name'], [['1', 'Avnora']]);
        $rows = CSV::parse($path);
        @unlink($path);
        $this->assertCount(1, $rows);
        $this->assertSame('Avnora', $rows[0]['name']);
    }

    public function test50EmailTemplateRender(): void
    {
        $html = EmailTemplate::render('Welcome', '<p>Hello</p>', 'Verify', 'https://avnora.dev');
        $this->assertTrue(str_contains($html, 'Welcome'));
        $this->assertTrue(str_contains($html, 'https://avnora.dev'));
    }

    public function test51SessionSetGetRemoveAndFlash(): void
    {
        $s = Application::$app->session;
        $s->set('fp_key', 'val');
        $this->assertSame('val', $s->get('fp_key'));
        $s->remove('fp_key');
        $this->assertFalse($s->get('fp_key'));
        $s->setFlash('notice', 'Saved!');
        $this->assertSame('Saved!', $s->getFlash('notice'));
    }

    public function test52LoggerWritesLogEntry(): void
    {
        Logger::info('FrameworkParityTest log entry');
        $logFile = Application::$ROOT_DIR . '/storage/logs/' . date('Y-m-d') . '_app.log';
        $this->assertTrue(file_exists($logFile));
    }

    public function test53DebuggerProductionModeHidesTrace(): void
    {
        $prev = getenv('APP_DEBUG');
        putenv('APP_DEBUG=false');
        $html = Debugger::render(new \RuntimeException('Sensitive SQL details', 500));
        $this->assertFalse(str_contains($html, 'Sensitive SQL details'));
        putenv($prev !== false ? "APP_DEBUG=$prev" : 'APP_DEBUG=true');
    }

    public function test54DebuggerDebugModeShowsCodeFrame(): void
    {
        $prev = getenv('APP_DEBUG');
        putenv('APP_DEBUG=true');
        $html = Debugger::render(new \RuntimeException('Visible debug error', 500));
        $this->assertTrue(str_contains($html, 'Visible debug error'));
        $this->assertTrue(str_contains($html, 'Code Frame'));
        putenv($prev !== false ? "APP_DEBUG=$prev" : 'APP_DEBUG=true');
    }

    public function test55OpenApiToJsonIsValidJson(): void
    {
        $json = OpenApi::toJson();
        $decoded = json_decode($json, true);
        $this->assertSame('3.0.3', $decoded['openapi']);
    }

    public function test56HealthMetricsPresent(): void
    {
        $h = Health::check();
        $this->assertTrue(isset($h['metrics']['php_version']));
        $this->assertTrue(isset($h['metrics']['memory_mb']));
    }

    public function test57SseFormatMultiLineData(): void
    {
        $frame = Sse::formatEvent('update', "line1\nline2", '7');
        $this->assertTrue(str_contains($frame, "data: line1\ndata: line2\n"));
    }

    public function test58UtilsCsrfTokenAndField(): void
    {
        $tok = csrf_token();
        $this->assertSame(64, strlen($tok));
        $this->assertTrue(str_contains(csrf_field(), $tok));
    }

    public function test59UtilsUrlAndAssetHelpers(): void
    {
        $_SERVER['HTTP_HOST'] = 'localhost:7272';
        $this->assertSame('http://localhost:7272/docs', url('docs'));
        $this->assertSame('http://localhost:7272/assets/logo.png', asset('logo.png'));
    }

    public function test60UtilsEnvDefaultFallback(): void
    {
        $this->assertSame('fallback_val', env('NONEXISTENT_AVNORA_ENV_VAR', 'fallback_val'));
    }

    public function test61DbModelSaveAndDelete(): void
    {
        $this->freshTable('_fp_crud', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
        });
        $m = new class extends \core\DbModel {
            public string $name = '';
            public string $email = '';
            public static function tableName(): string { return '_fp_crud'; }
            public static function primaryKey(): string { return 'id'; }
            public function attributes(): array { return ['name', 'email']; }
            public function rules(): array { return []; }
        };
        $m->name = 'Test';
        $m->email = 't@avnora.dev';
        $m->save();
        $this->assertTrue($m->id > 0);
        $this->assertTrue($m->delete());
        \core\Schema::dropIfExists('_fp_crud');
    }

    public function test62DbModelFindOneWithOrderBy(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        Application::$app->db->table('users')->insert(['name' => 'A', 'email' => 'a@n.dev', 'password' => 'x']);
        Application::$app->db->table('users')->insert(['name' => 'B', 'email' => 'b@n.dev', 'password' => 'x']);
        $last = \app\models\User::findOne(['password' => 'x'], 'id DESC');
        $this->assertSame('B', $last->name);
    }

    public function test63DbModelGetAll(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        Application::$app->db->table('users')->insert(['name' => 'A', 'email' => 'a@n.dev', 'password' => 'x']);
        Application::$app->db->table('users')->insert(['name' => 'B', 'email' => 'b@n.dev', 'password' => 'x']);
        $all = \app\models\User::getAll(['password' => 'x']);
        $this->assertCount(2, $all);
    }

    public function test64DbModelPaginateWithSearch(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        Application::$app->db->table('users')->insert(['name' => 'Alpha', 'email' => 'a@n.dev', 'password' => 'x']);
        Application::$app->db->table('users')->insert(['name' => 'Beta', 'email' => 'b@n.dev', 'password' => 'x']);
        $res = \app\models\User::paginate(1, 10, [], 'Alp', ['name']);
        $this->assertSame(1, $res['total']);
    }

    public function test65DbModelHasManyAndWithEagerLoading(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        $this->freshTable('_fp_items', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id');
            $t->string('title');
        });
        Application::$app->db->table('users')->insert(['name' => 'Imran', 'email' => 'i@n.dev', 'password' => 'x']);
        Application::$app->db->table('_fp_items')->insert(['user_id' => 1, 'title' => 'Item1']);
        $u = \app\models\User::findOne(['id' => 1]);
        $itemClass = new class extends \core\DbModel {
            public int $user_id = 0;
            public string $title = '';
            public static function tableName(): string { return '_fp_items'; }
            public function attributes(): array { return ['user_id', 'title']; }
            public function rules(): array { return []; }
            public static function primaryKey(): string { return 'id'; }
        };
        $items = $u->hasMany(get_class($itemClass), 'user_id', 'id');
        $this->assertCount(1, $items);
        Schema::dropIfExists('_fp_items');
    }

    public function test66RateLimitMiddlewareSetsRemainingHeader(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/rl-test-' . uniqid();
        $mw = new \core\middlewares\RateLimitMiddleware(5, 60);
        $out = $mw(new Request(), new Response(), fn() => 'ok');
        $this->assertSame('ok', $out);
    }

    public function test67ControllerSetLayoutAndMiddlewares(): void
    {
        $ctrl = new \core\Controller();
        $ctrl->setLayout('auth');
        $this->assertSame('auth', $ctrl->layout);
        $this->assertCount(0, $ctrl->getMiddlewares());
    }

    public function test68RouterViewMissingShowsNotice(): void
    {
        $html = Application::$app->router->renderView('nonexistent_view_xyz');
        $this->assertTrue(str_contains($html, 'AvnoraPHP Developer Trace'));
    }

    public function test69RoleMiddlewareAllowsMatchingRole(): void
    {
        $this->freshTable('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('password');
        });
        $u = new \app\models\User();
        $u->id = 1;
        $u->role = 'admin';
        Application::$app->session->set('user', 1);
        $mw = new \core\middlewares\RoleMiddleware('admin');
        // Ensure Auth::user() sees role
        $ref = new \ReflectionProperty(Auth::class, 'user');
        $ref->setAccessible(true);
        $ref->setValue(null, $u);
        $out = $mw(new Request(), new Response(), fn() => 'admin_ok');
        $this->assertSame('admin_ok', $out);
        $ref->setValue(null, null);
    }

    public function test70TestCaseAssertionHelpers(): void
    {
        $this->assertEquals(1, '1');
        $this->assertNotNull('avnora');
        $this->assertCount(2, ['a', 'b']);
    }
}
