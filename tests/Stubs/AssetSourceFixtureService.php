<?php
/**
 * Icon Manager asset-source fixtures.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Stubs;

use Craft;
use craft\elements\Asset;
use craft\models\VolumeFolder;
use lindemannrock\iconmanager\services\AssetSourceService;

/**
 * Owns an in-memory Asset query result without creating Craft elements or volumes.
 *
 * @since 5.18.0
 */
class AssetSourceFixtureService extends AssetSourceService
{
    /** @var array<string, Asset> */
    public array $assets = [];
    public int $queries = 0;

    protected function findAssets(VolumeFolder $folder, bool $includeSubfolders): array
    {
        $this->queries++;
        return array_values(array_filter($this->assets, function(Asset $asset) use ($folder, $includeSubfolders): bool {
            $assetFolder = Craft::$app->getAssets()->getFolderById($asset->folderId);
            return $assetFolder !== null && $asset->getVolumeId() === $folder->volumeId
                && ($includeSubfolders ? $this->isWithinFolder($assetFolder, $folder) : $assetFolder->id === $folder->id);
        }));
    }

    protected function findAssetByUid(string $uid): ?Asset
    {
        return $this->assets[$uid] ?? null;
    }
}
