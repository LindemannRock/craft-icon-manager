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
     * @var string|null Optional asset volume UID for icon set sources
     *
     * Reserved for editor-managed (uploaded) icon sets. Not yet surfaced in the
     * Control Panel — the per-set volume source is wired up in a later release.
     *
     * @since 5.16.0
     */
    public ?string $iconSetsVolumeUid = null;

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
            [['iconSetsVolumeUid'], 'safe'],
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
