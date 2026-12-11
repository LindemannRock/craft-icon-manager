<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\services;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\helpers\Db;

use craft\helpers\FileHelper;
use craft\helpers\StringHelper;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\Icon;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\logginglibrary\traits\LoggingTrait;

/**
 * Icons Service
 *
 * @since 1.0.0
 */
class IconsService extends Component
{
    use LoggingTrait;

    /**
     * @var array Cache of icons by set ID
     */
    private array $_iconsBySetId = [];

    /**
     * Initialize the service
     */
    public function init(): void
    {
        parent::init();
        $this->setLoggingHandle('icon-manager');
    }

    /**
     * Get all icons for an icon set
     *
     * @param int $iconSetId
     * @return Icon[]
     */
    public function getIconsBySetId(int $iconSetId): array
    {
        if (isset($this->_iconsBySetId[$iconSetId])) {
            return $this->_iconsBySetId[$iconSetId];
        }
        
        $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
        if ($iconSet !== null && $iconSet->isAssetVolumeSource()) {
            return $this->_iconsBySetId[$iconSetId] = IconManager::getInstance()->assetSources->getIcons($iconSet);
        }

        if ($iconSet) {
            $cached = IconManager::getInstance()->iconCache->readIconCollection($iconSetId, $iconSet);
            if ($cached->isHit()) {
                /** @var Icon[] $icons */
                $icons = $cached->value;
                $this->_iconsBySetId[$iconSetId] = $icons;
                return $icons;
            }
        }

        $icons = $this->_loadIconsFromDatabase($iconSetId);
        if ($iconSet) {
            IconManager::getInstance()->iconCache->writeIconCollection($iconSetId, $iconSet, $icons);
        }
        $this->_iconsBySetId[$iconSetId] = $icons;

        return $icons;
    }
    
    /**
     * Load icons from database
     */
    private function _loadIconsFromDatabase(int $iconSetId): array
    {
        $startTime = microtime(true);

        $results = (new Query())
            ->select([
                'id',
                'iconSetId',
                'name',
                'label',
                'path',
                'keywords',
                'metadata',
            ])
            ->from(['{{%iconmanager_icons}}'])
            ->where(['iconSetId' => $iconSetId])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $icons = [];
        $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);

        if ($iconSet) {
            foreach ($results as $result) {
                $icons[] = $this->_createIconFromRecord($result, $iconSet);
            }
        }

        $duration = microtime(true) - $startTime;

        // Log warning for slow operations
        if ($duration > 1.0) {
            $this->logWarning("Slow icon loading detected for icon set", [
                'iconSetId' => $iconSetId,
                'duration' => round($duration, 3),
                'iconCount' => count($icons),
            ]);
        }

        return $icons;
    }

    /**
     * Get a specific icon
     */
    public function getIcon(string $iconSetHandle, string $iconName): ?Icon
    {
        $iconSet = IconManager::getInstance()->iconSets->getIconSetByHandle($iconSetHandle);
        if (!$iconSet) {
            return null;
        }

        $icons = $this->getIconsBySetId($iconSet->id);
        
        foreach ($icons as $icon) {
            if ($icon->name === $iconName) {
                return $icon;
            }
        }

        return null;
    }

    /**
     * Refresh icons for an icon set
     */
    public function refreshIconsForSet(IconSet $iconSet, bool $invalidateAfterCommit = true): void
    {
        IconManager::getInstance()->iconCache->invalidateSet($iconSet->id, [$iconSet->type]);
        $this->clearMemoryCacheForSet($iconSet->id);

        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();

        try {
            // Delete existing icons
            $db->createCommand()
                ->delete('{{%iconmanager_icons}}', ['iconSetId' => $iconSet->id])
                ->execute();

            // Scan for new icons based on type
            $icons = $iconSet->isAssetVolumeSource() ? [] : $this->_scanIconsForSet($iconSet);

            // Insert new icons
            foreach ($icons as $icon) {
                $db->createCommand()
                    ->insert('{{%iconmanager_icons}}', [
                        'iconSetId' => $iconSet->id,
                        'name' => $icon['name'],
                        'label' => $icon['label'] ?? '',
                        'path' => $icon['path'] ?? '',
                        'keywords' => json_encode($icon['keywords'] ?? []),
                        'metadata' => json_encode($icon['metadata'] ?? []),
                        'dateCreated' => Db::prepareDateForDb(new \DateTime()),
                        'dateUpdated' => Db::prepareDateForDb(new \DateTime()),
                        'uid' => StringHelper::UUID(),
                    ])
                    ->execute();
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $e;
        }

        $this->clearMemoryCacheForSet($iconSet->id);
        if ($invalidateAfterCommit) {
            IconManager::getInstance()->iconCache->invalidateSet($iconSet->id, [$iconSet->type]);
        }
    }

    /**
     * Search icons across all sets
     */
    public function searchIcons(string $query, array $iconSetHandles = []): array
    {
        $results = [];
        $iconSets = [];

        if (empty($iconSetHandles)) {
            $iconSets = IconManager::getInstance()->iconSets->getAllEnabledIconSets();
        } else {
            $iconSets = IconManager::getInstance()->iconSets->getIconSetsByHandles($iconSetHandles);
        }

        foreach ($iconSets as $iconSet) {
            $icons = $this->getIconsBySetId($iconSet->id);
            
            foreach ($icons as $icon) {
                if ($icon->matchesKeywords($query)) {
                    $results[] = $icon;
                }
            }
        }

        return $results;
    }

    /**
     * Scan icons for a set based on its type
     */
    private function _scanIconsForSet(IconSet $iconSet): array
    {
        switch ($iconSet->type) {
            case 'svg-folder':
                return $this->_scanSvgFolder($iconSet);
            case 'svg-sprite':
                return $this->_scanSvgSprite($iconSet);
            case 'font-awesome':
                return $this->_getFontAwesomeIcons($iconSet);
            case 'material-icons':
                return $this->_getMaterialIcons($iconSet);
            case 'web-font':
                return $this->_getWebFontIcons($iconSet);
            default:
                return [];
        }
    }

    /**
     * Scan SVG folder for icons
     */
    private function _scanSvgFolder(IconSet $iconSet): array
    {
        if (!$iconSet->isFilesystemSource()) {
            throw new \InvalidArgumentException('Only filesystem SVG folder sources can be scanned from disk.');
        }
        $icons = [];
        $settings = $iconSet->getTypeSettings();
        $folder = $settings['folder'] ?? '';
        $includeSubfolders = $settings['includeSubfolders'] ?? false;

        $basePath = FileHelper::normalizePath(IconManager::getInstance()->getSettings()->getResolvedIconSetsPath());

        // If folder is empty, use the base path itself
        if (empty($folder)) {
            $folderPath = $basePath;
        } else {
            $folderPath = FileHelper::normalizePath($basePath . DIRECTORY_SEPARATOR . $folder);
        }

        // Reject `folder` settings whose resolved path escapes the icons base
        // (admin path-traversal guard).
        if (!str_starts_with($folderPath . DIRECTORY_SEPARATOR, $basePath . DIRECTORY_SEPARATOR)) {
            $this->logWarning("Icon set folder escapes base path", [
                'iconSetId' => $iconSet->id,
                'folder' => $folder,
                'basePath' => $basePath,
                'resolvedPath' => $folderPath,
            ]);
            return $icons;
        }

        if (!is_dir($folderPath)) {
            $this->logWarning("Folder path does not exist", ['folderPath' => $folderPath]);
            return $icons;
        }

        $files = FileHelper::findFiles($folderPath, [
            'only' => ['*.svg'],
            'except' => ['_*'],
            'recursive' => $includeSubfolders,
        ]);

        $this->logInfo("Found SVG files", [
            'count' => count($files),
            'folderPath' => $folderPath,
        ]);

        foreach ($files as $file) {
            $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file);
            $name = pathinfo($file, PATHINFO_FILENAME);
            
            // Create label from filename
            $label = StringHelper::titleize($name);

            // Try to extract keywords from SVG metadata
            $keywords = $this->_extractSvgKeywords($file);

            $icons[] = [
                'name' => $name,
                'label' => $label,
                'path' => $relativePath, // Store ONLY the relative path
                'keywords' => $keywords,
                'metadata' => [
                    'type' => Icon::TYPE_SVG,
                    'relativePath' => $relativePath,
                ],
            ];
        }

        return $icons;
    }

    /**
     * Get icons from SVG sprite
     */
    private function _scanSvgSprite(IconSet $iconSet): array
    {
        $iconObjects = \lindemannrock\iconmanager\iconsets\SvgSprite::getIcons($iconSet);

        // Convert Icon objects to arrays for database storage
        $icons = [];
        foreach ($iconObjects as $icon) {
            $icons[] = [
                'name' => $icon->name,
                'label' => $icon->label,
                'path' => $icon->path,
                'keywords' => $icon->keywords,
                'metadata' => $icon->metadata,
            ];
        }

        return $icons;
    }

    /**
     * Get Font Awesome icons
     */
    private function _getFontAwesomeIcons(IconSet $iconSet): array
    {
        // Use the dedicated Font Awesome handler
        $handler = new \lindemannrock\iconmanager\iconsets\FontAwesome($iconSet);
        return $handler->getIcons();
    }

    /**
     * Get Material Icons
     */
    private function _getMaterialIcons(IconSet $iconSet): array
    {
        // Use the dedicated Material Icons handler
        $handler = new \lindemannrock\iconmanager\iconsets\MaterialIcons($iconSet);
        return $handler->getIcons();
    }

    /**
     * Extract keywords from SVG file
     */
    private function _extractSvgKeywords(string $file): array
    {
        $keywords = [];
        
        // Check for metadata file
        $metadataFile = dirname($file) . '/metadata.json';
        if (file_exists($metadataFile)) {
            $metadata = json_decode(file_get_contents($metadataFile), true);
            $filename = pathinfo($file, PATHINFO_FILENAME);
            if (isset($metadata[$filename]['keywords'])) {
                $keywords = $metadata[$filename]['keywords'];
            }
        }

        // Also add parts of the filename as keywords
        $name = pathinfo($file, PATHINFO_FILENAME);
        $parts = preg_split('/[-_\s]+/', $name);
        $keywords = array_merge($keywords, $parts);

        return array_unique($keywords);
    }

    /**
     * Create icon from database record
     */
    private function _createIconFromRecord(array $record, IconSet $iconSet): Icon
    {
        $metadata = json_decode($record['metadata'], true) ?: [];
        
        $icon = new Icon();
        $icon->id = $record['id'];
        $icon->iconSetId = $record['iconSetId'];
        $icon->iconSetHandle = $iconSet->handle;
        $icon->name = $record['name'];
        $icon->label = $record['label'];
        $icon->path = $record['path'];
        $icon->keywords = json_decode($record['keywords'], true) ?: [];
        $icon->metadata = $metadata;
        
        // Set type from metadata
        $icon->type = $metadata['type'] ?? Icon::TYPE_SVG;
        
        // Set value based on type
        switch ($icon->type) {
            case Icon::TYPE_SPRITE:
                $icon->value = $metadata['spriteId'] ?? $icon->name;
                break;
            case Icon::TYPE_FONT:
                // For WebFont icons with unicode, use cssPrefix for the base class
                // For Material Icons, use the className
                if (isset($metadata['unicode'])) {
                    // Extract base prefix from className (e.g., "icon" from "icon-glyph-e933")
                    $className = $metadata['className'] ?? 'icon';
                    $icon->value = preg_replace('/-.*$/', '', $className);
                } else {
                    $icon->value = $metadata['className'] ?? $icon->name;
                }
                break;
            default:
                $icon->value = $icon->name;
        }

        return $icon;
    }
    
    /**
     * Clear memory cache
     */
    public function clearMemoryCache(): void
    {
        $cacheCount = count($this->_iconsBySetId);
        $this->_iconsBySetId = [];

        if ($cacheCount > 0) {
            $this->logInfo("Cleared memory cache for icon sets", ['cacheCount' => $cacheCount]);
        }
    }

    /**
     * Clear one icon set from the request-local cache.
     *
     * @since 5.18.0
     */
    public function clearMemoryCacheForSet(int $iconSetId): void
    {
        unset($this->_iconsBySetId[$iconSetId]);
    }

    /**
     * Get WebFont icons
     */
    private function _getWebFontIcons(IconSet $iconSet): array
    {
        $iconObjects = \lindemannrock\iconmanager\iconsets\WebFont::getIcons($iconSet);

        // Convert Icon objects to arrays for database storage
        $icons = [];
        foreach ($iconObjects as $icon) {
            $icons[] = [
                'name' => $icon->name,
                'label' => $icon->label,
                'path' => $icon->path,
                'keywords' => $icon->keywords,
                'metadata' => $icon->metadata,
            ];
        }

        return $icons;
    }
}
