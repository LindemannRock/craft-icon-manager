<?php
/**
 * Icon Manager explicit SVGO execution tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use lindemannrock\iconmanager\console\OptimizeController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\services\SvgoService;
use lindemannrock\iconmanager\tests\TestCase;
use yii\console\ExitCode;

/**
 * Protects explicit execution and the removal of plugin-managed backups.
 *
 * @since 5.18.0
 */
final class SvgoExecutionTest extends TestCase
{
    public function testCliRejectsMissingAndRetiredEnginesBeforeWritingFiles(): void
    {
        $root = $this->seedTempIconRoot();
        $source = '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>';
        file_put_contents($root . '/original.svg', $source);
        $controller = new class('optimize', IconManager::$plugin) extends OptimizeController {
            public function stdout($string): int
            {
                return strlen($string);
            }

            public function stderr($string): int
            {
                return strlen($string);
            }
        };
        $controller->set = 123456789;
        $controller->path = $root;
        $controller->interactive = false;
        foreach (['', 'php'] as $engine) {
            $controller->engine = $engine;
            self::assertSame(ExitCode::USAGE, $controller->actionIndex());
            self::assertSame(ExitCode::USAGE, $controller->actionVerify());
        }
        self::assertNotContains('noBackup', $controller->options('index'));
        self::assertNotContains('includeRisky', $controller->options('verify'));
        self::assertSame($source, file_get_contents($root . '/original.svg'));
    }

    public function testSvgoProcessesTheRequestedFolderWithoutCallingBackupInfrastructure(): void
    {
        $root = $this->seedTempIconRoot();
        file_put_contents($root . '/original.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $set = new IconSet(['name' => 'SVGO fixture', 'type' => 'svg-folder', 'settings' => ['folder' => '', 'includeSubfolders' => false]]);
        $service = new class() extends SvgoService {
            public function isAvailable(): bool
            {
                return true;
            }

            public function optimizeFile(string $filePath, ?string $customConfigPath = null): array
            {
                file_put_contents($filePath, '<svg xmlns="http://www.w3.org/2000/svg"/>');
                return ['success' => true];
            }
        };
        self::assertFalse(IconManager::$plugin->has('svgOptimizer'));
        ob_start();
        try {
            $result = $service->optimizeIconSet($set);
            self::assertSame(['total' => 1, 'optimized' => 1, 'skipped' => 0, 'errors' => 0], $result);
            self::assertSame('<svg xmlns="http://www.w3.org/2000/svg"/>', file_get_contents($root . '/original.svg'));
            self::assertSame(['.', '..', 'original.svg'], scandir($root));
        } finally {
            ob_end_clean();
        }
    }
}
