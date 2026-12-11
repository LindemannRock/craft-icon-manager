<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\models;

use Craft;
use craft\base\Model;
use lindemannrock\base\helpers\StoragePathHelper;
use lindemannrock\base\traits\DateFormatSettingsTrait;
use lindemannrock\base\traits\ItemsPerPageSettingsTrait;
use lindemannrock\base\traits\LogLevelSettingsTrait;
use lindemannrock\base\traits\PluginNameSettingsTrait;
use lindemannrock\base\traits\SettingsConfigTrait;
use lindemannrock\base\traits\SettingsDisplayNameTrait;
use lindemannrock\base\traits\SettingsPersistenceTrait;
use lindemannrock\base\validators\StoragePathValidator;
use lindemannrock\base\validators\StorageVolumeValidator;
use lindemannrock\logginglibrary\traits\LoggingTrait;

/**
 * Icon Manager Settings Model
 *
 * @since 1.0.0
 */
class Settings extends Model
{
    use DateFormatSettingsTrait;
    use ItemsPerPageSettingsTrait;
    use LogLevelSettingsTrait;
    use LoggingTrait;
    use PluginNameSettingsTrait;
    use SettingsConfigTrait;
    use SettingsDisplayNameTrait;
    use SettingsPersistenceTrait;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();
        $this->setLoggingHandle('icon-manager');
    }

    /**
     * @var string The name of the plugin as it appears in the Control Panel menu
     */
    public string $pluginName = 'Icon Manager';
    
    /**
     * @var string The path to icon sets folder
     */
    public string $iconSetsPath = '@root/icons';

    /**
     * @var string|null Default asset volume UID for new volume-backed icon sets
     *
     * @since 5.16.0
     */
    public ?string $iconSetsVolumeUid = null;

    /**
     * @var string|null Default main folder UID; null uses the selected volume root
     * @since 5.18.0
     */
    public ?string $iconSetsFolderUid = null;

    /**
     * @var bool Whether to enable icon caching
     */
    public bool $enableCache = true;

    /**
     * @var int Cache duration in seconds (24 hours)
     */
    public int $cacheDuration = 86400;

    /**
     * @var string Cache storage method (file, redis, or craft)
     */
    public string $cacheStorageMethod = 'file';

    /**
     * @var array Default icon set types to enable
     */
    public array $enabledIconTypes = [
        'svg-folder' => true,
        'svg-sprite' => true,
        'font-awesome' => false,
        'material-icons' => false,
        'web-font' => false,
    ];

    /**
     * @inheritdoc
     */
    protected function defineBehaviors(): array
    {
        // The iconSetsPath attribute is resolved + validated
        // through StoragePathValidator / StoragePathHelper, which handle aliases
        // and env vars directly — no EnvAttributeParserBehavior needed.
        return [];
    }

    /**
     * @inheritdoc
     */
    protected function defineRules(): array
    {
        return array_merge([
            [['iconSetsPath'], 'required'],
            [['iconSetsPath'], 'string'],
            [
                'iconSetsPath',
                StoragePathValidator::class,
                'translationCategory' => static::pluginHandle(),
                'allowedAliases' => ['@root', '@storage', '@webroot'],
                'preventWebroot' => false,
                'requireAlias' => true,
            ],
            [['iconSetsVolumeUid', 'iconSetsFolderUid'], 'filter', 'filter' => static fn($value) => trim((string)$value) ?: null],
            [['iconSetsVolumeUid', 'iconSetsFolderUid'], 'string', 'max' => 255],
            ['iconSetsVolumeUid', StorageVolumeValidator::class, 'translationCategory' => static::pluginHandle(), 'preventLocalWebroot' => false, 'requireLocal' => false],
            [['iconSetsVolumeUid', 'iconSetsFolderUid'], function(string $attribute): void {
                $this->validateAssetFolder($attribute);
            }, 'skipOnEmpty' => false],
            [['enableCache'], 'boolean'],
            [['cacheDuration'], 'integer', 'min' => 60, 'max' => 604800],
            [['cacheStorageMethod'], 'in', 'range' => ['file', 'redis', 'craft']],
            [['enabledIconTypes'], 'safe'],
        ], $this->pluginNameSettingsRules(), $this->logLevelSettingsRules(), $this->dateFormatSettingsRules(), $this->itemsPerPageSettingsRules());
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return array_merge([
            'iconSetsPath' => Craft::t('icon-manager', 'Icon Sets Path'),
            'iconSetsVolumeUid' => Craft::t('icon-manager', 'Icon Sets Volume'),
            'iconSetsFolderUid' => Craft::t('icon-manager', 'Main Folder'),
            'enabledIconTypes' => Craft::t('icon-manager', 'Icon Types'),
            'enableCache' => Craft::t('icon-manager', 'Enable Cache'),
            'cacheDuration' => Craft::t('icon-manager', 'Cache Duration'),
            'cacheStorageMethod' => Craft::t('lindemannrock-base', 'Cache Storage Method'),
        ], $this->pluginNameSettingsLabel(), $this->logLevelSettingsLabel(), $this->dateFormatSettingsLabels(), $this->itemsPerPageSettingsLabel());
    }

    /**
     * Custom setter for enabledIconTypes to normalize boolean values
     * Converts string values ("1", "") to proper booleans (true, false)
     *
     * @param array $value
     * @since 1.10.0
     */
    public function setEnabledIconTypes(array $value): void
    {
        // Normalize all values to booleans
        foreach ($value as $type => $enabled) {
            $value[$type] = filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
        }

        $this->enabledIconTypes = $value;
    }

    /**
     * Get the resolved icon sets path
     *
     * @return string
     */
    public function getResolvedIconSetsPath(): string
    {
        return StoragePathHelper::resolve($this->iconSetsPath);
    }

    private function validateAssetFolder(string $attribute): void
    {
        if (!$this->iconSetsFolderUid) {
            return;
        }

        if (!$this->iconSetsVolumeUid) {
            $this->addError($attribute, Craft::t('icon-manager', 'Select a volume before choosing a folder.'));
            return;
        }

        $volume = Craft::$app->getVolumes()->getVolumeByUid($this->iconSetsVolumeUid);
        $folder = Craft::$app->getAssets()->getFolderByUid($this->iconSetsFolderUid);
        if (!$volume || !$folder || (int)$folder->volumeId !== (int)$volume->id) {
            $this->addError($attribute, Craft::t('icon-manager', 'Select a folder in the selected volume.'));
        }
    }

    // =========================================================================
    // Trait Configuration Methods
    // =========================================================================

    /**
     * Database table name for settings storage
     */
    protected static function tableName(): string
    {
        return 'iconmanager_settings';
    }

    /**
     * Plugin handle for config file resolution
     */
    protected static function pluginHandle(): string
    {
        return 'icon-manager';
    }

    /**
     * Fields that should be cast to boolean
     */
    protected static function booleanFields(): array
    {
        return [
            'enableCache',
            'showSeconds',
        ];
    }

    /**
     * Fields that should be cast to integer
     */
    protected static function integerFields(): array
    {
        return [
            'cacheDuration',
            'itemsPerPage',
        ];
    }

    /**
     * Fields that should be JSON encoded/decoded
     */
    protected static function jsonFields(): array
    {
        return [
            'enabledIconTypes',
        ];
    }

    /**
     * Fields to exclude from database save
     */
    protected static function excludeFromSave(): array
    {
        return [];
    }
}
