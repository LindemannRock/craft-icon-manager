<?php
/**
 * Icon Manager settings schema upgrade.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

namespace lindemannrock\iconmanager\migrations;

use craft\db\Migration;

/**
 * Adds asset-folder defaults and removes retired optimization settings.
 *
 * @since 5.18.0
 */
class m261211_120000_update_icon_set_settings extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $table = '{{%iconmanager_settings}}';

        if (!$this->db->columnExists($table, 'iconSetsFolderUid', true)) {
            $this->addColumn($table, 'iconSetsFolderUid', $this->string()->null());
        }

        // Check each column so earlier manual cleanup and interrupted DDL can resume.
        foreach ([
            'enableOptimization',
            'enableOptimizationBackup',
            'backupPath',
            'backupVolumeUid',
            'scanClipPaths',
            'scanMasks',
            'scanFilters',
            'scanComments',
            'scanInlineStyles',
            'scanLargeFiles',
            'scanWidthHeight',
            'scanWidthHeightWithViewBox',
            'optimizeAllowRiskyRules',
            'optimizeConvertColorsToHex',
            'optimizeConvertCssClasses',
            'optimizeConvertEmptyTags',
            'optimizeConvertInlineStyles',
            'optimizeFixAttributeNames',
            'optimizeFlattenGroups',
            'optimizeMinifyCoordinates',
            'optimizeMinifyTransformations',
            'optimizeRemoveAriaAndRole',
            'optimizeRemoveComments',
            'optimizeRemoveDataAttributes',
            'optimizeRemoveDefaultAttributes',
            'optimizeRemoveDeprecatedAttributes',
            'optimizeRemoveDoctype',
            'optimizeRemoveDuplicateElements',
            'optimizeRemoveEmptyGroups',
            'optimizeRemoveEnableBackground',
            'optimizeRemoveEmptyAttributes',
            'optimizeRemoveEmptyTextElements',
            'optimizeRemoveInkscapeFootprints',
            'optimizeRemoveInvisibleCharacters',
            'optimizeRemoveMetadata',
            'optimizeRemoveNonStandardAttributes',
            'optimizeRemoveNonStandardTags',
            'optimizeRemoveTitleAndDesc',
            'optimizeRemoveUnsafeElements',
            'optimizeRemoveWhitespace',
            'optimizeRemoveUnusedNamespaces',
            'optimizeRemoveUnusedMasks',
            'optimizeRemoveWidthHeight',
            'optimizeScopeSvgStyles',
            'optimizeSortAttributes',
        ] as $column) {
            if ($this->db->columnExists($table, $column, true)) {
                $this->dropColumn($table, $column);
            }
        }

        return true;
    }

    /**
     * Removed setting values can only be recovered from a database backup.
     */
    public function safeDown(): bool
    {
        return false;
    }
}
