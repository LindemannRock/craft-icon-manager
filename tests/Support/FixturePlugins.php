<?php

/**
 * Icon Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Support;

use craft\services\Plugins;
use ReflectionProperty;

/**
 * Registers the package to Craft's Composer plugin inventory in fixtures.
 *
 * The injection is process-local and leaves the shared Composer installation
 * untouched, including vendor/craftcms/plugins.php.
 *
 * @internal
 * @since 5.18.0
 */
final class FixturePlugins extends Plugins
{
    public string $fixturePackageRoot = '';

    public function init(): void
    {
        parent::init();

        $packageRoot = realpath($this->fixturePackageRoot);
        if ($packageRoot === false || !is_file($packageRoot . '/composer.json')) {
            throw new \RuntimeException('The fixture package root is invalid.');
        }

        $property = new ReflectionProperty(Plugins::class, '_composerPluginInfo');
        $pluginInfo = $property->getValue($this);
        if (!is_array($pluginInfo)) {
            throw new \RuntimeException('Craft did not initialize its Composer plugin inventory.');
        }

        $manifest = json_decode((string)file_get_contents($packageRoot . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $sourcePath = $packageRoot . '/src';
        $config = $manifest['extra'];
        $handle = $config['handle'];
        unset($config['handle']);
        $pluginInfo[$handle] = array_merge($config, [
            'basePath' => $sourcePath,
            'aliases' => ['@lindemannrock/iconmanager' => $sourcePath],
            'version' => $manifest['version'],
            'description' => $manifest['description'],
            'packageName' => $manifest['name'],
        ]);
        $property->setValue($this, $pluginInfo);
    }
}
