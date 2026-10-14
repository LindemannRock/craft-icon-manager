<?php
/**
 * Icon Manager settings persistence tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\db\Connection;
use lindemannrock\iconmanager\models\Settings;
use lindemannrock\iconmanager\tests\Fixtures\SettingsInstall;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Protects fresh installations and existing settings rows during feature retirement.
 *
 * @since 5.18.0
 */
final class SettingsPersistenceTest extends TestCase
{
    /** @var list<string> */
    private const RETIRED_COLUMNS = [
        'enableOptimization',
        'enableOptimizationBackup',
        'backupPath',
        'backupVolumeUid',
        'scanClipPaths',
        'scanMasks',
        'scanFilters',
        'scanComments',
        'scanInlineStyles',
        'scanLargeFiles',
        'scanWidthHeight',
        'scanWidthHeightWithViewBox',
        'optimizeAllowRiskyRules',
        'optimizeConvertColorsToHex',
        'optimizeConvertCssClasses',
        'optimizeConvertEmptyTags',
        'optimizeConvertInlineStyles',
        'optimizeFixAttributeNames',
        'optimizeFlattenGroups',
        'optimizeMinifyCoordinates',
        'optimizeMinifyTransformations',
        'optimizeRemoveAriaAndRole',
        'optimizeRemoveComments',
        'optimizeRemoveDataAttributes',
        'optimizeRemoveDefaultAttributes',
        'optimizeRemoveDeprecatedAttributes',
        'optimizeRemoveDoctype',
        'optimizeRemoveDuplicateElements',
        'optimizeRemoveEmptyGroups',
        'optimizeRemoveEnableBackground',
        'optimizeRemoveEmptyAttributes',
        'optimizeRemoveEmptyTextElements',
        'optimizeRemoveInkscapeFootprints',
        'optimizeRemoveInvisibleCharacters',
        'optimizeRemoveMetadata',
        'optimizeRemoveNonStandardAttributes',
        'optimizeRemoveNonStandardTags',
        'optimizeRemoveTitleAndDesc',
        'optimizeRemoveUnsafeElements',
        'optimizeRemoveWhitespace',
        'optimizeRemoveUnusedNamespaces',
        'optimizeRemoveUnusedMasks',
        'optimizeRemoveWidthHeight',
        'optimizeScopeSvgStyles',
        'optimizeSortAttributes',
    ];

    public function testFreshInstallSettingsSaveWithoutRetiredSvgManagementColumns(): void
    {
        $this->withSettingsTable(function(Connection $db): void {
            $schema = $db->getTableSchema('{{%iconmanager_settings}}', true);
            self::assertNotNull($schema);
            $settings = Settings::loadFromDatabase();
            foreach (self::RETIRED_COLUMNS as $column) {
                self::assertArrayNotHasKey($column, $schema->columns);
                self::assertFalse($settings->hasProperty($column));
            }
            $settings->pluginName = 'Temporary Icon Library';
            $settings->enableCache = false;
            self::assertTrue($settings->saveToDatabase());
            $reloaded = Settings::loadFromDatabase();
            self::assertSame('Temporary Icon Library', $reloaded->pluginName);
            self::assertFalse($reloaded->enableCache);
        });
    }

    public function testExistingExtraColumnsRemainUntouchedDuringSettingsLoadAndSave(): void
    {
        $this->withSettingsTable(function(Connection $db): void {
            $db->createCommand()->addColumn('{{%iconmanager_settings}}', 'optimizeRemoveComments', 'boolean NOT NULL DEFAULT 0')->execute();
            $db->createCommand()->addColumn('{{%iconmanager_settings}}', 'scanComments', 'boolean NOT NULL DEFAULT 1')->execute();
            $db->createCommand()->addColumn('{{%iconmanager_settings}}', 'enableOptimization', 'boolean NOT NULL DEFAULT 1')->execute();
            $db->createCommand()->addColumn('{{%iconmanager_settings}}', 'backupPath', 'varchar(255) NULL')->execute();
            $db->createCommand()->update('{{%iconmanager_settings}}', ['backupPath' => '@storage/existing-backups'], ['id' => 1])->execute();
            $db->getSchema()->refresh();

            $settings = Settings::loadFromDatabase();
            self::assertFalse($settings->hasProperty('optimizeRemoveComments'));
            self::assertFalse($settings->hasProperty('backupPath'));
            self::assertFalse($settings->hasProperty('scanComments'));
            self::assertFalse($settings->hasProperty('enableOptimization'));
            $settings->enableCache = false;
            self::assertTrue($settings->saveToDatabase(['enableCache']));

            $row = $db->createCommand('SELECT * FROM {{%iconmanager_settings}} WHERE [[id]] = 1')->queryOne();
            self::assertIsArray($row);
            self::assertSame('@storage/existing-backups', $row['backupPath']);
            self::assertSame(0, (int)$row['optimizeRemoveComments']);
            self::assertSame(0, (int)$row['enableCache']);
            self::assertSame(1, (int)$row['scanComments']);
            self::assertSame(1, (int)$row['enableOptimization']);
        });
    }

    private function withSettingsTable(callable $test): void
    {
        $original = Craft::$app->getDb();
        $db = new Connection([
            'dsn' => $original->dsn,
            'username' => $original->username,
            'password' => $original->password,
            'charset' => $original->charset,
            'tablePrefix' => 'imtest_' . bin2hex(random_bytes(8)) . '_',
            'enableSchemaCache' => false,
        ]);
        try {
            $fixture = new SettingsInstall(['db' => $db]);
            $fixture->installSettings();
            Craft::$app->set('db', $db);
            $test($db);
        } finally {
            Craft::$app->set('db', $original);
            // The server owns temporary-table destruction on close or interruption.
            $db->close();
        }
    }
}
