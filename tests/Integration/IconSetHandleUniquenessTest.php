<?php
/**
 * LindemannRock Icon Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Pins icon set handle normalization and duplicate handling.
 *
 * @since 5.15.0
 */
final class IconSetHandleUniquenessTest extends TestCase
{
    private string $handlePrefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handlePrefix = 'im-test-' . bin2hex(random_bytes(6)) . '-';
    }

    public function testNewDuplicateIconSetHandleAutoSuffixesWithHyphen(): void
    {
        $this->saveSeedIconSet($this->handlePrefix . 'icons');

        $iconSet = $this->makeIconSet('Icons', $this->handlePrefix . 'icons');

        $saved = IconManager::getInstance()->iconSets->saveIconSet($iconSet);
        if ($iconSet->id !== null) {
            $this->trackSeededSetId($iconSet->id);
        }
        self::assertTrue($saved, implode(', ', $iconSet->getFirstErrors()));
        self::assertSame($this->handlePrefix . 'icons-1', $iconSet->handle);
        self::assertNotSame($this->handlePrefix . 'icons1', $iconSet->handle);
    }

    public function testExistingIconSetDuplicateHandleRejects(): void
    {
        $this->saveSeedIconSet($this->handlePrefix . 'icons-one');
        $iconSet = $this->saveSeedIconSet($this->handlePrefix . 'icons-two');

        $iconSet->handle = $this->handlePrefix . 'icons-one';

        self::assertFalse(IconManager::getInstance()->iconSets->saveIconSet($iconSet));
        self::assertSame('Handle must be unique.', $iconSet->getFirstError('handle'));
    }

    public function testIconSetHandleNormalizesToKebabSlug(): void
    {
        $iconSet = $this->makeIconSet('Icons', $this->handlePrefix . 'Mixed Case');

        $saved = IconManager::getInstance()->iconSets->saveIconSet($iconSet);
        if ($iconSet->id !== null) {
            $this->trackSeededSetId($iconSet->id);
        }
        self::assertTrue($saved, implode(', ', $iconSet->getFirstErrors()));
        self::assertSame($this->handlePrefix . 'mixed-case', $iconSet->handle);
    }

    private function makeIconSet(string $name, string $handle): IconSet
    {
        $iconSet = new IconSet();
        $iconSet->name = $name;
        $iconSet->handle = $handle;
        $iconSet->type = 'custom';
        $iconSet->enabled = true;
        $iconSet->sortOrder = 0;
        $iconSet->settings = [];

        return $iconSet;
    }

    private function saveSeedIconSet(string $handle): IconSet
    {
        $iconSet = $this->makeIconSet($handle, $handle);

        $saved = IconManager::getInstance()->iconSets->saveIconSet($iconSet);
        if ($iconSet->id !== null) {
            $this->trackSeededSetId($iconSet->id);
        }
        self::assertTrue($saved, implode(', ', $iconSet->getFirstErrors()));
        $this->trackSeededSetId((int)$iconSet->id);

        return $iconSet;
    }
}
