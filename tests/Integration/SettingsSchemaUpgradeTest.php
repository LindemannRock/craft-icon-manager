<?php
/**
 * Icon Manager settings schema upgrade behavior.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use craft\db\Connection;
use lindemannrock\iconmanager\migrations\m261211_120000_update_icon_set_settings;
use lindemannrock\iconmanager\tests\Fixtures\SettingsInstall;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Upgrades connection-owned settings tables while preserving retained data.
 *
 * @since 5.18.0
 */
final class SettingsSchemaUpgradeTest extends TestCase
{
    private const TABLE = '{{%iconmanager_settings}}';

    public function testLegacySettingsGainNullableFolderAndLoseOnlyRetiredColumns(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $db->createCommand()->dropColumn(self::TABLE, 'iconSetsFolderUid')->execute();
            $this->seedRetainedSettings($db);
            $before = $this->row($db);
            $retainedSchema = $db->getTableSchema(self::TABLE, true)->columns;
            $this->addRetiredColumns($db);

            $this->upgrade($db);

            $after = $this->row($db);
            self::assertArrayHasKey('iconSetsFolderUid', $after);
            self::assertNull($after['iconSetsFolderUid']);
            unset($after['iconSetsFolderUid']);
            self::assertSame($before, $after);
            $schema = $db->getTableSchema(self::TABLE, true);
            self::assertTrue($schema->columns['iconSetsFolderUid']->allowNull);
            self::assertNull($schema->columns['iconSetsFolderUid']->defaultValue);
            self::assertSame('string', $schema->columns['iconSetsFolderUid']->type);
            self::assertSame(255, $schema->columns['iconSetsFolderUid']->size);
            foreach ($retainedSchema as $name => $column) {
                self::assertEquals($column, $schema->columns[$name]);
            }
        });
    }

    public function testExistingFolderAndEveryRetainedValueSurviveCleanupAndRepeatUpgrade(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $this->seedRetainedSettings($db);
            $db->createCommand()->update(self::TABLE, ['iconSetsFolderUid' => '329a41b5-65e5-436b-bd95-85b228442c75'], ['id' => 1])->execute();
            $before = $this->row($db);
            $schemaBefore = $db->getTableSchema(self::TABLE, true)->columns;
            $this->addRetiredColumns($db);

            $this->upgrade($db);
            self::assertSame($before, $this->row($db));
            self::assertEquals($schemaBefore, $db->getTableSchema(self::TABLE, true)->columns);

            $this->upgrade($db);
            self::assertSame($before, $this->row($db));
            self::assertEquals($schemaBefore, $db->getTableSchema(self::TABLE, true)->columns);
        });
    }

    public function testCleanInstalledSettingsAreUnchangedByRepeatedUpgrade(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $before = $this->row($db);
            $schemaBefore = $db->getTableSchema(self::TABLE, true)->columns;
            $this->upgrade($db);
            $this->upgrade($db);
            self::assertSame($before, $this->row($db));
            self::assertEquals($schemaBefore, $db->getTableSchema(self::TABLE, true)->columns);
        });
    }

    public function testPartiallyCleanedSettingsResumeWithoutChangingTheSavedFolder(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $this->seedRetainedSettings($db);
            $db->createCommand()->update(self::TABLE, ['iconSetsFolderUid' => '329a41b5-65e5-436b-bd95-85b228442c75'], ['id' => 1])->execute();
            $before = $this->row($db);
            $schemaBefore = $db->getTableSchema(self::TABLE, true)->columns;
            $this->addRetiredColumns($db);
            foreach (['enableOptimization', 'backupPath', 'scanComments', 'optimizeRemoveComments'] as $name) {
                $db->createCommand()->dropColumn(self::TABLE, $name)->execute();
            }

            $this->upgrade($db);

            self::assertSame($before, $this->row($db));
            self::assertEquals($schemaBefore, $db->getTableSchema(self::TABLE, true)->columns);
        });
    }

    public function testDowngradeRefusesToRecreateRetiredSettingsOrRemoveFolderData(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $this->seedRetainedSettings($db);
            $db->createCommand()->update(self::TABLE, ['iconSetsFolderUid' => '329a41b5-65e5-436b-bd95-85b228442c75'], ['id' => 1])->execute();
            $before = $this->row($db);
            $schemaBefore = $db->getTableSchema(self::TABLE, true)->columns;
            $migration = new m261211_120000_update_icon_set_settings(['db' => $db]);

            self::assertFalse($migration->down(true));

            self::assertSame($before, $this->row($db));
            self::assertEquals($schemaBefore, $db->getTableSchema(self::TABLE, true)->columns);
        });
    }

    private function upgrade(Connection $db): void
    {
        $migration = new m261211_120000_update_icon_set_settings(['db' => $db]);
        ob_start();
        try {
            self::assertTrue($migration->up(true));
        } finally {
            ob_end_clean();
        }
        $schema = $db->getTableSchema(self::TABLE, true);
        self::assertNotNull($schema);
        foreach ($this->retiredDefinitions($db) as $name => $definition) {
            self::assertArrayNotHasKey($name, $schema->columns);
        }
    }

    private function seedRetainedSettings(Connection $db): void
    {
        $db->createCommand()->update(self::TABLE, [
            'pluginName' => 'Preserved icon library',
            'iconSetsPath' => '@storage/preserved-icons',
            'iconSetsVolumeUid' => '225139c9-6572-4073-aa97-e0507cf98f51',
            'enableCache' => false,
            'cacheDuration' => 172800,
            'cacheStorageMethod' => 'redis',
            'enabledIconTypes' => '{"svg-folder":true,"svg-sprite":false,"font-awesome":true}',
            'logLevel' => 'warning',
            'itemsPerPage' => 75,
            'timeFormat' => '24',
            'monthFormat' => 'short',
            'dateOrder' => 'dmy',
            'dateSeparator' => '/',
            'showSeconds' => true,
            'dateCreated' => '2026-01-02 03:04:05',
            'dateUpdated' => '2026-02-03 04:05:06',
            'uid' => '878ed95c-722f-461d-bbaf-a18d700848df',
        ], ['id' => 1])->execute();
    }

    private function row(Connection $db): array
    {
        $rows = $db->createCommand('SELECT * FROM ' . self::TABLE)->queryAll();
        self::assertCount(1, $rows);
        return $rows[0];
    }

    private function addRetiredColumns(Connection $db): void
    {
        $definitions = $this->retiredDefinitions($db);
        self::assertCount(45, $definitions);
        foreach ($definitions as $name => $definition) {
            $db->createCommand()->addColumn(self::TABLE, $name, (string)$definition)->execute();
        }
        $db->getSchema()->refresh();
        $schema = $db->getTableSchema(self::TABLE, true);
        foreach ($definitions as $name => $definition) {
            self::assertArrayHasKey($name, $schema->columns);
        }
    }

    /** @return array<string, \yii\db\ColumnSchemaBuilder> */
    private function retiredDefinitions(Connection $db): array
    {
        $migration = new SettingsInstall(['db' => $db]);
        return [
            'enableOptimization' => $migration->boolean()->notNull()->defaultValue(true),
            'enableOptimizationBackup' => $migration->boolean()->notNull()->defaultValue(true),
            'backupPath' => $migration->string()->notNull()->defaultValue('@storage/icon-manager/backups'),
            'backupVolumeUid' => $migration->string()->null(),
            'scanClipPaths' => $migration->boolean()->notNull()->defaultValue(true),
            'scanMasks' => $migration->boolean()->notNull()->defaultValue(true),
            'scanFilters' => $migration->boolean()->notNull()->defaultValue(true),
            'scanComments' => $migration->boolean()->notNull()->defaultValue(true),
            'scanInlineStyles' => $migration->boolean()->notNull()->defaultValue(true),
            'scanLargeFiles' => $migration->boolean()->notNull()->defaultValue(true),
            'scanWidthHeight' => $migration->boolean()->notNull()->defaultValue(true),
            'scanWidthHeightWithViewBox' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeAllowRiskyRules' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeConvertColorsToHex' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeConvertCssClasses' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeConvertEmptyTags' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeConvertInlineStyles' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeFixAttributeNames' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeFlattenGroups' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeMinifyCoordinates' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeMinifyTransformations' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveAriaAndRole' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeRemoveComments' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveDataAttributes' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeRemoveDefaultAttributes' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveDeprecatedAttributes' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveDoctype' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveDuplicateElements' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveEmptyGroups' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveEnableBackground' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveEmptyAttributes' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveEmptyTextElements' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveInkscapeFootprints' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveInvisibleCharacters' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveMetadata' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveNonStandardAttributes' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeRemoveNonStandardTags' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeRemoveTitleAndDesc' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeRemoveUnsafeElements' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveWhitespace' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveUnusedNamespaces' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveUnusedMasks' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeRemoveWidthHeight' => $migration->boolean()->notNull()->defaultValue(true),
            'optimizeScopeSvgStyles' => $migration->boolean()->notNull()->defaultValue(false),
            'optimizeSortAttributes' => $migration->boolean()->notNull()->defaultValue(true),
        ];
    }
}
