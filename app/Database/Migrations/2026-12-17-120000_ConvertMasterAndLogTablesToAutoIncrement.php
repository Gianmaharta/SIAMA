<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConvertMasterAndLogTablesToAutoIncrement extends Migration
{
    public function up()
    {
        $dbName = $this->db->getDatabase();
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $this->convertRoles($dbName);
            $this->convertOpd($dbName);
            $this->convertBidang($dbName);
            $this->convertKodeKlasifikasi($dbName);
            $this->convertJra($dbName);
            $this->convertLogTable($dbName, 'activity_log');
            $this->convertLogTable($dbName, 'access_log');
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    public function down()
    {
        // Konversi Hybrid PK bersifat satu arah (idempoten) untuk mempertahankan integritas data produksi.
    }

    private function isAutoIncrementInt(string $dbName, string $table, string $column): bool
    {
        $row = $this->db->query(
            'SELECT DATA_TYPE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$dbName, $table, $column]
        )->getRowArray();

        if (!$row) {
            return true;
        }

        $type  = strtolower((string) ($row['DATA_TYPE'] ?? ''));
        $extra = strtolower((string) ($row['EXTRA'] ?? ''));

        return in_array($type, ['int', 'bigint'], true) && str_contains($extra, 'auto_increment');
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        if ($this->db->fieldExists($column, $table)) {
            $this->db->query("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        }
    }

    private function dropForeignKeysReferencing(string $dbName, string $referencedTable): void
    {
        $rows = $this->db->query(
            'SELECT DISTINCT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = ?',
            [$dbName, $referencedTable]
        )->getResultArray();

        foreach ($rows as $r) {
            $this->db->query("ALTER TABLE `{$r['TABLE_NAME']}` DROP FOREIGN KEY `{$r['CONSTRAINT_NAME']}`");
        }
    }

    private function dropForeignKeysOnColumn(string $dbName, string $table, string $column): void
    {
        $rows = $this->db->query(
            'SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$dbName, $table, $column]
        )->getResultArray();

        foreach ($rows as $r) {
            $this->db->query("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$r['CONSTRAINT_NAME']}`");
        }
    }

    private function convertRoles(string $dbName): void
    {
        if (!$this->db->tableExists('roles') || $this->isAutoIncrementInt($dbName, 'roles', 'id_role')) {
            return;
        }

        $this->dropForeignKeysReferencing($dbName, 'roles');

        // Deduplikasi nama_role bila terdapat duplikat UUID untuk nama_role yang sama
        $roles = $this->db->table('roles')->select('id_role, nama_role')->orderBy('nama_role', 'ASC')->orderBy('id_role', 'ASC')->get()->getResultArray();
        $canonicalByName = [];
        $dupToCanonical  = [];
        foreach ($roles as $role) {
            $name = (string) $role['nama_role'];
            $id   = (string) $role['id_role'];
            if (!isset($canonicalByName[$name])) {
                $canonicalByName[$name] = $id;
            } else {
                $dupToCanonical[$id] = $canonicalByName[$name];
            }
        }

        if (!empty($dupToCanonical) && $this->db->tableExists('user_roles')) {
            foreach ($dupToCanonical as $oldId => $canonId) {
                $this->db->table('user_roles')->where('id_role', $oldId)->update(['id_role' => $canonId]);
            }
            // Hapus duplikat baris (id_user, id_role) di user_roles
            $urRows = $this->db->table('user_roles')->get()->getResultArray();
            $seen   = [];
            $unique = [];
            foreach ($urRows as $ur) {
                $key = $ur['id_user'] . '|' . $ur['id_role'];
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $unique[]   = $ur;
                }
            }
            if (count($unique) !== count($urRows)) {
                $this->db->table('user_roles')->truncate();
                if (!empty($unique)) {
                    $this->db->table('user_roles')->insertBatch($unique);
                }
            }
            foreach (array_keys($dupToCanonical) as $dupId) {
                $this->db->table('roles')->where('id_role', $dupId)->delete();
            }
        }

        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_roles`');
        $this->db->query('CREATE TEMPORARY TABLE `_pk_map_roles` (`new_id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $this->db->query("INSERT INTO `_pk_map_roles` (`old_id`) SELECT `id_role` FROM `roles` ORDER BY FIELD(`nama_role`, 'Super_Admin', 'Admin_Pemkab', 'Pimpinan', 'Admin_OPD', 'Kepala_Bidang', 'Arsiparis'), `nama_role` ASC");

        // Update tabel child: user_roles
        if ($this->db->tableExists('user_roles')) {
            $this->dropColumnIfExists('user_roles', '_new_id_role');
            $this->db->query('ALTER TABLE `user_roles` ADD COLUMN `_new_id_role` INT UNSIGNED NULL');
            $this->db->query('UPDATE `user_roles` c JOIN `_pk_map_roles` m ON c.`id_role` = m.`old_id` SET c.`_new_id_role` = m.`new_id`');
            $this->db->query('DELETE FROM `user_roles` WHERE `_new_id_role` IS NULL');
            $this->db->query('ALTER TABLE `user_roles` DROP COLUMN `id_role`, CHANGE COLUMN `_new_id_role` `id_role` INT UNSIGNED NOT NULL');
        }

        $this->dropColumnIfExists('roles', '_new_id');
        $this->db->query('ALTER TABLE `roles` ADD COLUMN `_new_id` INT UNSIGNED NULL');
        $this->db->query('UPDATE `roles` p JOIN `_pk_map_roles` m ON p.`id_role` = m.`old_id` SET p.`_new_id` = m.`new_id`');
        $this->db->query('ALTER TABLE `roles` DROP PRIMARY KEY, DROP COLUMN `id_role`, CHANGE COLUMN `_new_id` `id_role` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id_role`)');
        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_roles`');
    }

    private function convertOpd(string $dbName): void
    {
        if (!$this->db->tableExists('opd') || $this->isAutoIncrementInt($dbName, 'opd', 'id_opd')) {
            return;
        }

        $this->dropForeignKeysReferencing($dbName, 'opd');

        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_opd`');
        $this->db->query('CREATE TEMPORARY TABLE `_pk_map_opd` (`new_id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $this->db->query('INSERT INTO `_pk_map_opd` (`old_id`) SELECT `id_opd` FROM `opd` ORDER BY `kode_opd` ASC, `nama_opd` ASC');

        // Tentukan fallback ID untuk baris orphan (misalnya sisa Kominfo legacy di spt/arsip/berita_acara)
        $fallbackRow = $this->db->query(
            "SELECT m.`new_id` FROM `_pk_map_opd` m JOIN `opd` o ON o.`id_opd` = m.`old_id` WHERE o.`kode_opd` IN ('75010309', 'OPD-001') LIMIT 1"
        )->getRowArray();
        if (!$fallbackRow) {
            $fallbackRow = $this->db->query('SELECT MIN(`new_id`) AS `new_id` FROM `_pk_map_opd`')->getRowArray();
        }
        $fallbackOpdId = (int) ($fallbackRow['new_id'] ?? 1);

        $childSpecs = [
            ['table' => 'bidang',       'nullable' => false],
            ['table' => 'users',        'nullable' => true],
            ['table' => 'spt',          'nullable' => false],
            ['table' => 'arsip',        'nullable' => false],
            ['table' => 'berita_acara', 'nullable' => false],
        ];

        foreach ($childSpecs as $spec) {
            $t = $spec['table'];
            if (!$this->db->tableExists($t)) {
                continue;
            }
            $this->dropForeignKeysOnColumn($dbName, $t, 'id_opd');
            $this->dropColumnIfExists($t, '_new_id_opd');
            $this->db->query("ALTER TABLE `{$t}` ADD COLUMN `_new_id_opd` INT UNSIGNED NULL");
            $this->db->query("UPDATE `{$t}` c JOIN `_pk_map_opd` m ON c.`id_opd` = m.`old_id` SET c.`_new_id_opd` = m.`new_id`");

            if (!$spec['nullable']) {
                $this->db->query("UPDATE `{$t}` SET `_new_id_opd` = ? WHERE `_new_id_opd` IS NULL", [$fallbackOpdId]);
                $this->db->query("ALTER TABLE `{$t}` DROP COLUMN `id_opd`, CHANGE COLUMN `_new_id_opd` `id_opd` INT UNSIGNED NOT NULL");
            } else {
                $this->db->query("ALTER TABLE `{$t}` DROP COLUMN `id_opd`, CHANGE COLUMN `_new_id_opd` `id_opd` INT UNSIGNED NULL");
            }
        }

        $this->dropColumnIfExists('opd', '_new_id');
        $this->db->query('ALTER TABLE `opd` ADD COLUMN `_new_id` INT UNSIGNED NULL');
        $this->db->query('UPDATE `opd` p JOIN `_pk_map_opd` m ON p.`id_opd` = m.`old_id` SET p.`_new_id` = m.`new_id`');
        $this->db->query('ALTER TABLE `opd` DROP PRIMARY KEY, DROP COLUMN `id_opd`, CHANGE COLUMN `_new_id` `id_opd` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id_opd`)');
        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_opd`');
    }

    private function convertBidang(string $dbName): void
    {
        if (!$this->db->tableExists('bidang') || $this->isAutoIncrementInt($dbName, 'bidang', 'id_bidang')) {
            return;
        }

        $this->dropForeignKeysReferencing($dbName, 'bidang');

        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_bidang`');
        $this->db->query('CREATE TEMPORARY TABLE `_pk_map_bidang` (`new_id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $this->db->query('INSERT INTO `_pk_map_bidang` (`old_id`) SELECT `id_bidang` FROM `bidang` ORDER BY `id_opd` ASC, `nama_bidang` ASC');

        foreach (['users', 'spt', 'spt_pelaksana', 'arsip'] as $t) {
            if (!$this->db->tableExists($t)) {
                continue;
            }
            $this->dropForeignKeysOnColumn($dbName, $t, 'id_bidang');
            $this->dropColumnIfExists($t, '_new_id_bidang');
            $this->db->query("ALTER TABLE `{$t}` ADD COLUMN `_new_id_bidang` INT UNSIGNED NULL");
            $this->db->query("UPDATE `{$t}` c JOIN `_pk_map_bidang` m ON c.`id_bidang` = m.`old_id` SET c.`_new_id_bidang` = m.`new_id`");
            $this->db->query("ALTER TABLE `{$t}` DROP COLUMN `id_bidang`, CHANGE COLUMN `_new_id_bidang` `id_bidang` INT UNSIGNED NULL");
        }

        $this->dropColumnIfExists('bidang', '_new_id');
        $this->db->query('ALTER TABLE `bidang` ADD COLUMN `_new_id` INT UNSIGNED NULL');
        $this->db->query('UPDATE `bidang` p JOIN `_pk_map_bidang` m ON p.`id_bidang` = m.`old_id` SET p.`_new_id` = m.`new_id`');
        $this->db->query('ALTER TABLE `bidang` DROP PRIMARY KEY, DROP COLUMN `id_bidang`, CHANGE COLUMN `_new_id` `id_bidang` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id_bidang`)');
        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_bidang`');
    }

    private function convertKodeKlasifikasi(string $dbName): void
    {
        if (!$this->db->tableExists('kode_klasifikasi') || $this->isAutoIncrementInt($dbName, 'kode_klasifikasi', 'id_kode_klasifikasi')) {
            return;
        }

        $this->dropForeignKeysReferencing($dbName, 'kode_klasifikasi');

        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_klas`');
        $this->db->query('CREATE TEMPORARY TABLE `_pk_map_klas` (`new_id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $this->db->query('INSERT INTO `_pk_map_klas` (`old_id`) SELECT `id_kode_klasifikasi` FROM `kode_klasifikasi` ORDER BY `kode` ASC');

        if ($this->db->tableExists('jra')) {
            $this->dropForeignKeysOnColumn($dbName, 'jra', 'id_kode_klasifikasi');
            $this->dropColumnIfExists('jra', '_new_id_klas');
            $this->db->query('ALTER TABLE `jra` ADD COLUMN `_new_id_klas` INT UNSIGNED NULL');
            $this->db->query('UPDATE `jra` c JOIN `_pk_map_klas` m ON c.`id_kode_klasifikasi` = m.`old_id` SET c.`_new_id_klas` = m.`new_id`');
            $this->db->query('DELETE FROM `jra` WHERE `_new_id_klas` IS NULL');
            $this->db->query('ALTER TABLE `jra` DROP COLUMN `id_kode_klasifikasi`, CHANGE COLUMN `_new_id_klas` `id_kode_klasifikasi` INT UNSIGNED NOT NULL');
        }

        if ($this->db->tableExists('arsip')) {
            $this->dropForeignKeysOnColumn($dbName, 'arsip', 'id_kode_klasifikasi');
            $this->dropColumnIfExists('arsip', '_new_id_klas');
            $this->db->query('ALTER TABLE `arsip` ADD COLUMN `_new_id_klas` INT UNSIGNED NULL');
            $this->db->query('UPDATE `arsip` c JOIN `_pk_map_klas` m ON c.`id_kode_klasifikasi` = m.`old_id` SET c.`_new_id_klas` = m.`new_id`');
            $this->db->query('ALTER TABLE `arsip` DROP COLUMN `id_kode_klasifikasi`, CHANGE COLUMN `_new_id_klas` `id_kode_klasifikasi` INT UNSIGNED NULL');
        }

        $this->dropColumnIfExists('kode_klasifikasi', '_new_id');
        $this->db->query('ALTER TABLE `kode_klasifikasi` ADD COLUMN `_new_id` INT UNSIGNED NULL');
        $this->db->query('UPDATE `kode_klasifikasi` p JOIN `_pk_map_klas` m ON p.`id_kode_klasifikasi` = m.`old_id` SET p.`_new_id` = m.`new_id`');
        $this->db->query('ALTER TABLE `kode_klasifikasi` DROP PRIMARY KEY, DROP COLUMN `id_kode_klasifikasi`, CHANGE COLUMN `_new_id` `id_kode_klasifikasi` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id_kode_klasifikasi`)');
        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_klas`');

        if ($this->db->tableExists('jra')) {
            $this->db->query('ALTER TABLE `jra` ADD INDEX `idx_jra_id_kode_klasifikasi` (`id_kode_klasifikasi`)');
            $this->db->query('ALTER TABLE `jra` ADD CONSTRAINT `jra_id_kode_klasifikasi_foreign` FOREIGN KEY (`id_kode_klasifikasi`) REFERENCES `kode_klasifikasi` (`id_kode_klasifikasi`) ON DELETE CASCADE ON UPDATE CASCADE');
        }
    }

    private function convertJra(string $dbName): void
    {
        if (!$this->db->tableExists('jra') || $this->isAutoIncrementInt($dbName, 'jra', 'id_jra')) {
            return;
        }

        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_jra`');
        $this->db->query('CREATE TEMPORARY TABLE `_pk_map_jra` (`new_id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $this->db->query('INSERT INTO `_pk_map_jra` (`old_id`) SELECT `id_jra` FROM `jra` ORDER BY `id_kode_klasifikasi` ASC, `created_at` ASC');

        $this->dropColumnIfExists('jra', '_new_id');
        $this->db->query('ALTER TABLE `jra` ADD COLUMN `_new_id` INT UNSIGNED NULL');
        $this->db->query('UPDATE `jra` p JOIN `_pk_map_jra` m ON p.`id_jra` = m.`old_id` SET p.`_new_id` = m.`new_id`');
        $this->db->query('ALTER TABLE `jra` DROP PRIMARY KEY, DROP COLUMN `id_jra`, CHANGE COLUMN `_new_id` `id_jra` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id_jra`)');
        $this->db->query('DROP TEMPORARY TABLE IF EXISTS `_pk_map_jra`');
    }

    private function convertLogTable(string $dbName, string $table): void
    {
        if (!$this->db->tableExists($table) || $this->isAutoIncrementInt($dbName, $table, 'id')) {
            return;
        }

        $tmp = '_pk_map_' . $table;
        $this->db->query("DROP TEMPORARY TABLE IF EXISTS `{$tmp}`");
        $this->db->query("CREATE TEMPORARY TABLE `{$tmp}` (`new_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `old_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL, UNIQUE KEY `uq_old` (`old_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $this->db->query("INSERT INTO `{$tmp}` (`old_id`) SELECT `id` FROM `{$table}` ORDER BY `created_at` ASC, `id` ASC");

        $this->dropColumnIfExists($table, '_new_id');
        $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `_new_id` BIGINT UNSIGNED NULL");
        $this->db->query("UPDATE `{$table}` p JOIN `{$tmp}` m ON p.`id` = m.`old_id` SET p.`_new_id` = m.`new_id`");
        $this->db->query("ALTER TABLE `{$table}` DROP PRIMARY KEY, DROP COLUMN `id`, CHANGE COLUMN `_new_id` `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id`)");
        $this->db->query("DROP TEMPORARY TABLE IF EXISTS `{$tmp}`");
    }
}
