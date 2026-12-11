<?php
/**
 * Icon Manager asset source defaults tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\base\Fs;
use craft\db\Connection;
use craft\models\Volume;
use craft\models\VolumeFolder;
use craft\services\Assets;
use craft\services\Config;
use craft\services\Volumes;
use craft\web\Request;
use craft\web\Session;
use lindemannrock\iconmanager\controllers\SettingsController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\Settings;
use lindemannrock\iconmanager\services\AssetSourceService;
use lindemannrock\iconmanager\tests\Fixtures\SettingsInstall;
use lindemannrock\iconmanager\tests\TestCase;
use yii\web\Response;

/**
 * Validates and persists optional defaults without creating Craft asset records.
 *
 * @since 5.18.0
 */
final class SettingsAssetSourceTest extends TestCase
{
    private array $originalComponents = [];
    private VolumeFolder $folder;
    private array $configOverrides = [];
    private bool $canManageVolume = true;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['volumes', 'assets', 'config', 'request', 'session'] as $id) {
            $this->originalComponents[$id] = Craft::$app->has($id) ? Craft::$app->get($id) : null;
        }
        $volume = new Volume(['id' => 914001, 'uid' => 'test-volume', 'name' => 'Test icons']);
        $volume->setFs($this->createMock(Fs::class));
        $volumes = $this->createMock(Volumes::class);
        $volumes->method('getVolumeByUid')->willReturnCallback(static fn(string $uid) => $uid === 'test-volume' ? $volume : null);
        Craft::$app->set('volumes', $volumes);

        $this->folder = new VolumeFolder(['id' => 914002, 'uid' => 'test-folder', 'volumeId' => 914001, 'path' => 'icons/']);
        $assets = $this->createMock(Assets::class);
        $assets->method('getFolderByUid')->willReturnCallback(fn(string $uid) => $uid === 'test-folder' ? $this->folder : null);
        Craft::$app->set('assets', $assets);

        $originalConfig = $this->originalComponents['config'];
        $config = $this->createMock(Config::class);
        $config->method('getConfigFromFile')->willReturnCallback(fn(string $name) => $name === 'icon-manager' ? $this->configOverrides : $originalConfig->getConfigFromFile($name));
        $config->method('getGeneral')->willReturn($originalConfig->getGeneral());
        Craft::$app->set('config', $config);

        $sources = $this->createMock(AssetSourceService::class);
        $sources->method('canManageVolume')->willReturnCallback(fn() => $this->canManageVolume);
        $sources->method('getVolumeOptions')->willReturn([['label' => 'Test icons', 'value' => 'test-volume']]);
        $sources->method('getFolderOptions')->willReturn([['label' => '/icons', 'value' => 'test-folder', 'id' => 914002, 'path' => 'icons/']]);
        $this->swapPluginComponent('icon-manager', 'assetSources', $sources);
        Craft::$app->set('session', $this->createMock(Session::class));
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->originalComponents as $id => $component) {
                Craft::$app->set($id, $component);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testOptionalDefaultsAcceptRemoteVolumesAndStableFolderRenames(): void
    {
        $settings = new Settings();
        self::assertTrue($settings->validate(['iconSetsVolumeUid', 'iconSetsFolderUid']));
        $settings->iconSetsVolumeUid = 'test-volume';
        self::assertTrue($settings->validate(['iconSetsVolumeUid', 'iconSetsFolderUid']));
        $settings->iconSetsFolderUid = 'test-folder';
        self::assertTrue($settings->validate(['iconSetsVolumeUid', 'iconSetsFolderUid']));
        $this->folder->path = 'renamed-icons/';
        self::assertTrue($settings->validate(['iconSetsVolumeUid', 'iconSetsFolderUid']));
        self::assertSame('test-folder', $settings->iconSetsFolderUid);
    }

    public function testFolderMustExistAndBelongToTheSelectedVolume(): void
    {
        $settings = new Settings(['iconSetsFolderUid' => 'test-folder']);
        self::assertFalse($settings->validate(['iconSetsFolderUid']));
        $settings->iconSetsVolumeUid = 'test-volume';
        $settings->iconSetsFolderUid = 'missing-folder';
        self::assertFalse($settings->validate(['iconSetsFolderUid']));
        $settings->iconSetsFolderUid = 'test-folder';
        $this->folder->volumeId = 914003;
        self::assertFalse($settings->validate(['iconSetsFolderUid']));
        $settings->iconSetsVolumeUid = 'missing-volume';
        self::assertFalse($settings->validate(['iconSetsVolumeUid']));
    }

    public function testDefaultsRoundTripAndClearWithoutChangingFilesystemPath(): void
    {
        SettingsInstall::withTemporaryTable(function(): void {
            $settings = Settings::loadFromDatabase();
            $settings->iconSetsVolumeUid = 'test-volume';
            $settings->iconSetsFolderUid = 'test-folder';
            self::assertTrue($settings->saveToDatabase());
            $loaded = Settings::loadFromDatabase();
            self::assertSame('test-volume', $loaded->iconSetsVolumeUid);
            self::assertSame('test-folder', $loaded->iconSetsFolderUid);
            self::assertSame('@root/icons', $loaded->iconSetsPath);
            $loaded->iconSetsVolumeUid = '';
            $loaded->iconSetsFolderUid = '';
            self::assertTrue($loaded->saveToDatabase(['iconSetsVolumeUid', 'iconSetsFolderUid']));
            self::assertNull(Settings::loadFromDatabase()->iconSetsFolderUid);
            self::assertNull(Settings::loadFromDatabase()->iconSetsVolumeUid);
        });
    }

    public function testPostedFolderUsesConfiguredVolumeAndPreservesDatabaseOverrideValue(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $this->configOverrides = ['iconSetsVolumeUid' => 'test-volume'];
            $response = $this->postDefaults(['iconSetsVolumeUid' => 'forged-volume', 'iconSetsFolderUid' => 'test-folder']);
            self::assertSame(302, $response->statusCode);
            $row = $db->createCommand('SELECT * FROM {{%iconmanager_settings}} WHERE [[id]] = 1')->queryOne();
            self::assertNull($row['iconSetsVolumeUid']);
            self::assertSame('test-folder', $row['iconSetsFolderUid']);
        });
    }

    public function testConfiguredFolderRejectsPostedVolumeAndRedisplaysFolderOptions(): void
    {
        SettingsInstall::withTemporaryTable(function(Connection $db): void {
            $this->configOverrides = ['iconSetsFolderUid' => 'test-folder'];
            $response = $this->postDefaults(['iconSetsVolumeUid' => '', 'iconSetsFolderUid' => '']);
            self::assertTrue($response->data['settings']->hasErrors('iconSetsFolderUid'));
            self::assertSame('test-folder', $response->data['settings']->iconSetsFolderUid);
            self::assertSame('test-volume', $response->data['assetVolumes'][0]['value']);
            self::assertSame('test-folder', $response->data['assetFoldersByVolume']['test-volume'][0]['value']);
            self::assertNull($db->createCommand('SELECT [[iconSetsFolderUid]] FROM {{%iconmanager_settings}} WHERE [[id]] = 1')->queryScalar());
        });
    }

    public function testVolumePermissionFailureDoesNotWriteDefaults(): void
    {
        SettingsInstall::withTemporaryTable(function(): void {
            $this->canManageVolume = false;
            $response = $this->postDefaults(['iconSetsVolumeUid' => 'test-volume', 'iconSetsFolderUid' => 'test-folder']);
            self::assertTrue($response->data['settings']->hasErrors('iconSetsVolumeUid'));
            self::assertNull(Settings::loadFromDatabase()->iconSetsVolumeUid);
            self::assertNull(Settings::loadFromDatabase()->iconSetsFolderUid);
        });
    }

    public function testUnchangedBindingDoesNotRequireVolumePermissionForGeneralChanges(): void
    {
        SettingsInstall::withTemporaryTable(function(): void {
            $settings = Settings::loadFromDatabase();
            $settings->iconSetsVolumeUid = 'test-volume';
            $settings->iconSetsFolderUid = 'test-folder';
            self::assertTrue($settings->saveToDatabase());
            $this->canManageVolume = false;
            $response = $this->postDefaults(['pluginName' => 'Renamed icons', 'iconSetsVolumeUid' => 'test-volume', 'iconSetsFolderUid' => 'test-folder']);
            self::assertSame(302, $response->statusCode);
            $loaded = Settings::loadFromDatabase();
            self::assertSame('Renamed icons', $loaded->pluginName);
            self::assertSame('test-folder', $loaded->iconSetsFolderUid);
        });
    }

    private function postDefaults(array $values): Response
    {
        $request = new Request(['enableCookieValidation' => false]);
        $request->setBodyParams(['section' => 'general', 'settings' => $values]);
        Craft::$app->set('request', $request);
        $controller = $this->getMockBuilder(SettingsController::class)
            ->setConstructorArgs(['settings', IconManager::$plugin])
            ->onlyMethods(['requirePostRequest', 'requirePermission', 'renderTemplate', 'redirectToPostedUrl'])
            ->getMock();
        $controller->expects(self::once())->method('requirePermission')->with('iconManager:manageSettings');
        $controller->method('renderTemplate')->willReturnCallback(static fn(string $template, array $variables) => new Response(['data' => $variables]));
        $controller->method('redirectToPostedUrl')->willReturn(new Response(['statusCode' => 302]));
        // The suite boots Craft's console application, whose getSession() always
        // throws. Delegate its services through a request-local application double.
        $originalApp = Craft::$app;
        $app = $this->createMock(\craft\console\Application::class);
        foreach (['getDb', 'getConfig', 'getVolumes', 'getAssets', 'getRequest', 'getPlugins', 'getView', 'getUser', 'getCache', 'getI18n'] as $method) {
            $app->method($method)->willReturnCallback(static fn() => $originalApp->$method());
        }
        $app->method('getSession')->willReturn($originalApp->get('session'));
        Craft::$app = $app;
        try {
            $response = $controller->actionSave();
        } finally {
            Craft::$app = $originalApp;
        }
        self::assertInstanceOf(Response::class, $response);
        return $response;
    }
}
