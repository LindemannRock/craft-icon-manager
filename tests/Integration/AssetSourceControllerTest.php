<?php
/**
 * Icon Manager asset-source form behavior.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\console\User;
use craft\fs\Local;
use craft\helpers\Assets as AssetsHelper;
use craft\helpers\StringHelper;
use craft\models\Volume;
use craft\models\VolumeFolder;
use craft\services\Assets;
use craft\services\Volumes;
use craft\web\Request;
use craft\web\Session;
use craft\web\UrlManager;
use lindemannrock\iconmanager\controllers\IconSetsController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\services\AssetSourceService;
use lindemannrock\iconmanager\services\IconSetsService;
use lindemannrock\iconmanager\services\IconsService;
use lindemannrock\iconmanager\tests\TestCase;
use yii\base\InlineAction;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Server-owned volume/root bindings and permission gates for set management.
 *
 * @since 5.18.0
 */
final class AssetSourceControllerTest extends TestCase
{
    private array $originalComponents = [];
    private array $permissions = [];
    private array $routeParams = [];
    private array $folders = [];
    private string $volumePath;
    private int $createdFolders = 0;
    private bool $failRefresh = false;
    private bool $failCreate = false;
    private bool $failAfterSave = false;


    protected function setUp(): void
    {
        parent::setUp();
        foreach (['volumes', 'assets', 'user', 'request'] as $id) {
            $this->originalComponents[$id] = Craft::$app->get($id);
        }
        $this->volumePath = $this->seedTempIconRoot();
        mkdir($this->volumePath . '/icons/child', 0777, true);
        mkdir($this->volumePath . '/outside');
        $volume = new Volume(['id' => 915001, 'uid' => 'source-volume', 'name' => 'Source icons']);
        $local = new Local(['path' => $this->volumePath]);
        $filesystem = $this->getMockBuilder(Local::class)->setConstructorArgs([['path' => $this->volumePath]])->onlyMethods(['createDirectory'])->getMock();
        $filesystem->method('createDirectory')->willReturnCallback(function(string $path, array $config = []) use ($local): void {
            if ($this->failCreate) {
                throw new \RuntimeException('Private provider failure details');
            }
            $local->createDirectory($path, $config);
        });
        $volume->setFs($filesystem);
        $volumes = $this->createMock(Volumes::class);
        $volumes->method('getVolumeByUid')->willReturnCallback(static fn(string $uid) => $uid === 'source-volume' ? $volume : null);
        $volumes->method('getVolumeById')->willReturnCallback(static fn(int $id) => $id === $volume->id ? $volume : null);
        Craft::$app->set('volumes', $volumes);
        $this->folders = [
            'root' => new VolumeFolder(['id' => 915002, 'uid' => 'root', 'volumeId' => 915001, 'path' => 'icons/']),
            'child' => new VolumeFolder(['id' => 915003, 'uid' => 'child', 'volumeId' => 915001, 'parentId' => 915002, 'path' => 'icons/child/']),
            'outside' => new VolumeFolder(['id' => 915004, 'uid' => 'outside', 'volumeId' => 915001, 'path' => 'outside/']),
        ];
        $assets = $this->createPartialMock(Assets::class, ['getFolderByUid', 'getFolderById', 'getAllDescendantFolders', 'findFolder', 'storeFolderRecord']);
        $assets->method('getFolderByUid')->willReturnCallback(fn(string $uid) => $this->folders[$uid] ?? null);
        $assets->method('getFolderById')->willReturnCallback(function(int $id): ?VolumeFolder {
            foreach ($this->folders as $folder) {
                if ($folder->id === $id) {
                    return $folder;
                }
            }
            return null;
        });
        $assets->method('getAllDescendantFolders')->willReturnCallback(function(VolumeFolder $root): array {
            return array_column(array_filter($this->folders, fn(VolumeFolder $folder): bool => IconManager::$plugin->assetSources->isWithinFolder($folder, $root)), null, 'id');
        });
        $assets->method('findFolder')->willReturnCallback(function(array $criteria): ?VolumeFolder {
            foreach ($this->folders as $folder) {
                if ($folder->parentId === ($criteria['parentId'] ?? null) && $folder->name === ($criteria['name'] ?? null)) {
                    return $folder;
                }
            }
            return null;
        });
        $assets->method('storeFolderRecord')->willReturnCallback(function(VolumeFolder $folder): void {
            self::assertFalse(Craft::$app->getDb()->getTransaction()?->getIsActive() ?? false);
            $folder->id = 915100 + ++$this->createdFolders;
            $folder->uid = StringHelper::UUID();
            $this->folders[$folder->uid] = $folder;
        });
        Craft::$app->set('assets', $assets);
        $user = $this->createMock(User::class);
        $user->method('checkPermission')->willReturnCallback(fn(string $permission): bool => in_array($permission, $this->permissions, true));
        Craft::$app->set('user', $user);
        $this->permissions = ['viewAssets:source-volume', 'viewPeerAssets:source-volume'];
        $sources = $this->createPartialMock(AssetSourceService::class, ['getIcons']);
        $sources->method('getIcons')->willReturn([]);
        $this->swapPluginComponent('icon-manager', 'assetSources', $sources);
        $realSets = new IconSetsService();
        $sets = $this->createPartialMock(IconSetsService::class, ['saveIconSet']);
        $sets->method('saveIconSet')->willReturnCallback(function(IconSet $set, bool $runValidation = true) use ($realSets): bool {
            try {
                $saved = $realSets->saveIconSet($set, $runValidation);
                if ($this->failAfterSave) {
                    throw new \RuntimeException('Simulated post-commit failure');
                }
                return $saved;
            } finally {
                if ($set->id) {
                    $this->trackSeededSetId($set->id);
                }
            }
        });
        $this->swapPluginComponent('icon-manager', 'iconSets', $sets);
        IconManager::$plugin->getSettings()->iconSetsVolumeUid = 'source-volume';
        IconManager::$plugin->getSettings()->iconSetsFolderUid = 'root';
        $icons = $this->createPartialMock(IconsService::class, ['refreshIconsForSet']);
        $icons->method('refreshIconsForSet')->willReturnCallback(function(): void {
            if ($this->failRefresh) {
                throw new \RuntimeException('Simulated projection failure');
            }
        });
        $this->swapPluginComponent('icon-manager', 'icons', $icons);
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

    public function testNewSetUsesServerDefaultsAndExistingSetKeepsItsRootAfterDefaultsChange(): void
    {
        $response = $this->post(['source' => 'asset-volume', 'folderUid' => 'child']);
        self::assertSame(302, $response->statusCode);
        $set = $response->data;
        self::assertSame('source-volume', $set->settings['volumeUid']);
        self::assertSame('root', $set->settings['rootFolderUid']);
        self::assertSame('child', $set->settings['folderUid']);
        IconManager::$plugin->getSettings()->iconSetsVolumeUid = null;
        IconManager::$plugin->getSettings()->iconSetsFolderUid = null;
        $response = $this->post([], $set->id);
        self::assertSame(302, $response->statusCode);
        self::assertSame('child', $response->data->settings['folderUid']);
        self::assertSame('root', $response->data->settings['rootFolderUid']);
        $view = $this->controller()->actionEdit($set->id);
        self::assertSame('root', $view->data['assetSource']['rootFolderUid']);
        self::assertSame(['root', 'child'], array_column($view->data['assetSource']['folders'], 'value'));
    }

    public function testForgedVolumeRootAndOutOfScopeFolderAreRejectedWithoutWriting(): void
    {
        foreach ([
            ['volumeUid' => 'forged'],
            ['rootFolderUid' => 'outside'],
            ['folderUid' => 'outside'],
            ['folderUid' => 'missing'],
            ['source' => 'unknown'],
        ] as $override) {
            self::assertNull($this->post(array_merge(['source' => 'asset-volume', 'folderUid' => 'child'], $override)));
            self::assertTrue($this->routeParams['iconSet']->hasErrors('settings'));
            self::assertNull($this->routeParams['iconSet']->id);
        }
    }

    public function testFailedValidationPreservesSubmittedFolderAndSavedBindingWithoutMutatingTheCachedSet(): void
    {
        $set = $this->post(['source' => 'asset-volume', 'folderUid' => 'root'])->data;
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], $set->id, ''));
        $failed = $this->routeParams['iconSet'];
        self::assertTrue($failed->hasErrors('name'));
        self::assertSame('child', $failed->settings['folderUid']);
        self::assertSame('root', $failed->settings['rootFolderUid']);
        $saved = IconManager::$plugin->iconSets->getIconSetById($set->id, true);
        self::assertSame('root', $saved->settings['folderUid']);
        $view = $this->controller()->actionEdit($set->id, $failed);
        self::assertSame('child', $view->data['assetSource']['folderUid']);
        self::assertSame('root', $view->data['assetSource']['rootFolderUid']);
    }

    public function testSwitchingToFilesystemRemovesAssetBindings(): void
    {
        $set = $this->post(['source' => 'asset-volume', 'folderUid' => 'root'])->data;
        $response = $this->post(['source' => 'filesystem', 'folder' => '', 'volumeUid' => 'source-volume', 'rootFolderUid' => 'root', 'folderUid' => 'child'], $set->id);
        self::assertSame(302, $response->statusCode);
        foreach (['volumeUid', 'rootFolderUid', 'folderUid'] as $key) {
            self::assertArrayNotHasKey($key, $response->data->settings);
        }
    }

    public function testBothVolumePermissionsAreRequiredForSaveEditPreviewAndRefresh(): void
    {
        $set = $this->post(['source' => 'asset-volume', 'folderUid' => 'root'])->data;
        foreach (['viewAssets:source-volume', 'viewPeerAssets:source-volume'] as $permission) {
            $this->permissions = [$permission];
            self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'root']));
            self::assertTrue($this->routeParams['iconSet']->hasErrors('settings'));
            foreach (['save', 'edit', 'refresh-icons'] as $action) {
                try {
                    if ($action === 'save') {
                        $this->post(['source' => 'filesystem'], $set->id);
                    } elseif ($action === 'edit') {
                        $this->controller()->actionEdit($set->id);
                    } else {
                        $this->request(['iconSetId' => $set->id]);
                        $this->controller()->actionRefreshIcons();
                    }
                    self::fail('Expected volume permission rejection for ' . $action);
                } catch (ForbiddenHttpException $error) {
                    self::assertSame(403, $error->statusCode);
                }
            }
        }
    }

    public function testPluginCreateAndEditPermissionsRemainRequired(): void
    {
        $this->permissions = [];
        foreach ([null, 915009] as $id) {
            foreach (['save', 'edit', 'refresh-icons', 'bulk-enable', 'bulk-disable'] as $action) {
                $this->request(['iconSetId' => $id]);
                $controller = $this->controller();
                try {
                    $controller->beforeAction(new InlineAction($action, $controller, 'actionIndex'));
                    self::fail('Expected plugin permission rejection');
                } catch (ForbiddenHttpException $error) {
                    self::assertSame(403, $error->statusCode);
                }
            }
        }
    }

    public function testBulkStatusChecksEveryVolumeBeforeSavingAnySet(): void
    {
        $volumePermissions = $this->permissions;
        $this->permissions[] = 'iconManager:editIconSets';
        $local = $this->post(['source' => 'filesystem'])->data;
        $asset = $this->post(['source' => 'asset-volume', 'folderUid' => 'child'])->data;
        $sets = IconManager::$plugin->iconSets;

        foreach ([false, true] as $enabled) {
            $action = $enabled ? 'actionBulkEnable' : 'actionBulkDisable';
            $ids = [$local->id, -1, $asset->id];
            foreach ($volumePermissions as $permission) {
                $this->permissions = ['iconManager:editIconSets', $permission];
                $this->request(['iconSetIds' => $ids]);
                try {
                    $this->controller()->$action();
                    self::fail('Expected volume permission rejection');
                } catch (ForbiddenHttpException $error) {
                    self::assertSame(403, $error->statusCode);
                }
                self::assertSame(!$enabled, $sets->getIconSetById($local->id)->enabled);
                foreach ([$local, $asset] as $set) {
                    self::assertSame(!$enabled, $sets->getIconSetById($set->id, true)->enabled);
                }
            }

            $this->permissions = ['iconManager:editIconSets', ...$volumePermissions];
            self::assertSame(['success' => true, 'count' => 2], $this->controller()->$action()->data);
            foreach ([$local, $asset] as $set) {
                self::assertSame($enabled, $sets->getIconSetById($set->id, true)->enabled);
            }
        }

        $this->permissions = ['iconManager:editIconSets'];
        $this->request(['iconSetIds' => [$local->id]]);
        foreach (['actionBulkDisable' => false, 'actionBulkEnable' => true] as $action => $enabled) {
            self::assertSame(['success' => true, 'count' => 1], $this->controller()->$action()->data);
            self::assertSame($enabled, $sets->getIconSetById($local->id, true)->enabled);
        }
    }

    public function testExistingFolderModeNeverCreatesFoldersAndTransientValuesAreNotSaved(): void
    {
        $set = $this->post(['source' => 'asset-volume', 'folderUid' => 'root'], form: [
            'assetFolderMode' => 'existing', 'assetFolderName' => 'unused-name',
        ])->data;
        self::assertSame(0, $this->createdFolders);
        self::assertDirectoryDoesNotExist($this->volumePath . '/icons/unused-name');
        self::assertArrayNotHasKey('assetFolderMode', $set->settings);
        self::assertArrayNotHasKey('assetFolderName', $set->settings);
    }

    public function testInvalidSetOrFolderNamePreservesInputWithoutCreatingFolders(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $form = ['assetFolderMode' => 'new', 'assetFolderName' => 'new-icons'];
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], name: '', form: $form));
        self::assertTrue($this->routeParams['iconSet']->hasErrors('name'));
        self::assertSame('new', $this->routeParams['assetFolderMode']);
        self::assertSame('new-icons', $this->routeParams['assetFolderName']);
        self::assertSame('child', $this->routeParams['iconSet']->settings['folderUid']);
        foreach (['', '   ', '.', '..', '../other', 'a/b', 'a\\b', "bad\nname"] as $name) {
            $form['assetFolderName'] = $name;
            self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: $form));
            self::assertTrue($this->routeParams['iconSet']->hasErrors('assetFolderName'), $name);
            self::assertSame($name, $this->routeParams['assetFolderName']);
        }
        self::assertSame(0, $this->createdFolders);
        self::assertSame(['.', '..'], scandir($this->volumePath . '/icons/child'));
    }

    public function testNewFolderRequiresVolumeCreationPermissionAndAnInScopeParent(): void
    {
        $form = ['assetFolderMode' => 'new', 'assetFolderName' => 'new-icons'];
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'root'], form: $form));
        self::assertTrue($this->routeParams['iconSet']->hasErrors('settings'));
        $this->permissions[] = 'createFolders:source-volume';
        foreach (['outside', 'missing'] as $parent) {
            self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => $parent], form: $form));
            self::assertTrue($this->routeParams['iconSet']->hasErrors('settings'));
        }
        $this->permissions = ['createFolders:source-volume'];
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'root'], form: $form));
        self::assertSame(0, $this->createdFolders);
    }

    public function testSavingCreatesTheNormalizedChildAndBindsItsUid(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $response = $this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: [
            'assetFolderMode' => 'new', 'assetFolderName' => 'New Icons', 'handle' => 'My Icons',
        ]);
        self::assertSame(302, $response->statusCode);
        $set = $response->data;
        self::assertSame('my-icons', $set->handle);
        self::assertSame(1, $this->createdFolders);
        $folder = $this->folders[$set->settings['folderUid']];
        self::assertSame(915003, $folder->parentId);
        self::assertSame('root', $set->settings['rootFolderUid']);
        self::assertSame('icons/child/' . AssetsHelper::prepareAssetName('New Icons', false) . '/', $folder->path);
        self::assertDirectoryExists($this->volumePath . '/' . $folder->path);
        self::assertSame($folder->uid, IconManager::$plugin->iconSets->getIconSetById($set->id, true)->settings['folderUid']);
    }

    public function testFolderCollisionKeepsNewModeAndDoesNotReuseAnExistingFolder(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $form = ['assetFolderMode' => 'new', 'assetFolderName' => 'same-name'];
        $set = $this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: $form)->data;
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: $form));
        self::assertTrue($this->routeParams['iconSet']->hasErrors('assetFolderName'));
        self::assertSame('child', $this->routeParams['iconSet']->settings['folderUid']);
        self::assertSame('new', $this->routeParams['assetFolderMode']);
        self::assertSame('same-name', $this->routeParams['assetFolderName']);
        self::assertSame(1, $this->createdFolders);
        self::assertArrayHasKey($set->settings['folderUid'], $this->folders);
    }

    public function testStorageFailurePreservesNewFolderInputAndHidesProviderDetails(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $this->failCreate = true;
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: [
            'assetFolderMode' => 'new', 'assetFolderName' => 'provider-failure',
        ]));
        self::assertSame('new', $this->routeParams['assetFolderMode']);
        self::assertSame('provider-failure', $this->routeParams['assetFolderName']);
        self::assertSame(['Could not create folder.'], $this->routeParams['iconSet']->getErrors('assetFolderName'));
        self::assertSame(0, $this->createdFolders);
        self::assertDirectoryDoesNotExist($this->volumePath . '/icons/child/provider-failure');
    }

    public function testRenderingNewFolderInputDoesNotCreateAnything(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $view = $this->controller()->actionEdit(assetFolderMode: 'new', assetFolderName: 'unsaved-icons');
        self::assertSame('new', $view->data['assetFolderMode']);
        self::assertSame('unsaved-icons', $view->data['assetFolderName']);
        self::assertSame(0, $this->createdFolders);
        self::assertDirectoryDoesNotExist($this->volumePath . '/icons/unsaved-icons');
    }

    public function testFailedSetPersistenceKeepsCreatedFolderTrackedForAnExistingModeRetry(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $this->failRefresh = true;
        self::assertNull($this->post(['source' => 'asset-volume', 'folderUid' => 'child'], form: [
            'assetFolderMode' => 'new', 'assetFolderName' => 'keep-on-failure',
        ]));
        $failed = $this->routeParams['iconSet'];
        self::assertNull($failed->id);
        self::assertSame('existing', $this->routeParams['assetFolderMode']);
        self::assertSame(1, $this->createdFolders);
        $folder = $this->folders[$failed->settings['folderUid']];
        self::assertDirectoryExists($this->volumePath . '/' . $folder->path);
        self::assertNull(IconManager::$plugin->iconSets->getIconSetByHandle($failed->handle));
        $view = $this->controller()->actionEdit(null, $failed, $this->routeParams['assetFolderMode'], $this->routeParams['assetFolderName']);
        self::assertSame('existing', $view->data['assetFolderMode']);
        self::assertContains($folder->uid, array_column($view->data['assetSource']['folders'], 'value'));
        $this->failRefresh = false;
        $response = $this->post($failed->settings, name: $failed->name, form: [
            'handle' => $failed->handle, 'assetFolderMode' => 'existing', 'assetFolderName' => 'keep-on-failure',
        ]);
        self::assertSame(302, $response->statusCode);
        self::assertSame($folder->uid, $response->data->settings['folderUid']);
        self::assertSame(1, $this->createdFolders);
    }

    public function testPostCommitFailureDoesNotResetTheDurableSetOrOfferDuplicateCreation(): void
    {
        $this->permissions[] = 'createFolders:source-volume';
        $this->failAfterSave = true;
        $response = $this->post(['source' => 'asset-volume', 'folderUid' => 'root'], form: [
            'assetFolderMode' => 'new', 'assetFolderName' => 'committed',
        ]);
        self::assertSame(302, $response->statusCode);
        self::assertNotNull($response->data->id);
        self::assertSame(1, $this->createdFolders);
        self::assertSame([], $this->routeParams);
    }

    private function request(array $params): void
    {
        $request = new Request(['enableCookieValidation' => false]);
        $request->getHeaders()->set('Accept', 'application/json');
        $request->setBodyParams($params);
        Craft::$app->set('request', $request);
    }

    private function controller(): IconSetsController
    {
        $controller = $this->getMockBuilder(IconSetsController::class)
            ->setConstructorArgs(['icon-sets', IconManager::$plugin])
            ->onlyMethods(['requirePostRequest', 'renderTemplate', 'redirectToPostedUrl', 'asJson'])
            ->getMock();
        $controller->method('asJson')->willReturnCallback(static fn(array $data) => new Response(['format' => Response::FORMAT_JSON, 'data' => $data]));
        $controller->method('renderTemplate')->willReturnCallback(static fn(string $template, array $variables) => new Response(['data' => $variables]));
        $controller->method('redirectToPostedUrl')->willReturnCallback(static fn(?object $set) => new Response(['statusCode' => 302, 'data' => $set]));
        return $controller;
    }

    private function post(array $settings, ?int $id = null, ?string $name = null, array $form = []): ?Response
    {
        $this->routeParams = [];
        $this->request(array_merge([
            'iconSetId' => $id,
            'name' => $name ?? self::MARKER_PREFIX . uniqid('source_', true),
            'handle' => '',
            'type' => 'svg-folder',
            'enabled' => true,
            'settings' => $settings,
        ], $form));
        $controller = $this->controller();
        $originalApp = Craft::$app;
        $app = $this->createMock(\craft\console\Application::class);
        $app->loadedModules = $originalApp->loadedModules;
        foreach (['getDb', 'getConfig', 'getVolumes', 'getAssets', 'getRequest', 'getPlugins', 'getView', 'getUser', 'getCache', 'getI18n', 'getTimeZone'] as $method) {
            $app->method($method)->willReturnCallback(static fn() => $originalApp->$method());
        }
        $app->method('getSession')->willReturn($this->createMock(Session::class));
        $urlManager = $this->createMock(UrlManager::class);
        $urlManager->method('setRouteParams')->willReturnCallback(function(array $params): void {
            $this->routeParams = $params;
        });
        $app->method('getUrlManager')->willReturn($urlManager);
        Craft::$app = $app;
        try {
            return $controller->actionSave();
        } finally {
            Craft::$app = $originalApp;
        }
    }
}
