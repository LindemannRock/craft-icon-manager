<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\records;

use craft\db\ActiveRecord;

/**
 * Settings Record
 *
 * @property int $id
 * @property string|null $pluginName
 * @property string $iconSetsPath
 * @property string|null $iconSetsVolumeUid
 * @property string|null $iconSetsFolderUid
 * @property bool $enableCache
 * @property int $cacheDuration
 * @property string $cacheStorageMethod
 * @property string|null $enabledIconTypes
 * @property string $logLevel
 * @property int $itemsPerPage
 * @property \DateTime $dateCreated
 * @property \DateTime $dateUpdated
 * @property string $uid
 * @since 1.0.0
 */
class SettingsRecord extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    public static function tableName(): string
    {
        return '{{%iconmanager_settings}}';
    }
}
