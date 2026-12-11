<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\services;

use Craft;
use craft\base\Component;
use craft\elements\Asset;
use craft\models\VolumeFolder;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\Icon;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\logginglibrary\traits\LoggingTrait;

/**
 * Reads SVG libraries from explicitly bound Craft asset folders.
 *
 * @since 5.18.0
 */
class AssetSourceService extends Component
{
    use LoggingTrait;

    /** @return list<array{label: string, value: string}> */
    public function getVolumeOptions(): array
    {
        $options = [];
        foreach (Craft::$app->getVolumes()->getAllVolumes() as $volume) {
            if ($this->canManageVolume($volume->uid)) {
                $options[] = ['label' => $volume->name, 'value' => $volume->uid];
            }
        }
        return $options;
    }

    /**
     * Library setup includes assets uploaded by any user in the volume.
     */
    public function canManageVolume(string $volumeUid): bool
    {
        if (Craft::$app->getVolumes()->getVolumeByUid($volumeUid) === null) {
            return false;
        }
        $user = Craft::$app->getUser();
        return $user->checkPermission('viewAssets:' . $volumeUid)
            && $user->checkPermission('viewPeerAssets:' . $volumeUid);
    }

    /**
     * An empty folder UID selects the existing volume root without creating it.
     */
    public function resolveFolder(string $volumeUid, ?string $folderUid): ?VolumeFolder
    {
        $volume = Craft::$app->getVolumes()->getVolumeByUid($volumeUid);
        if ($volume === null) {
            return null;
        }
        $assets = Craft::$app->getAssets();
        $folder = $folderUid !== null && $folderUid !== ''
            ? $assets->getFolderByUid($folderUid)
            : $assets->findFolder(['volumeId' => $volume->id, 'parentId' => ':empty:']);

        return $folder !== null && $folder->volumeId === $volume->id ? $folder : null;
    }

    /** @return list<array{label: string, value: string, id: int, path: string}> */
    public function getFolderOptions(string $volumeUid, ?string $rootFolderUid = null): array
    {
        if (!$this->canManageVolume($volumeUid)) {
            return [];
        }
        $root = $this->resolveFolder($volumeUid, $rootFolderUid);
        if ($root === null) {
            return [];
        }
        $folders = [$root->id => $root] + Craft::$app->getAssets()->getAllDescendantFolders($root);
        $options = [];
        foreach ($folders as $folder) {
            $options[] = [
                'label' => '/' . trim((string)$folder->path, '/'),
                'value' => (string)$folder->uid,
                'id' => (int)$folder->id,
                'path' => (string)$folder->path,
            ];
        }
        return $options;
    }

    /**
     * Compare stable folder ancestry, independent of renamed paths.
     */
    public function isWithinFolder(VolumeFolder $folder, VolumeFolder $root): bool
    {
        if ($folder->volumeId !== $root->volumeId || !$folder->id || !$root->id) {
            return false;
        }
        $seen = [];
        while ($folder !== null && !isset($seen[$folder->id])) {
            if ($folder->id === $root->id) {
                return true;
            }
            $seen[$folder->id] = true;
            $folder = $folder->parentId ? Craft::$app->getAssets()->getFolderById((int)$folder->parentId) : null;
        }
        return false;
    }

    /**
     * Resolve the saved binding; current setup defaults never redirect a set.
     */
    public function getBoundFolder(IconSet $iconSet): ?VolumeFolder
    {
        if (!$iconSet->isAssetVolumeSource()) {
            return null;
        }
        foreach (['volumeUid', 'folderUid', 'rootFolderUid'] as $key) {
            if (!is_string($iconSet->settings[$key] ?? null) || $iconSet->settings[$key] === '') {
                return null;
            }
        }
        $folder = $this->resolveFolder($iconSet->settings['volumeUid'], $iconSet->settings['folderUid']);
        $root = $this->resolveFolder($iconSet->settings['volumeUid'], $iconSet->settings['rootFolderUid']);
        return $folder !== null && $root !== null && $this->isWithinFolder($folder, $root) ? $folder : null;
    }

    /** @return list<Icon> */
    public function getIcons(IconSet $iconSet): array
    {
        $folder = $this->getBoundFolder($iconSet);
        if ($folder === null) {
            return [];
        }
        $icons = [];
        foreach ($this->findAssets($folder, (bool)($iconSet->settings['includeSubfolders'] ?? false)) as $asset) {
            if (strtolower($asset->getExtension()) !== 'svg') {
                continue;
            }
            $name = 'asset-' . $asset->uid;
            $filename = $asset->getFilename();
            $label = (string)($asset->title ?: pathinfo($filename, PATHINFO_FILENAME));
            $icons[] = new Icon([
                'iconSetId' => $iconSet->id,
                'iconSetHandle' => $iconSet->handle,
                'name' => $name,
                'value' => $name,
                'type' => Icon::TYPE_SVG,
                'path' => '',
                'label' => $label,
                'keywords' => array_values(array_unique(array_filter(array_merge([$filename], preg_split('/[-_\s.]+/u', $filename . ' ' . $label) ?: [])))),
                'metadata' => ['source' => 'asset-volume', 'assetUid' => $asset->uid, 'filename' => $filename],
            ]);
        }
        return $icons;
    }

    /**
     * Resolve an icon's current asset and enforce its saved set membership.
     * Public rendering intentionally does not depend on a logged-in editor.
     */
    public function getAssetForIcon(Icon $icon): ?Asset
    {
        $uid = $icon->metadata['assetUid'] ?? null;
        if (!is_string($uid) || $uid === '' || $icon->name !== 'asset-' . $uid || !isset($icon->iconSetId)) {
            return null;
        }
        $set = IconManager::getInstance()->iconSets->getIconSetById($icon->iconSetId);
        $folder = $set !== null ? $this->getBoundFolder($set) : null;
        if ($folder === null) {
            return null;
        }
        $asset = $this->findAssetByUid($uid);
        if ($asset === null || strtolower($asset->getExtension()) !== 'svg' || $asset->getVolumeId() !== $folder->volumeId) {
            return null;
        }
        $assetFolder = Craft::$app->getAssets()->getFolderById($asset->folderId);
        if ($assetFolder === null) {
            return null;
        }
        $matches = ($set->settings['includeSubfolders'] ?? false)
            ? $this->isWithinFolder($assetFolder, $folder)
            : $assetFolder->id === $folder->id;
        return $matches ? $asset : null;
    }

    /** @return Asset[] */
    protected function findAssets(VolumeFolder $folder, bool $includeSubfolders): array
    {
        return Asset::find()
            ->volumeId($folder->volumeId)
            ->folderId($folder->id)
            ->includeSubfolders($includeSubfolders)
            ->kind('image')
            ->orderBy(['filename' => SORT_ASC, 'elements.id' => SORT_ASC])
            ->all();
    }

    protected function findAssetByUid(string $uid): ?Asset
    {
        return Asset::find()->uid($uid)->one();
    }
}
