<?php
/**
 * LindemannRock Icon Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use lindemannrock\iconmanager\models\Settings;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Pins the Icon Sets Path contract.
 */
final class SettingsStoragePathTest extends TestCase
{
    private string $envName;

    protected function setUp(): void
    {
        parent::setUp();
        $this->envName = 'LR_ICON_MANAGER_PATH_TEST_' . strtoupper(bin2hex(random_bytes(8)));
    }

    protected function tearDown(): void
    {
        putenv($this->envName);
        unset($_ENV[$this->envName], $_SERVER[$this->envName]);

        parent::tearDown();
    }

    public function testWebrootAliasIsAllowedForIconSetsPath(): void
    {
        $settings = new Settings();
        $settings->iconSetsPath = '@webroot/dist/assets/icons';

        self::assertTrue($settings->validate(['iconSetsPath']));
    }

    public function testStorageAliasIsAllowedForIconSetsPath(): void
    {
        $settings = new Settings();
        $settings->iconSetsPath = '@storage/icon-manager/icons';

        self::assertTrue($settings->validate(['iconSetsPath']));
    }

    public function testAbsolutePathInsideAllowedRootIsAllowedForIconSetsPath(): void
    {
        $settings = new Settings();
        $settings->iconSetsPath = Craft::getAlias('@root/icons');

        self::assertTrue($settings->validate(['iconSetsPath']));
    }

    public function testEnvVarResolvingInsideAllowedRootIsAllowedForIconSetsPath(): void
    {
        $this->setEnvValue(Craft::getAlias('@webroot/dist/assets/icons'));

        $settings = new Settings();
        $settings->iconSetsPath = '$' . $this->envName;

        self::assertTrue($settings->validate(['iconSetsPath']));
    }

    public function testPathOutsideAllowedRootsFailsForIconSetsPath(): void
    {
        $settings = new Settings();
        $settings->iconSetsPath = '/tmp/icon-manager-icons';

        self::assertFalse($settings->validate(['iconSetsPath']));
        self::assertStringContainsString('@root', implode(' ', $settings->getErrors('iconSetsPath')));
    }

    public function testParentTraversalFailsForIconSetsPath(): void
    {
        $settings = new Settings();
        $settings->iconSetsPath = '@root/../config';

        self::assertFalse($settings->validate(['iconSetsPath']));
        self::assertStringContainsString('..', implode(' ', $settings->getErrors('iconSetsPath')));
    }

    private function setEnvValue(string $value): void
    {
        putenv($this->envName . '=' . $value);
        $_ENV[$this->envName] = $value;
        $_SERVER[$this->envName] = $value;
    }
}
