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
use lindemannrock\base\helpers\SlugHandleHelper;
use lindemannrock\iconmanager\IconManager;

/**
 * Icon Set Model
 *
 * @since 1.0.0
 */
class IconSet extends Model
{
    /**
     * @var int|null ID
     */
    public ?int $id = null;

    /**
     * @var string Name
     */
    public string $name = '';

    /**
     * @var string Handle
     */
    public string $handle = '';

    /**
     * @var string Type (svg-folder, svg-sprite, font-awesome, material-icons, custom)
     */
    public string $type = '';

    /**
     * @var array Settings specific to the icon set type
     */
    public array $settings = [];

    /**
     * @var bool Enabled
     */
    public bool $enabled = true;

    /**
     * @var int|null Sort order
     */
    public ?int $sortOrder = null;

    /**
     * @var \DateTime|null Date created
     */
    public ?\DateTime $dateCreated = null;

    /**
     * @var \DateTime|null Date updated
     */
    public ?\DateTime $dateUpdated = null;

    /**
     * @var string|null UID
     */
    public ?string $uid = null;

    /**
     * @var Icon[] Cached icons for this set
     */
    private array $_icons = [];

    /**
     * @inheritdoc
     */
    protected function defineRules(): array
    {
        return [
            [['name', 'handle', 'type'], 'required'],
            [['name', 'handle'], 'string', 'max' => 255],
            [['handle'], 'match', 'pattern' => '/^[a-zA-Z][a-zA-Z0-9_-]*$/'],
            [['handle'], 'validateUniqueHandle'],
            [['type'], 'in', 'range' => ['svg-folder', 'svg-sprite', 'font-awesome', 'material-icons', 'web-font', 'custom']],
            [['enabled'], 'boolean'],
            [['sortOrder'], 'integer'],
            [['settings'], 'safe'],
            [['settings'], 'validateSourceSettings'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('icon-manager', 'Name'),
            'handle' => Craft::t('icon-manager', 'Handle'),
            'type' => Craft::t('icon-manager', 'Type'),
            'enabled' => Craft::t('icon-manager', 'Enabled'),
            'sortOrder' => Craft::t('icon-manager', 'Sort Order'),
        ];
    }

    /**
     * Validate that the handle is unique
     *
     * @param string $attribute
     * @since 5.2.0
     */
    public function validateUniqueHandle($attribute)
    {
        $handle = $this->$attribute;

        if (SlugHandleHelper::exists('{{%iconmanager_iconsets}}', 'handle', $handle, [
            'excludeId' => $this->id,
        ])) {
            $this->addError($attribute, Craft::t('icon-manager', 'Handle must be unique.'));
        }
    }

    /**
     * Get the display name for this icon set type
     *
     * @return string
     */
    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'svg-folder' => Craft::t('icon-manager', 'SVG Folder'),
            'svg-sprite' => Craft::t('icon-manager', 'SVG Sprite'),
            'font-awesome' => Craft::t('icon-manager', 'Font Awesome'),
            'material-icons' => Craft::t('icon-manager', 'Material Icons'),
            'web-font' => Craft::t('icon-manager', 'Web Font'),
            'custom' => Craft::t('icon-manager', 'Custom'),
            default => $this->type,
        };
    }

    /**
     * Get type-specific settings
     *
     * @return array
     */
    public function getTypeSettings(): array
    {
        return match ($this->type) {
            'svg-folder' => [
                'source' => $this->getSource(),
                'volumeUid' => $this->settings['volumeUid'] ?? null,
                'folderUid' => $this->settings['folderUid'] ?? null,
                'rootFolderUid' => $this->settings['rootFolderUid'] ?? null,
                'folder' => $this->settings['folder'] ?? '',
                'includeSubfolders' => $this->settings['includeSubfolders'] ?? false,
            ],
            'svg-sprite' => [
                'spriteFile' => $this->settings['spriteFile'] ?? '',
                'prefix' => $this->settings['prefix'] ?? '',
            ],
            'font-awesome' => [
                'version' => $this->settings['version'] ?? '6',
                'license' => $this->settings['license'] ?? 'free',
                'styles' => $this->settings['styles'] ?? ['solid'],
            ],
            'material-icons' => [
                'style' => $this->settings['style'] ?? 'filled',
            ],
            default => $this->settings,
        };
    }
    
    /**
     * Get the SVG folder source; older sets use the filesystem.
     *
     * @since 5.18.0
     */
    public function getSource(): string
    {
        $source = $this->settings['source'] ?? 'filesystem';
        return is_string($source) ? $source : '';
    }

    /** @since 5.18.0 */
    public function isAssetVolumeSource(): bool
    {
        return $this->type === 'svg-folder' && $this->getSource() === 'asset-volume';
    }

    /** @since 5.18.0 */
    public function isFilesystemSource(): bool
    {
        return $this->type === 'svg-folder' && $this->getSource() === 'filesystem';
    }

    /**
     * Validate the source and the explicitly saved asset-folder boundary.
     *
     * @since 5.18.0
     */
    public function validateSourceSettings(string $attribute): void
    {
        if ($this->type !== 'svg-folder') {
            return;
        }
        if (!in_array($this->getSource(), ['filesystem', 'asset-volume'], true)) {
            $this->addError($attribute, Craft::t('icon-manager', 'Select a valid SVG source.'));
        } elseif ($this->isAssetVolumeSource() && IconManager::getInstance()->assetSources->getBoundFolder($this) === null) {
            $this->addError($attribute, Craft::t('icon-manager', 'Select an asset folder within the configured root folder.'));
        }
    }

    /**
     * Get available folders from the icon sets path
     *
     * @return array
     * @since 5.3.0
     */
    public static function getAvailableFolders(): array
    {
        $options = [];
        $basePath = IconManager::getInstance()->getSettings()->getResolvedIconSetsPath();
        
        if (!is_dir($basePath)) {
            return $options;
        }
        
        // Add root folder option
        $options[] = ['label' => '/', 'value' => ''];
        
        // Scan for directories
        self::_scanDirectories($basePath, '', $options);
        
        return $options;
    }
    
    /**
     * Recursively scan directories
     */
    private static function _scanDirectories(string $basePath, string $relativePath, array &$options, int $depth = 0): void
    {
        // is_dir() follows symlinks, so a cycle (or a pathologically deep tree)
        // under the configured icon sets path would recurse without bound. Cap it.
        if ($depth > 8) {
            return;
        }

        $currentPath = $basePath . ($relativePath ? DIRECTORY_SEPARATOR . $relativePath : '');

        if (!is_dir($currentPath)) {
            return;
        }

        $items = scandir($currentPath);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || strpos($item, '.') === 0) {
                continue;
            }

            $itemPath = $currentPath . DIRECTORY_SEPARATOR . $item;
            $relativeItemPath = $relativePath ? $relativePath . '/' . $item : $item;

            if (is_dir($itemPath)) {
                $options[] = [
                    'label' => '/' . $relativeItemPath,
                    'value' => $relativeItemPath,
                ];

                // Recursively scan subdirectories
                self::_scanDirectories($basePath, $relativeItemPath, $options, $depth + 1);
            }
        }
    }

    /**
     * Set the icons for this icon set
     *
     * @param array $icons
     */
    public function setIcons(array $icons): void
    {
        $this->_icons = $icons;
    }

    /**
     * Get the icons for this icon set
     *
     * @return array
     */
    public function getIcons(): array
    {
        return $this->_icons;
    }

    /**
     * Get icon count
     *
     * @return int
     */
    public function getIconCount(): int
    {
        if (!empty($this->_icons)) {
            return count($this->_icons);
        }
        
        // If icons aren't loaded, get count from service
        if ($this->id) {
            $icons = IconManager::getInstance()->icons->getIconsBySetId($this->id);
            return count($icons);
        }

        return 0;
    }

    /**
     * Get WebFont CSS for this icon set (if it's a web-font type)
     *
     * @return string|null
     * @since 1.10.0
     */
    public function getWebFontCss(): ?string
    {
        if ($this->type !== 'web-font') {
            return null;
        }

        return \lindemannrock\iconmanager\iconsets\WebFont::getFontFaceCss($this);
    }
}
