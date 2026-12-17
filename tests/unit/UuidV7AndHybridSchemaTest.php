<?php

namespace Tests\Unit;

use App\Models\OpdModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;

class UuidV7AndHybridSchemaTest extends CIUnitTestCase
{
    public function testGenerateUuidv7MatchesRfc9562AndIsTimeOrdered(): void
    {
        helper('uuid');

        $beforeMs = floor(microtime(true) * 1000.0) - 2000.0;
        $uuids    = [];
        for ($i = 0; $i < 500; $i++) {
            $u = generate_uuidv7();
            $this->assertTrue(is_valid_uuidv7($u), "UUID tidak valid sebagai UUID v7: {$u}");
            $uuids[] = $u;
        }
        $afterMs = floor(microtime(true) * 1000.0) + 2000.0;

        // Harus unik 100%
        $this->assertCount(500, array_unique($uuids));

        // Harus terurut ketat (monotonik naik)
        for ($i = 1; $i < count($uuids); $i++) {
            $this->assertLessThan(0, strcmp($uuids[$i - 1], $uuids[$i]), 'UUID v7 harus monotonik naik');
        }

        // Ekstraksi 48-bit timestamp milidetik dari UUID pertama harus cocok dengan waktu saat ini
        $hex12 = str_replace('-', '', substr($uuids[0], 0, 13));
        $tsMs  = (float) hexdec($hex12);
        $this->assertGreaterThanOrEqual($beforeMs, $tsMs);
        $this->assertLessThanOrEqual($afterMs, $tsMs);
    }

    public function testHybridPrimaryKeysAndForeignKeysInTestsSchema(): void
    {
        $db = \Config\Database::connect('tests');
        $dbName = $db->getDatabase();

        $rows = $db->query(
            "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_KEY = 'PRI'",
            [$dbName]
        )->getResultArray();

        $pkMap = [];
        foreach ($rows as $r) {
            $pkMap[$r['TABLE_NAME']] = $r;
        }

        // 6 Tabel UUID v7
        foreach (['users', 'arsip', 'spt', 'spt_assignments', 'berita_acara', 'notifications'] as $uuidTable) {
            $this->assertArrayHasKey($uuidTable, $pkMap);
            $this->assertSame('varchar(36)', strtolower($pkMap[$uuidTable]['COLUMN_TYPE']), "{$uuidTable} PK harus varchar(36)");
            $this->assertStringNotContainsString('auto_increment', strtolower($pkMap[$uuidTable]['EXTRA']));
        }

        // 6 Tabel Master & Konfigurasi INT UNSIGNED AUTO_INCREMENT
        foreach (['roles', 'opd', 'bidang', 'kode_klasifikasi', 'jra', 'website_settings'] as $intTable) {
            $this->assertArrayHasKey($intTable, $pkMap);
            $this->assertStringContainsString('int', strtolower($pkMap[$intTable]['COLUMN_TYPE']), "{$intTable} PK harus int unsigned");
            $this->assertStringContainsString('unsigned', strtolower($pkMap[$intTable]['COLUMN_TYPE']));
            $this->assertStringContainsString('auto_increment', strtolower($pkMap[$intTable]['EXTRA']));
        }

        // 2 Tabel Log BIGINT UNSIGNED AUTO_INCREMENT
        foreach (['activity_log', 'access_log'] as $logTable) {
            $this->assertArrayHasKey($logTable, $pkMap);
            $this->assertStringContainsString('bigint', strtolower($pkMap[$logTable]['COLUMN_TYPE']));
            $this->assertStringContainsString('unsigned', strtolower($pkMap[$logTable]['COLUMN_TYPE']));
            $this->assertStringContainsString('auto_increment', strtolower($pkMap[$logTable]['EXTRA']));
        }
    }

    public function testModelsInsertHybridIdsCorrectly(): void
    {
        helper('uuid');
        $db = \Config\Database::connect('tests');
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        foreach (['user_roles', 'users', 'opd', 'roles'] as $t) {
            $db->query("TRUNCATE TABLE `{$t}`");
        }
        $db->query('SET FOREIGN_KEY_CHECKS=1');

        $roleModel = new RoleModel($db);
        $roleId    = $roleModel->insert(['nama_role' => 'Arsiparis']);
        $this->assertIsNumeric($roleId);
        $this->assertGreaterThan(0, (int) $roleId);

        $opdModel = new OpdModel($db);
        $opdId    = $opdModel->insert(['nama_opd' => 'Dinas Uji Hybrid']);
        $this->assertIsNumeric($opdId);
        $this->assertGreaterThan(0, (int) $opdId);

        $userModel = new UserModel($db);
        $userModel->insert([
            'nama'     => 'Tester Hybrid',
            'email'    => 'tester.hybrid@siama.test',
            'password' => password_hash('Admin123!', PASSWORD_DEFAULT),
            'id_opd'   => (int) $opdId,
        ]);
        $user = $userModel->where('email', 'tester.hybrid@siama.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(is_valid_uuidv7((string) $user['id_user']), 'User PK harus UUID v7');
        $this->assertSame((string) $opdId, (string) $user['id_opd']);
    }
}
