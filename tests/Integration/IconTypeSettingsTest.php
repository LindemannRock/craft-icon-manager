<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\services\Config;
use craft\web\Request;
use craft\web\Session;
use lindemannrock\base\helpers\PluginHelper;
use lindemannrock\iconmanager\controllers\SettingsController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\Settings;
use lindemannrock\iconmanager\tests\Fixtures\SettingsInstall;
use lindemannrock\iconmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use yii\web\Response;

/**
 * Config-controlled type maps must render the same state used by the catalogue.
 *
 * @since 5.18.0
 */
final class IconTypeSettingsTest extends TestCase
{
    private array $originalComponents = [];
    private array $configOverrides = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Request resolves the site service during initialization. Load it on
        // the fixture database before entering the temporary settings table.
        Craft::$app->getSites()->getAllSites();
        foreach (['config', 'request', 'session'] as $id) {
            $this->originalComponents[$id] = Craft::$app->has($id) ? Craft::$app->get($id) : null;
        }
        $originalConfig = $this->originalComponents['config'];
        $config = $this->createMock(Config::class);
        $config->method('getConfigFromFile')->willReturnCallback(fn(string $name) => $name === 'icon-manager' ? $this->configOverrides : $originalConfig->getConfigFromFile($name));
        $config->method('getGeneral')->willReturn($originalConfig->getGeneral());
        Craft::$app->set('config', $config);
        Craft::$app->set('session', $this->createMock(Session::class));
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->originalComponents as $id => $component) {
                Craft::$app->set($id, $component);
            }
        } finally {
            parent::tearDown();
        }
    }

    #[DataProvider('configuredMaps')]
    public function testConfiguredMapsLockEverySwitchAndShowEffectiveValues(array $configured): void
    {
        $this->configOverrides = ['enabledIconTypes' => $configured];
        $settings = new Settings();
        PluginHelper::applyConfigOverridesToSettings($settings, 'icon-manager');
        $controls = $this->renderControls($settings);
        self::assertCount(5, $controls);
        foreach ($controls as $type => $control) {
            self::assertTrue($control['disabled'], $type);
            self::assertSame($configured[$type] ?? false, $control['on'], $type);
            self::assertStringContainsString('<code>enabledIconTypes</code>', (string)$control['warning']);
            self::assertStringNotContainsString('enabledIconTypes[', (string)$control['warning']);
        }
    }

    public static function configuredMaps(): array
    {
        return [
            'partial map' => [['svg-folder' => true]],
            'full map' => [[
                'svg-folder' => false,
                'svg-sprite' => true,
                'font-awesome' => false,
                'material-icons' => true,
                'web-font' => false,
            ]],
            'empty map' => [[]],
        ];
    }

    public function testUnconfiguredMapRemainsEditableAndSavesThePostedSelection(): void
    {
        SettingsInstall::withTemporaryTable(function(): void {
            $settings = Settings::loadFromDatabase();
            foreach ($this->renderControls($settings) as $type => $control) {
                self::assertFalse($control['disabled'], $type);
                self::assertSame($settings->enabledIconTypes[$type], $control['on'], $type);
                self::assertNull($control['warning']);
            }

            $posted = ['svg-folder' => '', 'svg-sprite' => '1', 'font-awesome' => '1', 'material-icons' => '', 'web-font' => '1'];
            self::assertSame(302, $this->postTypes($posted)->statusCode);
            self::assertSame([
                'svg-folder' => false,
                'svg-sprite' => true,
                'font-awesome' => true,
                'material-icons' => false,
                'web-font' => true,
            ], Settings::loadFromDatabase()->enabledIconTypes);
        });
    }

    public function testConfiguredMapPreservesSavedValuesWhenASelectionIsPosted(): void
    {
        SettingsInstall::withTemporaryTable(function(): void {
            $stored = Settings::loadFromDatabase()->enabledIconTypes;
            $this->configOverrides = ['enabledIconTypes' => ['svg-folder' => true]];
            self::assertSame(302, $this->postTypes(['svg-folder' => '', 'web-font' => '1'])->statusCode);
            self::assertSame($stored, Settings::loadFromDatabase()->enabledIconTypes);
            self::assertSame(['svg-folder' => true], IconManager::$plugin->getSettings()->enabledIconTypes);
        });
    }

    private function renderControls(Settings $settings): array
    {
        // Execute the shipped Twig and capture the arguments it gives Craft's
        // form macro, keeping the surrounding CP layout outside this fixture.
        $twig = new Environment(new ArrayLoader([
            'settings' => (string)file_get_contents(dirname(__DIR__, 2) . '/src/templates/settings/icon-types.twig'),
            'icon-manager/_layouts/settings' => '{% block content %}{% endblock %}',
            '_includes/forms' => '{% macro lightswitchField(options) %}{{ recordControl(options) }}{% endmacro %}',
            'lindemannrock-base/_components/plugin-credit' => '',
        ]));
        $controls = [];
        $twig->addFunction(new TwigFunction('recordControl', static function(array $options) use (&$controls): string {
            $type = substr($options['id'], strlen('enabledIconTypes-'));
            $controls[$type] = $options;
            return '';
        }));
        foreach (['actionInput', 'redirectInput', 'hiddenInput', 'url'] as $function) {
            $twig->addFunction(new TwigFunction($function, static fn() => ''));
        }
        $twig->addFilter(new TwigFilter('t', static fn(string $message, string $category, array $params = []) => Craft::t($category, $message, $params)));
        $twig->render('settings', [
            'settings' => $settings,
            'craft' => ['app' => Craft::$app],
            'iconHelper' => ['fullName' => 'Icon Manager'],
        ]);
        return $controls;
    }

    private function postTypes(array $values): Response
    {
        $request = new Request(['enableCookieValidation' => false]);
        $request->setBodyParams(['section' => 'icon-types', 'settings' => ['enabledIconTypes' => $values]]);
        Craft::$app->set('request', $request);
        $controller = $this->getMockBuilder(SettingsController::class)
            ->setConstructorArgs(['settings', IconManager::$plugin])
            ->onlyMethods(['requirePostRequest', 'requirePermission', 'redirectToPostedUrl'])
            ->getMock();
        $controller->expects(self::once())->method('requirePermission')->with('iconManager:manageSettings');
        $controller->method('redirectToPostedUrl')->willReturn(new Response(['statusCode' => 302]));
        $originalApp = Craft::$app;
        $app = $this->createMock(\craft\console\Application::class);
        foreach (['getDb', 'getConfig', 'getRequest', 'getPlugins', 'getView', 'getUser', 'getCache', 'getI18n'] as $method) {
            $app->method($method)->willReturnCallback(static fn() => $originalApp->$method());
        }
        $app->method('getSession')->willReturn($originalApp->get('session'));
        Craft::$app = $app;
        try {
            $response = $controller->actionSave();
        } finally {
            Craft::$app = $originalApp;
        }
        self::assertInstanceOf(Response::class, $response);
        return $response;
    }
}
