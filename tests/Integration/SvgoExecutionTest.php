<?php
/**
 * Icon Manager explicit SVGO execution tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use Craft;
use craft\helpers\FileHelper;
use lindemannrock\iconmanager\console\OptimizeController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\services\SvgoService;
use lindemannrock\iconmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('optimizationOutcomes')]
    public function testSetResultsAndCommandStatusReflectSubprocessOutcomes(array $outcomes, array $expected): void
    {
        $root = $this->seedTempIconRoot();
        $this->writeOutcomeFiles($root, $outcomes);
        $set = $this->saveFilesystemSet();
        $originalRoot = Craft::getAlias('@root');
        Craft::setAlias('@root', $this->createSvgoProject());

        try {
            $service = new SvgoService();
            ob_start();
            try {
                $result = $service->optimizeIconSet($set);
                $progress = (string)ob_get_contents();
            } finally {
                ob_end_clean();
            }
            self::assertSame($expected, $result);
            self::assertSame($expected['errors'], substr_count($progress, '✗ Error'));
            $this->assertOutcomeFiles($root, $outcomes);

            if (in_array('failed', $outcomes, true)) {
                $failure = $service->optimizeFile($root . '/failed.svg');
                self::assertFalse($failure['success']);
                self::assertSame(23, $failure['returnCode']);
                self::assertStringContainsString('Fixture processing failed', $failure['output']);
            }

            // Give the command the same original files, including any changed by the service.
            $this->writeOutcomeFiles($root, $outcomes);
            $controller = $this->createCapturingController($set);
            ob_start();
            try {
                $status = $controller->actionIndex();
            } finally {
                ob_end_clean();
            }
            self::assertSame($expected['errors'] > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK, $status);
            if ($expected['errors'] > 0) {
                self::assertStringNotContainsString('All files are already optimized', $controller->output);
                self::assertStringContainsString("Errors:          {$expected['errors']}\n", $controller->output);
                self::assertStringContainsString("Optimized:       {$expected['optimized']}\n", $controller->output);
                self::assertStringContainsString("Skipped:         {$expected['skipped']}\n", $controller->output);
            } elseif ($expected['optimized'] === 0) {
                self::assertStringContainsString('All files are already optimized', $controller->output);
            } else {
                self::assertStringContainsString('Optimization Complete!', $controller->output);
            }
            $this->assertOutcomeFiles($root, $outcomes);
        } finally {
            Craft::setAlias('@root', $originalRoot);
        }
    }

    public static function optimizationOutcomes(): array
    {
        return [
            'changed' => [['changed'], ['total' => 1, 'optimized' => 1, 'skipped' => 0, 'errors' => 0]],
            'unchanged' => [['unchanged'], ['total' => 1, 'optimized' => 0, 'skipped' => 1, 'errors' => 0]],
            'failed' => [['failed'], ['total' => 1, 'optimized' => 0, 'skipped' => 0, 'errors' => 1]],
            'mixed' => [['changed', 'unchanged', 'failed'], ['total' => 3, 'optimized' => 1, 'skipped' => 1, 'errors' => 1]],
        ];
    }

    public function testDryRunDoesNotExecuteTheOptimizerOrChangeSourceFiles(): void
    {
        $root = $this->seedTempIconRoot();
        $this->writeOutcomeFiles($root, ['changed', 'failed']);
        $set = $this->saveFilesystemSet();
        $project = $this->createSvgoProject();
        $originalRoot = Craft::getAlias('@root');
        Craft::setAlias('@root', $project);
        try {
            $controller = $this->createCapturingController($set);
            $controller->dryRun = true;
            self::assertSame(ExitCode::OK, $controller->actionIndex());
            self::assertSame($this->sourceSvg('changed'), file_get_contents($root . '/changed.svg'));
            self::assertSame($this->sourceSvg('failed'), file_get_contents($root . '/failed.svg'));
            self::assertFileDoesNotExist($project . '/invocations');
        } finally {
            Craft::setAlias('@root', $originalRoot);
        }
    }

    public function testVerificationReportsFailuresWhileOnlyOptimizingCopies(): void
    {
        $root = $this->seedTempIconRoot();
        $outcomes = ['changed', 'unchanged', 'failed'];
        $this->writeOutcomeFiles($root, $outcomes);
        $set = $this->saveFilesystemSet();
        $originalRoot = Craft::getAlias('@root');
        Craft::setAlias('@root', $this->createSvgoProject());
        try {
            $controller = $this->createCapturingController($set);
            $controller->path = $root;
            self::assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionVerify());
            self::assertStringContainsString('Changed outputs: 1', $controller->output);
            self::assertStringContainsString('Failures:        1', $controller->output);
            foreach ($outcomes as $outcome) {
                self::assertSame($this->sourceSvg($outcome), file_get_contents($root . '/' . $outcome . '.svg'));
            }
            self::assertSame(['.', '..'], scandir(Craft::$app->getRuntimePath() . '/icon-manager/verify-temp'));
        } finally {
            Craft::setAlias('@root', $originalRoot);
        }
    }

    private function createSvgoProject(): string
    {
        $project = $this->createTrackedTempDirectory(self::MARKER_PREFIX . 'svgo_');
        FileHelper::createDirectory($project . '/node_modules/.bin');
        $executable = $project . '/node_modules/.bin/svgo';
        $program = <<<'PHP'
<?php
file_put_contents(dirname(__DIR__, 2) . '/invocations', "called\n", FILE_APPEND);
$source = file_get_contents($argv[1]);
if (str_contains($source, 'data-test-outcome="failed"')) {
    fwrite(STDERR, "Fixture processing failed\n");
    exit(23);
}
if (str_contains($source, 'data-test-outcome="changed"')) {
    file_put_contents($argv[1], '<svg xmlns="http://www.w3.org/2000/svg"/>');
}
exit(0);
PHP;
        file_put_contents($executable, '#!' . PHP_BINARY . "\n" . $program);
        chmod($executable, 0755);
        file_put_contents($project . '/svgo.config.js', 'export default {};');
        return $project;
    }

    private function sourceSvg(string $outcome): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" data-test-outcome="' . $outcome . '"></svg>';
    }

    private function writeOutcomeFiles(string $root, array $outcomes): void
    {
        foreach ($outcomes as $outcome) {
            file_put_contents($root . '/' . $outcome . '.svg', $this->sourceSvg($outcome));
        }
    }

    private function assertOutcomeFiles(string $root, array $outcomes): void
    {
        foreach ($outcomes as $outcome) {
            $expected = $outcome === 'changed' ? '<svg xmlns="http://www.w3.org/2000/svg"/>' : $this->sourceSvg($outcome);
            self::assertSame($expected, file_get_contents($root . '/' . $outcome . '.svg'));
        }
    }

    private function saveFilesystemSet(): IconSet
    {
        $set = new IconSet([
            'name' => self::MARKER_PREFIX . uniqid('svgo_', true),
            'type' => 'svg-folder',
            'settings' => ['folder' => '', 'includeSubfolders' => false],
        ]);
        try {
            self::assertTrue(IconManager::$plugin->iconSets->saveIconSet($set));
        } finally {
            if ($set->id !== null) {
                $this->trackSeededSetId($set->id);
            }
        }
        return $set;
    }

    /**
     * @return OptimizeController&object{output: string}
     */
    private function createCapturingController(IconSet $set): OptimizeController
    {
        $controller = new class('optimize', IconManager::$plugin) extends OptimizeController {
            public string $output = '';

            public function stdout($string): int
            {
                $this->output .= $string;
                return strlen($string);
            }

            public function stderr($string): int
            {
                $this->output .= $string;
                return strlen($string);
            }
        };
        $controller->set = $set->id;
        $controller->engine = 'svgo';
        $controller->interactive = false;
        return $controller;
    }
}
