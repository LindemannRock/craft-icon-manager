<?php
/**
 * Icon Manager settings installation fixture.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Fixtures;

use lindemannrock\iconmanager\migrations\Install;

/**
 * Runs the real settings definitions and seed in a connection-owned temporary table.
 *
 * @since 5.18.0
 */
final class SettingsInstall extends Install
{
    public function installSettings(): void
    {
        $this->createTables();
    }

    public function createTable($table, $columns, $options = null): void
    {
        if ($table !== '{{%iconmanager_settings}}') {
            return;
        }
        $sql = $this->db->createCommand()->createTable($table, $columns, $options)->getSql();
        $sql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $sql, 1);
        if (!is_string($sql) || !str_starts_with($sql, 'CREATE TEMPORARY TABLE ')) {
            throw new \RuntimeException('Unable to create the temporary settings fixture.');
        }
        $this->db->createCommand($sql)->execute();
    }

    public function insert($table, $columns): void
    {
        if ($table === '{{%iconmanager_settings}}') {
            $this->db->createCommand()->insert($table, $columns)->execute();
        }
    }
}
