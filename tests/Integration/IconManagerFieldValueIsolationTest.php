<?php
/**
 * LindemannRock Icon Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\elements\Entry;
use craft\helpers\Json;
use lindemannrock\iconmanager\fields\IconManagerField;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\Icon;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Selected values retain their own labels while sharing catalogue lookup results.
 *
 * @since 5.18.0
 */
final class IconManagerFieldValueIsolationTest extends TestCase
{
    private IconSet $iconSet;
    private int $siteId;

    protected function setUp(): void
    {
        parent::setUp();

        $root = $this->seedTempIconRoot();
        foreach (['home', 'search'] as $name) {
            file_put_contents($root . '/' . $name . '.svg', '<svg xmlns="http://www.w3.org/2000/svg"><path d="M0 0h1v1z"/></svg>');
        }

        IconManager::$plugin->getSettings()->cacheStorageMethod = 'file';
        $this->iconSet = new IconSet([
            'name' => 'Field value fixtures',
            'handle' => 'im-field-values-' . bin2hex(random_bytes(6)),
            'type' => 'svg-folder',
            'settings' => ['folder' => ''],
        ]);

        try {
            self::assertTrue(IconManager::$plugin->iconSets->saveIconSet($this->iconSet));
        } finally {
            if ($this->iconSet->id !== null) {
                $this->trackSeededSetId($this->iconSet->id);
            }
        }
        $this->siteId = Craft::$app->getSites()->getCurrentSite()->id;
    }

    public function testSingleSelectionsKeepTheirLabelsInEitherReadOrder(): void
    {
        $field = new IconManagerField(['handle' => 'icon', 'allowCustomLabels' => true]);
        $catalogue = $this->catalogueIcon('home');
        $svg = $catalogue->getSvg();
        self::assertNotNull($svg);

        foreach ([['Header', 'Footer'], ['Footer', 'Header']] as [$firstLabel, $secondLabel]) {
            $firstData = $this->selection('home', $firstLabel);
            $secondData = $this->selection('home', $secondLabel);
            $first = $field->normalizeValue(Json::encode($firstData), new Entry());
            $second = $field->normalizeValue($secondData, new Entry());

            self::assertInstanceOf(Icon::class, $first);
            self::assertInstanceOf(Icon::class, $second);
            self::assertNotSame($first, $second);
            self::assertNotSame($catalogue, $first);
            self::assertSame($firstLabel, $first->customLabel);
            self::assertSame($secondLabel, $second->customLabel);
            self::assertSame($firstLabel . ' site', $first->getSiteSpecificCustomLabel($this->siteId));
            self::assertSame($secondLabel . ' site', $second->getSiteSpecificCustomLabel($this->siteId));
            self::assertSame($firstLabel . ' site', $first->getDisplayLabel());
            self::assertSame($secondLabel . ' site', $second->jsonSerialize()['label']);
            self::assertSame($svg, $first->getSvg());
            self::assertSame($svg, $second->getSvg());
            self::assertSame($firstData, Json::decode($field->serializeValue($first)));
            self::assertSame($secondData, Json::decode($field->serializeValue($second)));
            self::assertStringContainsString($firstLabel . ' site', $field->getSearchKeywords($first, new Entry()));
            self::assertStringNotContainsString($secondLabel . ' site', $field->getSearchKeywords($first, new Entry()));

            $this->assertCleanCatalogue($catalogue);
        }
    }

    public function testMultipleSelectionsAndAnUnlabeledValueRemainIndependent(): void
    {
        $multiple = new IconManagerField(['handle' => 'icons', 'allowMultiple' => true, 'allowCustomLabels' => true]);
        $single = new IconManagerField(['handle' => 'icon', 'allowCustomLabels' => true]);
        $catalogue = $this->catalogueIcon('home');
        $firstData = [$this->selection('home', 'Navigation'), $this->selection('search', 'Search navigation')];
        $secondData = [$this->selection('home', 'Footer')];

        $first = $multiple->normalizeValue(Json::encode($firstData), new Entry());
        $second = $multiple->normalizeValue($secondData, new Entry());
        $unlabeledData = $this->selection('home');
        $unlabeled = $single->normalizeValue($unlabeledData, new Entry());

        self::assertIsArray($first);
        self::assertIsArray($second);
        self::assertCount(2, $first);
        self::assertCount(1, $second);
        self::assertInstanceOf(Icon::class, $unlabeled);
        self::assertNotSame($first[0], $second[0]);
        self::assertNotSame($first[0], $unlabeled);
        self::assertSame($firstData, Json::decode($multiple->serializeValue($first)));
        self::assertSame($secondData, Json::decode($multiple->serializeValue($second)));
        self::assertSame($unlabeledData, Json::decode($single->serializeValue($unlabeled)));
        self::assertSame('Navigation site', $first[0]->getDisplayLabel());
        self::assertSame('Footer site', $second[0]->getDisplayLabel());
        self::assertNull($unlabeled->customLabel);
        self::assertSame([], $unlabeled->customLabels);
        self::assertSame('Home', $unlabeled->getDisplayLabel());
        $this->assertCleanCatalogue($catalogue);
        $this->assertCleanCatalogue($this->catalogueIcon('search'));
    }

    public function testMissingCatalogueIconRetainsItsSavedValueAndLabels(): void
    {
        $field = new IconManagerField(['handle' => 'icon', 'allowCustomLabels' => true]);
        $data = $this->selection('home', 'Stored');
        $setId = (int)$this->iconSet->id;

        self::assertTrue(IconManager::$plugin->iconSets->deleteIconSet($this->iconSet));
        self::assertNull(IconManager::$plugin->iconSets->getIconSetById($setId));
        $icon = $field->normalizeValue(Json::encode($data), new Entry());

        self::assertInstanceOf(Icon::class, $icon);
        self::assertSame($data, Json::decode($field->serializeValue($icon)));
        self::assertSame('Stored site', $icon->getDisplayLabel());
    }

    /**
     * @return array<string, mixed>
     */
    private function selection(string $name, ?string $label = null): array
    {
        $icon = $this->catalogueIcon($name);
        $data = [
            'iconSetHandle' => $icon->iconSetHandle,
            'name' => $icon->name,
            'type' => $icon->type,
            'value' => $icon->value,
        ];
        if ($label !== null) {
            $data['customLabel'] = $label;
            $data['customLabels'] = [$this->siteId => $label . ' site'];
        }

        return $data;
    }

    private function catalogueIcon(string $name): Icon
    {
        $icon = IconManager::$plugin->icons->getIcon($this->iconSet->handle, $name);
        self::assertInstanceOf(Icon::class, $icon);

        return $icon;
    }

    private function assertCleanCatalogue(Icon $catalogue): void
    {
        self::assertSame($catalogue, $this->catalogueIcon($catalogue->name));
        self::assertNull($catalogue->customLabel);
        self::assertSame([], $catalogue->customLabels);
        self::assertSame(ucfirst($catalogue->name), $catalogue->getDisplayLabel());
    }
}
