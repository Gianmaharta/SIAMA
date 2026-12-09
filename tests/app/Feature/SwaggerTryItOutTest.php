<?php

namespace Tests\App\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class SwaggerTryItOutTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $DBGroup     = 'tests';
    protected $migrate     = false;
    protected $migrateOnce = false;
    protected $refresh     = false;
    protected $seed        = '';

    protected array $createdUserIds = [];

    protected function db()
    {
        return \Config\Database::connect('tests');
    }

    protected function uuidv4(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    protected function getOrCreateRoleId(string $roleName): string
    {
        $db  = $this->db();
        $row = $db->table('roles')->where('nama_role', $roleName)->get()->getRowArray();
        if ($row && !empty($row['id_role'])) {
            return (string) $row['id_role'];
        }

        $idRole = $this->uuidv4();
        $db->table('roles')->insert([
            'id_role'   => $idRole,
            'nama_role' => $roleName,
        ]);

        return $idRole;
    }

    protected function sess(string $role, ?string $userId = null): array
    {
        $uid = $userId ?? $this->uuidv4();

        return [
            'user_id'             => $uid,
            'email'               => strtolower($role) . '@buleleng.go.id',
            'nama_lengkap'        => 'Tester ' . $role,
            'nama'                => 'Tester ' . $role,
            'nama_role'           => $role,
            'id_role'             => '1',
            'id_opd'              => null,
            'id_bidang'           => null,
            'isLoggedIn'          => true,
            'is_default_password' => 0,
        ];
    }

    protected function tearDown(): void
    {
        $db = $this->db();
        if (!empty($this->createdUserIds)) {
            $db->table('user_roles')->whereIn('id_user', $this->createdUserIds)->delete();
            $db->table('users')->whereIn('id_user', $this->createdUserIds)->delete();
        }
        parent::tearDown();
    }

    public function testSwaggerUiHasNoExternalValidatorAndSendsCredentials(): void
    {
        $res = $this->get('/swagger');
        $res->assertOK();
        $body = $res->getBody();
        $this->assertStringContainsString('validatorUrl: null', $body);
        $this->assertStringContainsString('withCredentials: true', $body);
        $this->assertStringContainsString('requestInterceptor', $body);
        $this->assertStringContainsString('X-CSRF-TOKEN', $body);
    }

    public function testSwaggerJsonIsValidHasMatchingServerUrlAndZeroWarnings(): void
    {
        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;
            return true;
        });
        $gen = new \OpenApi\Generator();
        $gen->generate([APPPATH . 'Controllers'], validate: true);
        restore_error_handler();
        $this->assertSame([], $warnings, 'OpenAPI validation warnings: ' . implode('; ', $warnings));

        $res = $this->get('/swagger/json');
        $res->assertOK();
        $spec = json_decode((string) $res->response()->getBody(), true);
        $this->assertIsArray($spec);
        $this->assertNotEmpty($spec['servers'][0]['url'] ?? '');
        $this->assertSame(rtrim(base_url(), '/'), $spec['servers'][0]['url']);

        // Verify key Try-it-out fixes
        $loginProps = $spec['paths']['/login/process']['post']['requestBody']['content']['application/x-www-form-urlencoded']['schema']['properties'] ?? [];
        $this->assertArrayHasKey('email', $loginProps);
        $this->assertArrayNotHasKey('username', $loginProps);

        $sptProps = $spec['paths']['/spt/store']['post']['requestBody']['content']['multipart/form-data']['schema']['properties'] ?? [];
        $this->assertArrayHasKey('id_kabid_tujuan', $sptProps);
        $this->assertArrayHasKey('mode_dokumen', $sptProps);

        $this->assertArrayHasKey('/cari-arsip', $spec['paths']);
        $this->assertArrayHasKey('/spt/cetak/{id}', $spec['paths']);
        $this->assertArrayHasKey('/spt/regenerate-pdf/{id}', $spec['paths']);
    }

    public function testAllSafeGetEndpointsExecuteWithout404Or500(): void
    {
        $publicEndpoints = ['/', '/cari-arsip', '/login', '/swagger', '/swagger/json'];
        foreach ($publicEndpoints as $uri) {
            $res    = $this->get($uri);
            $status = $res->response()->getStatusCode();
            $this->assertLessThan(400, $status, "Public GET {$uri} returned HTTP {$status}");
        }

        $roleEndpoints = [
            'Super_Admin' => [
                '/dashboard',
                '/dashboard/chart-data',
                '/dashboard/workflow-data',
                '/settings',
                '/users',
                '/users/datatable',
                '/users/create',
                '/opd',
                '/opd/datatable',
                '/opd/create',
                '/bidang',
                '/bidang/datatable',
                '/bidang/create',
                '/kode-klasifikasi',
                '/kode-klasifikasi/create',
                '/jra',
                '/jra/datatable',
                '/jra/create',
                '/notification',
                '/notification/unread-count',
                '/notification/dropdown',
                '/notification/feed',
                '/berita-acara',
                '/penilaian',
                '/spt',
                '/arsip',
                '/arsip/datatable',
                '/audit-log/access',
                '/audit-log/access/datatable',
                '/audit-log/activity',
                '/audit-log/activity/chart-data',
                '/audit-log/activity/datatable',
                '/system-cleanse',
            ],
            'Admin_Pemkab' => [
                '/pengawasan',
            ],
            'Kepala_Bidang' => [
                '/dashboard/kabid-chart-data',
            ],
            'Pimpinan' => [
                '/spt/create',
            ],
            'Arsiparis' => [
                '/arsip/create',
                '/berita-acara/create',
            ],
        ];

        foreach ($roleEndpoints as $role => $uris) {
            $session = $this->sess($role);
            foreach ($uris as $uri) {
                $res    = $this->withSession($session)->get($uri);
                $status = $res->response()->getStatusCode();
                $this->assertLessThan(400, $status, "Authenticated ({$role}) GET {$uri} returned HTTP {$status}");
            }
        }
    }

    public function testLoginProcessAcceptsEmailAndReturnsJsonWhenRequested(): void
    {
        $db       = $this->db();
        $idUser   = $this->uuidv4();
        $roleId   = $this->getOrCreateRoleId('Super_Admin');
        $email    = 'swagger_login_' . substr($idUser, 0, 6) . '@buleleng.go.id';
        $password = 'SwaggerPass123!';

        $this->createdUserIds[] = $idUser;

        $db->table('users')->insert([
            'id_user'             => $idUser,
            'nama'                => 'Swagger Login Tester',
            'email'               => $email,
            'password'            => password_hash($password, PASSWORD_DEFAULT),
            'is_active'           => 1,
            'is_default_password' => 0,
        ]);
        $db->table('user_roles')->insert([
            'id_user' => $idUser,
            'id_role' => $roleId,
        ]);

        // 1. Missing credentials -> 400 JSON
        $resEmpty = $this->withHeaders(['Accept' => 'application/json'])
            ->post('/login/process', ['email' => '', 'password' => '']);
        $resEmpty->assertStatus(400);
        $jsonEmpty = json_decode((string) $resEmpty->response()->getBody(), true);
        $this->assertSame('error', $jsonEmpty['status'] ?? null);

        // 2. Wrong password -> 401 JSON
        $resWrong = $this->withHeaders(['Accept' => 'application/json'])
            ->post('/login/process', ['email' => $email, 'password' => 'WrongPass']);
        $resWrong->assertStatus(401);
        $jsonWrong = json_decode((string) $resWrong->response()->getBody(), true);
        $this->assertSame('error', $jsonWrong['status'] ?? null);

        // 3. Valid credentials -> 200 JSON
        $resOk = $this->withHeaders(['Accept' => 'application/json'])
            ->post('/login/process', ['email' => $email, 'password' => $password]);
        $resOk->assertOK();
        $jsonOk = json_decode((string) $resOk->response()->getBody(), true);
        $this->assertSame('success', $jsonOk['status'] ?? null);
        $this->assertSame($email, $jsonOk['user']['email'] ?? null);
    }
}
