<?php
/**
 * Icon Manager asset-source behavior.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\base\Fs;
use craft\console\User;
use craft\elements\Asset;
use craft\fs\Local;
use craft\helpers\FileHelper;
use craft\helpers\StringHelper;
use craft\models\Volume;
use craft\models\VolumeFolder;
use craft\services\Assets;
use craft\services\Volumes;
use lindemannrock\iconmanager\console\OptimizeController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\services\IconCacheService;
use lindemannrock\iconmanager\services\IconSetsService;
use lindemannrock\iconmanager\services\IconsService;
use lindemannrock\iconmanager\services\SvgoService;
use lindemannrock\iconmanager\tests\Stubs\AssetSourceFixtureService;
use lindemannrock\iconmanager\tests\TestCase;
use yii\console\ExitCode;

/**
 * Stable bindings, portable reads and cache separation for asset libraries.
 *
 * @since 5.18.0
 */
final class AssetSourceTest extends TestCase
{
    private Volumes $originalVolumes;
    private Assets $originalAssets;
    private mixed $originalUser;
    private AssetSourceFixtureService $source;
    private Volume $volume;
    /** @var array<int, VolumeFolder> */
    private array $folders;
    /** @var list<string> */
    private array $permissions = [];
    private string $files;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalVolumes = Craft::$app->getVolumes();
        $this->originalAssets = Craft::$app->getAssets();
        $this->originalUser = Craft::$app->getComponents()['user'] ?? null;
        $this->files = $this->createTrackedTempDirectory(self::MARKER_PREFIX . 'assets_');
        $this->volume = new Volume(['id' => 701, 'uid' => StringHelper::UUID(), 'name' => 'Fixture Assets', 'handle' => '__im_assets']);
        $this->volume->setFs(new Local(['path' => $this->files]));
        $this->folders = [
            801 => new VolumeFolder(['id' => 801, 'uid' => StringHelper::UUID(), 'volumeId' => 701, 'name' => 'Root', 'path' => '']),
            802 => new VolumeFolder(['id' => 802, 'uid' => StringHelper::UUID(), 'volumeId' => 701, 'parentId' => 801, 'name' => 'icons', 'path' => 'icons/']),
            803 => new VolumeFolder(['id' => 803, 'uid' => StringHelper::UUID(), 'volumeId' => 701, 'parentId' => 802, 'name' => 'nested', 'path' => 'icons/nested/']),
            804 => new VolumeFolder(['id' => 804, 'uid' => StringHelper::UUID(), 'volumeId' => 701, 'parentId' => 801, 'name' => 'other', 'path' => 'other/']),
        ];
        $volumes = $this->createMock(Volumes::class);
        $volumes->method('getAllVolumes')->willReturn([$this->volume]);
        $volumes->method('getVolumeByUid')->willReturnCallback(fn(string $uid) => $uid === $this->volume->uid ? $this->volume : null);
        $volumes->method('getVolumeById')->willReturnCallback(fn(int $id) => $id === $this->volume->id ? $this->volume : null);
        Craft::$app->set('volumes', $volumes);
        $assets = $this->createMock(Assets::class);
        $assets->method('getFolderById')->willReturnCallback(fn(int $id) => $this->folders[$id] ?? null);
        $assets->method('getFolderByUid')->willReturnCallback(function(string $uid): ?VolumeFolder {
            foreach ($this->folders as $folder) {
                if ($folder->uid === $uid) {
                    return $folder;
                }
            }
            return null;
        });
        $assets->method('findFolder')->willReturnCallback(function(array $criteria): ?VolumeFolder {
            self::assertSame(['volumeId' => 701, 'parentId' => ':empty:'], $criteria);
            return $this->folders[801] ?? null;
        });
        $assets->method('getAllDescendantFolders')->willReturnCallback(function(VolumeFolder $root): array {
            return array_filter($this->folders, fn(VolumeFolder $folder): bool => $this->source->isWithinFolder($folder, $root));
        });
        $assets->expects(self::never())->method('storeFolderRecord');
        $assets->expects(self::never())->method('createFolder');
        Craft::$app->set('assets', $assets);
        $user = $this->createMock(User::class);
        $user->method('checkPermission')->willReturnCallback(fn(string $permission): bool => in_array($permission, $this->permissions, true));
        Craft::$app->set('user', $user);
        $this->source = new AssetSourceFixtureService();
        $this->swapPluginComponent('icon-manager', 'assetSources', $this->source);
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            Craft::$app->set('volumes', $this->originalVolumes);
            Craft::$app->set('assets', $this->originalAssets);
            Craft::$app->set('user', $this->originalUser);
        }
    }

    public function testFolderOptionsRequireBothVolumePermissionsAndRespectStableAncestry(): void
    {
        self::assertSame([], $this->source->getVolumeOptions());
        $this->permissions = ['viewAssets:' . $this->volume->uid];
        self::assertFalse($this->source->canManageVolume($this->volume->uid));
        $this->permissions[] = 'viewPeerAssets:' . $this->volume->uid;
        self::assertSame([['label' => 'Fixture Assets', 'value' => $this->volume->uid]], $this->source->getVolumeOptions());
        self::assertSame([802, 803], array_column($this->source->getFolderOptions($this->volume->uid, $this->folders[802]->uid), 'id'));
        self::assertSame($this->folders[801], $this->source->resolveFolder($this->volume->uid, null));
        self::assertNull($this->source->resolveFolder('missing-volume', null));
        self::assertNull($this->source->resolveFolder($this->volume->uid, 'missing-folder'));
        $this->folders[805] = new VolumeFolder(['id' => 805, 'uid' => StringHelper::UUID(), 'volumeId' => 702]);
        self::assertNull($this->source->resolveFolder($this->volume->uid, $this->folders[805]->uid));
        unset($this->folders[805]);
        self::assertFalse($this->source->isWithinFolder($this->folders[804], $this->folders[802]));
        $this->folders[802]->name = 'renamed';
        $this->folders[802]->path = 'renamed/';
        self::assertTrue($this->source->isWithinFolder($this->folders[803], $this->folders[802]));
        unset($this->folders[801]);
        self::assertNull($this->source->resolveFolder($this->volume->uid, null));
    }

    public function testLiveCollectionsKeepStableNamesAndBypassPersistentCachesAndRows(): void
    {
        $asset = $this->asset('arrow.SVG');
        $this->asset('not-an-icon.png');
        $this->asset('nested.svg', 803);
        $this->asset('outside.svg', 804);
        $set = $this->saveSet();
        $cache = $this->createMock(IconCacheService::class);
        $cache->expects(self::never())->method('readIconCollection');
        $cache->expects(self::never())->method('writeIconCollection');
        $this->swapPluginComponent('icon-manager', 'iconCache', $cache);
        $icons = IconManager::$plugin->icons->getIconsBySetId($set->id);
        self::assertCount(1, $icons);
        self::assertSame('asset-' . $asset->uid, $icons[0]->name);
        self::assertEmpty($icons[0]->path);
        self::assertSame(0, $this->countRows('{{%iconmanager_icons}}', ['iconSetId' => $set->id]));
        self::assertContains('arrow', $icons[0]->keywords);
        self::assertTrue($icons[0]->matchesKeywords('arrow.svg'));
        self::assertTrue($icons[0]->matchesKeywords('Arrow icon'));
        self::assertTrue($icons[0]->exists());
        self::assertStringContainsString('<rect', (string)$icons[0]->render());
        self::assertStringNotContainsString('<script', (string)$icons[0]->render());
        file_put_contents($this->files . '/icons/arrow.SVG', '<svg xmlns="http://www.w3.org/2000/svg"><circle r="3"/></svg>');
        self::assertStringContainsString('<circle', (string)$icons[0]->getSvg());
        $asset->setFilename('renamed.svg');
        $asset->title = 'Arrow <em>“East”</em> & West';
        IconManager::$plugin->getSettings()->iconSetsVolumeUid = 'different-default';
        $this->swapPluginComponent('icon-manager', 'icons', new IconsService());
        $current = IconManager::$plugin->icons->getIconsBySetId($set->id);
        self::assertSame($icons[0]->name, $current[0]->name);
        self::assertSame('Arrow <em>“East”</em> & West', $current[0]->label);
        self::assertSame('renamed.svg', $current[0]->metadata['filename']);
        $set->settings['includeSubfolders'] = true;
        self::assertCount(2, $this->source->getIcons($set));
        unset($this->source->assets[$asset->uid]);
        self::assertNull($icons[0]->getSvg());
        self::assertFalse($icons[0]->exists());
    }

    public function testRemoteFilesystemReadsAreSanitizedAndDoNotUseLocalPaths(): void
    {
        $asset = $this->asset('remote.svg');
        $set = $this->saveSet();
        $remote = $this->createMock(Fs::class);
        $remote->method('fileExists')->with('icons/remote.svg')->willReturn(true);
        $streams = [];
        $remote->method('getFileStream')->with('icons/remote.svg')->willReturnCallback(function() use (&$streams) {
            $stream = fopen('php://temp', 'r+');
            fwrite($stream, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><circle r="2"/></svg>');
            rewind($stream);
            $streams[] = $stream;
            return $stream;
        });
        $this->volume->setFs($remote);
        try {
            $icon = $this->source->getIcons($set)[0];
            self::assertTrue($icon->exists());
            self::assertStringContainsString('<circle', (string)$icon->getSvg());
            self::assertStringNotContainsString('<script', (string)$icon->render());
            $asset->folderId = 804;
            self::assertFalse($icon->exists());
            self::assertNull($icon->getSvg());
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
    }

    public function testRefreshAndSetDeletionNeverDeleteAssetsOrFolders(): void
    {
        $asset = $this->asset('kept.svg');
        $set = $this->saveSet();
        $before = file_get_contents($this->files . '/icons/kept.svg');
        self::assertCount(1, IconManager::$plugin->icons->getIconsBySetId($set->id));
        $this->asset('new.svg');
        self::assertCount(1, IconManager::$plugin->icons->getIconsBySetId($set->id));
        IconManager::$plugin->icons->refreshIconsForSet($set);
        self::assertCount(2, IconManager::$plugin->icons->getIconsBySetId($set->id));
        self::assertTrue(IconManager::$plugin->iconSets->deleteIconSet($set));
        self::assertSame($before, file_get_contents($this->files . '/icons/kept.svg'));
        self::assertSame($asset, $this->source->assets[$asset->uid]);
        self::assertCount(4, $this->folders);
    }

    public function testMissingAssetFilesAndInvalidBindingsDoNotFallBackToFilesystem(): void
    {
        $this->asset('missing.svg');
        $set = $this->saveSet();
        $icon = $this->source->getIcons($set)[0];
        unlink($this->files . '/icons/missing.svg');
        self::assertFalse($icon->exists());
        self::assertNull($icon->getSvg());
        $set->settings['folderUid'] = $this->folders[804]->uid;
        self::assertFalse($set->validate(['settings']));
        self::assertSame([], $this->source->getIcons($set));
        $set->settings['source'] = 'unknown';
        self::assertFalse($set->validate(['settings']));
        self::assertFalse($set->isFilesystemSource());
        $set->settings = [];
        self::assertTrue($set->isFilesystemSource());
        self::assertTrue($set->validate(['settings']));
    }

    public function testSvgoRejectsAssetSourcesAtCliAndServiceBoundaries(): void
    {
        $set = $this->saveSet();
        $controller = new class('optimize', IconManager::$plugin) extends OptimizeController {
            public function stdout($string): int
            {
                return strlen($string);
            }

            public function stderr($string): int
            {
                return strlen($string);
            }
        };
        $controller->engine = 'svgo';
        self::assertNotNull($set->id);
        $controller->set = $set->id;
        self::assertSame(ExitCode::DATAERR, $controller->actionIndex());
        $catalog = $this->createMock(IconSetsService::class);
        $catalog->method('getAllIconSets')->willReturn([$set]);
        $this->swapPluginComponent('icon-manager', 'iconSets', $catalog);
        $controller->set = 0;
        $controller->interactive = true;
        self::assertSame(ExitCode::DATAERR, $controller->actionIndex());
        $service = $this->createPartialMock(SvgoService::class, ['isAvailable', 'optimizeFile']);
        $service->expects(self::never())->method('isAvailable');
        $service->expects(self::never())->method('optimizeFile');
        $this->expectException(\InvalidArgumentException::class);
        $service->optimizeIconSet($set);
    }

    public function testSourceChangesReplaceOnlyThePluginProjection(): void
    {
        $root = $this->seedTempIconRoot();
        file_put_contents($root . '/local.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1"/></svg>');
        $asset = $this->asset('asset.svg');
        $set = $this->saveSet();
        $boundSettings = $set->settings;
        $set->settings = ['source' => 'filesystem', 'folder' => ''];
        self::assertTrue(IconManager::$plugin->iconSets->saveIconSet($set));
        self::assertSame(1, $this->countRows('{{%iconmanager_icons}}', ['iconSetId' => $set->id]));
        self::assertSame('local', IconManager::$plugin->icons->getIconsBySetId($set->id)[0]->name);
        $set->settings = $boundSettings;
        self::assertTrue(IconManager::$plugin->iconSets->saveIconSet($set));
        self::assertSame(0, $this->countRows('{{%iconmanager_icons}}', ['iconSetId' => $set->id]));
        self::assertSame('asset-' . $asset->uid, IconManager::$plugin->icons->getIconsBySetId($set->id)[0]->name);
        self::assertFileExists($root . '/local.svg');
        self::assertFileExists($this->files . '/icons/asset.svg');
    }

    public function testUnavailableRemoteSourceReturnsMissingIconWithoutFallback(): void
    {
        $this->asset('unavailable.svg');
        $set = $this->saveSet();
        $remote = $this->createMock(Fs::class);
        $remote->method('fileExists')->willThrowException(new \RuntimeException('Storage unavailable'));
        $remote->method('getFileStream')->willThrowException(new \RuntimeException('Storage unavailable'));
        $this->volume->setFs($remote);
        $icon = $this->source->getIcons($set)[0];
        self::assertFalse($icon->exists());
        self::assertNull($icon->getSvg());
        self::assertSame('', (string)$icon->render());
        self::assertFileExists($this->files . '/icons/unavailable.svg');
    }

    private function asset(string $filename, int $folderId = 802): Asset
    {
        $folder = $this->folders[$folderId];
        $asset = new Asset([
            'uid' => StringHelper::UUID(),
            'volumeId' => $this->volume->id,
            'folderId' => $folderId,
            'folderPath' => $folder->path,
            'filename' => $filename,
            'title' => 'Arrow icon',
        ]);
        $this->source->assets[$asset->uid] = $asset;
        FileHelper::createDirectory($this->files . '/' . $folder->path);
        file_put_contents($this->files . '/' . $folder->path . $filename, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="2" height="2"/></svg>');
        return $asset;
    }

    private function saveSet(): IconSet
    {
        $set = new IconSet([
            'name' => self::MARKER_PREFIX . uniqid('assets_', true),
            'type' => 'svg-folder',
            'settings' => [
                'source' => 'asset-volume',
                'volumeUid' => $this->volume->uid,
                'rootFolderUid' => $this->folders[802]->uid,
                'folderUid' => $this->folders[802]->uid,
                'includeSubfolders' => false,
            ],
        ]);
        try {
            self::assertTrue(IconManager::$plugin->iconSets->saveIconSet($set));
        } finally {
            if ($set->id !== null) {
                $this->trackSeededSetId($set->id);
            }
        }
        return $set;
    }
}
