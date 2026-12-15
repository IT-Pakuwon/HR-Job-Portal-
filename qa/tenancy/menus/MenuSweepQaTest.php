<?php

namespace Tests\Feature\Qa;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

/**
 * QA sweep of every route behind the Tenancy Support menu (and Master Data):
 *  - no request may end in a server error (500), with real ids, unknown ids, odd filters or an empty form;
 *  - a user without any tenancy role must be refused.
 *
 * Test databases only. Every test runs inside a transaction that is rolled back. DELETE requests only ever use unknown ids
 * (so nothing is removed from storage).
 */
class MenuSweepQaTest extends TestCase
{
    private const CONNECTIONS = ['mysql', 'mysql5', 'pgsql', 'pgsql2', 'pgsql7'];

    /** Roles that open something under these menus. A "plain" user holds none of them. */
    private const TENANCY_ROLES = ['ACCESSTR', 'ACCESSTS', 'ACCESSTSADMIN', 'ACCESSFITOUT', 'ACCESSFITOUTADMIN', 'ACCESSCHECKER', 'ACCESSFINTS', 'TRACCESS'];

    private const PERMIT_TABLES = ['sik' => 'trsik', 'sia' => 'trsia', 'simkb' => 'trsimkb', 'sikfo' => 'trsikfo', 'simbfo' => 'trsimbfo', 'sikbfo' => 'trsikbfo'];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::CONNECTIONS as $c) {
            DB::connection($c)->beginTransaction();
        }
        config(['logging.default' => 'null']);
    }

    protected function tearDown(): void
    {
        foreach (self::CONNECTIONS as $c) {
            while (DB::connection($c)->transactionLevel() > 0) {
                DB::connection($c)->rollBack();
            }
        }
        parent::tearDown();
    }

    // ------------------------------------------------------------------ helpers

    private function admin(): User
    {
        foreach (User::query()->where('status', 'A')->limit(400)->get() as $u) {
            if ($u->isPrimaryAdmin()) {
                return $u;
            }
        }
        $this->fail('No primary admin in the test IAM database.');
    }

    private function plain(): User
    {
        foreach (User::query()->where('status', 'A')->limit(400)->get() as $u) {
            if (! $u->isPrimaryAdmin() && ! array_filter(self::TENANCY_ROLES, fn ($r) => $u->hasRole($r))) {
                return $u;
            }
        }
        $this->markTestSkipped('No user without a tenancy role.');
    }

    private function routes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => preg_match('#^(tenant-support|tenancy/|showactivity|showviolation)#', $r->uri()))
            ->values()->all();
    }

    private function firstId(string $conn, string $table): ?int
    {
        try {
            $id = DB::connection($conn)->table($table)->orderByDesc('id')->value('id');
        } catch (\Throwable $e) {
            return null;
        }

        return $id === null ? null : (int) $id;
    }

    /** The table behind a route, to fill its {id}/{eid} with a row that exists. */
    private function source(string $uri): array
    {
        $map = [
            '#^tenant-support/(sik|sia|simkb|sikfo|simbfo|sikbfo)/#' => null,
            '#^tenant-support/complaint/#' => ['mysql5', 'tr_complaint'],
            '#^tenant-support/daily-checklist/#' => ['mysql5', 'tr_dailychecklist'],
            '#activity#' => ['mysql5', 'tr_tenantactivity'],
            '#violation#' => ['mysql5', 'tr_tenantviolation'],
            '#^tenant-support/calendar/#' => ['mysql5', 'trtenantevent'],
            '#^tenant-support/unit/#' => ['mysql5', 'msunit'],
            '#^tenancy/master/(tenants|tenant-warnings)/#' => ['mysql5', 'mstenant'],
            '#^tenancy/master/locations/#' => ['mysql5', 'mslocation'],
            '#^tenancy/master/floors/#' => ['mysql5', 'msfloor'],
            '#^tenancy/master/user-tenants/#' => ['mysql5', 'msusertenant'],
            '#^tenancy/master/email-blasts/#' => ['mysql5', 'trtenantblast'],
            '#^tenancy/user/#' => ['mysql5', 'user'],
            '#^tenancy/settings/#' => ['mysql5', 'mssite'],
            '#^tenancy/approval/#' => ['mysql5', 'msapproval'],
        ];
        foreach ($map as $re => $src) {
            if (preg_match($re, $uri, $m)) {
                return $src ?? ['mysql5', self::PERMIT_TABLES[$m[1]]];
            }
        }

        return ['mysql5', 'mstenant'];
    }

    private function url(\Illuminate\Routing\Route $route, bool $real): string
    {
        $uri = $route->uri();

        return '/' . preg_replace_callback('#\{(\w+)\??\}#', function ($m) use ($uri, $real) {
            [$conn, $table] = $this->source($uri);
            $id = $real ? ($this->firstId($conn, $table) ?? 999999999) : 999999999;

            return match (true) {
                $m[1] === 'id', $m[1] === 'correspondentId' => (string) $id,
                str_contains($uri, 'tenant-support/unit/') && $m[1] === 'eid' => Hashids::encode($id),
                default => Hashids::encode($id),
            };
        }, $uri);
    }

    private function errorOf($response): string
    {
        $e = $response->baseResponse->exception ?? null;

        return $e ? get_class($e) . ': ' . mb_substr($e->getMessage(), 0, 300) . ' @ ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $e->getFile()) . ':' . $e->getLine() : '';
    }

    /** A clone of a SIK row, so the Fit Out permit screens have something to open. */
    private function seedFitOutPermits(): void
    {
        $db = DB::connection('mysql5');
        $from = ['trsikfo' => 'trsik', 'trsimbfo' => 'trsimkb', 'trsikbfo' => 'trsimkb'];
        foreach ($from as $to => $src) {
            if ($db->table($to)->exists()) {
                continue;
            }
            $row = (array) $db->table($src)->orderByDesc('id')->first();
            $cols = array_flip(array_map(fn ($c) => $c->Field, $db->select("show columns from `{$to}`")));
            $data = array_intersect_key($row, $cols);
            unset($data['id']);
            foreach (array_keys($cols) as $c) {
                if (preg_match('/^(sikfo|simbfo|sikbfo)nbr$/', $c)) {
                    $data[$c] = strtoupper(substr($to, 2)) . 'KKEPQA00001';
                }
            }
            $db->table($to)->insert($data);
        }
    }

    // ------------------------------------------------------------------ sweeps

    public function test_every_get_route_answers_without_a_server_error(): void
    {
        $this->seedFitOutPermits();
        $this->actingAs($this->admin());
        $bad = [];
        foreach ($this->routes() as $route) {
            if (! in_array('GET', $route->methods())) {
                continue;
            }
            foreach ([true, false] as $real) {
                $url = $this->url($route, $real);
                $r = $this->get($url, ['Accept' => 'application/json, text/html']);
                if ($r->getStatusCode() >= 500) {
                    $bad["{$url}"] = "GET {$url} -> {$r->getStatusCode()} " . $this->errorOf($r);
                }
                if (! str_contains($route->uri(), '{')) {
                    break;
                }
            }
        }
        $this->assertSame([], array_values($bad), "\n" . implode("\n", $bad));
    }

    public function test_list_and_data_endpoints_survive_odd_filters(): void
    {
        $this->actingAs($this->admin());
        $queries = [
            'search=' . urlencode("a'%_\\\"<x>") . '&allsites=1', 'per_page=-1&allsites=1', 'per_page=0&page=-3', 'page=999999&per_page=999999', 'sort=nope&dir=sideways',
            'sort=tenant&dir=asc', 'sort=date&dir=desc', 'sort=floor', 'sort=created_by', 'status=ALL&allsites=1', 'status=zzz', 'siteid=KK&allsites=1', 'siteid=ZZ', 'tenantid=TKK000001',
            'tenantid=nope', 'floorid=4', 'year=2026', 'q=' . urlencode('war'), 'q=&page=2', 'draw=1&start=0&length=10', 'start=2026-12-01&end=2026-12-31',
            'start_date=2026-12-01&end_date=2026-12-31&allsites=1', 'date_from=2026-12-31&date_to=2026-01-01', 'month=2026-12',
        ];
        $bad = [];
        foreach ($this->routes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods()) || str_contains($uri, '{') || ! preg_match('#(data|json|list|export|tenants|options|units|map|preview|recipients)#', $uri)) {
                continue;
            }
            foreach ($queries as $q) {
                $r = $this->get("/{$uri}?{$q}", ['Accept' => 'application/json']);
                if ($r->getStatusCode() >= 500) {
                    $bad[$uri . $this->errorOf($r)] = "GET /{$uri}?{$q} -> {$r->getStatusCode()} " . $this->errorOf($r);
                }
            }
        }
        $this->assertSame([], array_values($bad), "\n" . implode("\n", $bad));
    }

    public function test_array_values_in_filters_do_not_crash(): void
    {
        $this->actingAs($this->admin());
        $bad = [];
        foreach ($this->routes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods()) || str_contains($uri, '{') || ! preg_match('#(data|json|export|tenants)$#', $uri)) {
                continue;
            }
            foreach (['search', 'q', 'siteid', 'status', 'tenantid'] as $p) {
                $r = $this->get("/{$uri}?{$p}[]=x", ['Accept' => 'application/json']);
                if ($r->getStatusCode() >= 500) {
                    $bad[$uri . $p] = "GET /{$uri}?{$p}[]=x -> " . $this->errorOf($r);
                }
            }
        }
        $this->assertSame([], array_values($bad), "\n" . implode("\n", $bad));
    }

    public function test_every_write_route_answers_an_empty_or_junk_form_without_a_server_error(): void
    {
        $this->seedFitOutPermits();
        $this->actingAs($this->admin());
        $junk = [
            'empty' => [],
            'junk' => [
                'action' => 'zzz', 'status' => 'zzz', 'type' => 'zzz', 'date' => 'not-a-date', 'start_date' => '31-31-2026', 'tenantid' => str_repeat('x', 300), 'siteid' => 'ZZZZZZ',
                'floorid' => 'abc', 'categoryid' => 'abc', 'notes' => ['a'], 'message' => str_repeat('m', 6000), 'title' => ['a'], 'subject' => ['a'], 'name' => ['a'], 'ids' => 'x', 'items' => 'x',
            ],
        ];
        $bad = [];
        foreach ($this->routes() as $route) {
            $method = array_values(array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']))[0] ?? null;
            // sends mail to real addresses / mass-changes accounts: covered by their own tests
            if (! $method || preg_match('#(email-blasts|sync-apply|copy-from-ms-user)#', $route->uri())) {
                continue;
            }
            foreach ([true, false] as $real) {
                if ($method === 'DELETE' && $real) {
                    continue;
                }
                $url = $this->url($route, $real);
                foreach ($junk as $label => $body) {
                    $r = $this->json($method, $url, $body);
                    if ($r->getStatusCode() >= 500) {
                        $bad[$route->uri() . $method . $this->errorOf($r)] = "{$method} {$url} ({$label}) -> {$r->getStatusCode()} " . $this->errorOf($r);
                    }
                }
                if (! str_contains($route->uri(), '{')) {
                    break;
                }
            }
        }
        $this->assertSame([], array_values($bad), "\n" . implode("\n", $bad));
    }

    public function test_a_user_without_a_tenancy_role_is_refused(): void
    {
        $this->seedFitOutPermits();
        $this->actingAs($this->plain());
        $open = [];
        // plain site lookups that the Company / Approval / Organization screens also use
        $shared = ['tenancy/master/sites/options', 'tenancy/master/sites/site-types'];
        foreach ($this->routes() as $route) {
            if (in_array($route->uri(), $shared, true)) {
                continue;
            }
            $method = array_values(array_intersect($route->methods(), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']))[0];
            $url = $this->url($route, $method !== 'DELETE');
            $r = $this->json($method, $url);
            // 403 / 404 / redirect = refused. 200 or a validation answer (422) = the request got past the door.
            if (in_array($r->getStatusCode(), [200, 201, 422], true)) {
                $open[] = "{$method} /{$route->uri()} -> {$r->getStatusCode()}";
            }
        }
        $this->assertSame([], $open, "\nOpen to a user without any tenancy role:\n" . implode("\n", $open));
    }
}
