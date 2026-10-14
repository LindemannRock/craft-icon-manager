<?php
/**
 * LindemannRock Icon Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests;

use Craft;
use craft\db\Connection;
use craft\helpers\FileHelper;
use lindemannrock\base\testing\IntegrationTestCase;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\services\IconSetsService;
use lindemannrock\iconmanager\services\IconsService;
use yii\caching\ArrayCache;
use yii\caching\CacheInterface;

/**
 * Plugin fixtures use exact seeded row IDs, isolated runtime directories and caches.
 * Component swaps are restored by Base; temporary paths are removed on teardown.
 *
 * @since 5.18.0
 */
abstract class TestCase extends IntegrationTestCase
{
    public const MARKER_PREFIX = '__im_test_';

    private ?string $tempIconRoot = null;
    private ?string $savedIconSetsPath = null;

    /** @var list<int> Exact icon-set IDs created by the current test. */
    private array $seededSetIds = [];

    private string $originalRuntimePath;
    private CacheInterface $originalApplicationCache;
    private Connection $fixtureDb;

    /** @var list<string> */
    private array $ownedPaths = [];

    /** @var array<string, mixed> */
    private array $originalSettings = [];

    private bool $fixtureActive = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtureDb = Craft::$app->getDb();
        $this->fixtureActive = true;
        register_shutdown_function(function(): void {
            if (!$this->fixtureActive) {
                return;
            }
            try {
                $this->cleanupOwnedRows();
                $this->cleanupOwnedPaths();
            } catch (\Throwable $error) {
                fwrite(STDERR, 'Icon Manager fixture cleanup failed: ' . $error->getMessage() . "\n");
                exit(1);
            }
        });
        $this->originalSettings = IconManager::$plugin->getSettings()->getAttributes();
        $this->originalRuntimePath = Craft::$app->getRuntimePath();
        $this->originalApplicationCache = Craft::$app->getCache();
        Craft::$app->setRuntimePath($this->createTrackedTempDirectory(self::MARKER_PREFIX . 'runtime_'));
        Craft::$app->set('cache', new ArrayCache());
        $this->swapPluginComponent('icon-manager', 'icons', new IconsService());
        $this->swapPluginComponent('icon-manager', 'iconSets', new IconSetsService());
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            Craft::$app->setRuntimePath($this->originalRuntimePath);
            Craft::$app->set('cache', $this->originalApplicationCache);
            if ($this->savedIconSetsPath !== null) {
                IconManager::getInstance()->getSettings()->iconSetsPath = $this->savedIconSetsPath;
                $this->savedIconSetsPath = null;
            }
            IconManager::$plugin->getSettings()->setAttributes($this->originalSettings, false);
            $this->tempIconRoot = null;
            $this->fixtureActive = false;
        }
    }

    protected function cleanupExternalState(): void
    {
        $this->cleanupOwnedRows();
    }

    private function cleanupOwnedRows(): void
    {
        foreach ($this->seededSetIds as $setId) {
            $this->fixtureDb->createCommand()
                ->delete('{{%iconmanager_icons}}', ['iconSetId' => $setId])->execute();
            $this->fixtureDb->createCommand()
                ->delete('{{%iconmanager_iconsets}}', ['id' => $setId])->execute();
        }
        $this->seededSetIds = [];
    }

    protected function trackTempPath(string $path): void
    {
        parent::trackTempPath($path);
        $this->ownedPaths[] = $path;
    }

    private function cleanupOwnedPaths(): void
    {
        foreach (array_reverse($this->ownedPaths) as $path) {
            if (is_link($path) || is_file($path)) {
                if (!unlink($path)) {
                    throw new \RuntimeException('Unable to remove owned fixture: ' . $path);
                }
            } elseif (is_dir($path)) {
                FileHelper::removeDirectory($path);
            }
        }
        $this->ownedPaths = [];
    }

    /**
     * Create a unique temp directory under the system temp root and re-point
     * the live Settings model's `iconSetsPath` at it. The original alias is
     * restored in tearDown.
     */
    protected function seedTempIconRoot(): string
    {
        if ($this->tempIconRoot !== null) {
            return $this->tempIconRoot;
        }

        $root = $this->createTrackedTempDirectory(self::MARKER_PREFIX);

        $settings = IconManager::getInstance()->getSettings();
        $this->savedIconSetsPath = $settings->iconSetsPath;
        $settings->iconSetsPath = $root;

        $this->tempIconRoot = $root;

        return $root;
    }

    /**
     * Register a seeded icon-set ID immediately after insertion for exact cleanup.
     */
    protected function trackSeededSetId(int $id): void
    {
        if (!in_array($id, $this->seededSetIds, true)) {
            $this->seededSetIds[] = $id;
        }
    }
}
