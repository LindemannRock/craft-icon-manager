<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\console;

use Craft;
use craft\console\Controller;
use craft\helpers\Console;
use craft\helpers\FileHelper;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\services\SvgoService;
use yii\console\ExitCode;

/**
 * Optimize SVG icons with explicitly selected SVGO
 *
 * @since 1.10.0
 */
class OptimizeController extends Controller
{
    /**
     * @var string Path to an SVG file or directory for rule verification
     */
    public $path = '';

    /**
     * @var bool Keep optimized verification outputs in runtime storage
     */
    public $keepOutputs = false;

    /**
     * @var string The optimization engine to use (explicitly set to svgo)
     */
    public $engine = '';

    /**
     * @var int The icon set ID to optimize
     */
    public $set;

    /**
     * @var string Path to SVGO config file
     */
    public $config;

    /**
     * @var bool Dry run - show what would be optimized without making changes
     */
    public $dryRun = false;

    /**
     * @inheritdoc
     */
    public function options($actionID): array
    {
        $options = parent::options($actionID);
        $options[] = 'engine';
        $options[] = 'set';
        $options[] = 'config';
        $options[] = 'dryRun';
        $options[] = 'path';
        $options[] = 'keepOutputs';
        return $options;
    }

    /**
     * Verify SVGO output against one SVG file or a directory of SVG files.
     *
     * This does not prove visual equivalence, but checks that SVGO can run,
     * produce parseable SVG output, and avoid obvious structural breakage.
     *
     * @return int
     * @since 5.11.3
     */
    public function actionVerify(): int
    {
        if ($this->path === '') {
            $this->stderr("Error: Provide a file or directory path.\n", Console::FG_RED);
            $this->stdout("Example: ./craft icon-manager/optimize/verify --engine=svgo --path=/absolute/path/to/svgs\n");
            return ExitCode::USAGE;
        }

        $resolvedPath = Craft::getAlias($this->path);
        $svgFiles = $this->resolveSvgFiles($resolvedPath);

        if ($svgFiles === []) {
            $this->stderr("No SVG files found at: {$resolvedPath}\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        if ($this->engine !== 'svgo') {
            $this->stderr("Select SVGO explicitly with --engine=svgo. The PHP optimizer is no longer available.\n", Console::FG_RED);
            return ExitCode::USAGE;
        }

        return $this->verifySvgoFiles($resolvedPath, $svgFiles);
    }

    /**
     * Run fixture or corpus verification through the configured SVGO engine.
     *
     * @param string $resolvedPath
     * @param array<int, string> $svgFiles
     * @return int
     */
    private function verifySvgoFiles(string $resolvedPath, array $svgFiles): int
    {
        $svgoService = new SvgoService();

        if (!$svgoService->isAvailable()) {
            $this->stderr("SVGO is not available.\n", Console::FG_RED);
            return ExitCode::UNAVAILABLE;
        }

        $this->stdout("\n");
        $this->stdout("Icon Manager - SVGO Verification\n", Console::FG_CYAN);
        $this->stdout("================================\n\n");
        $this->stdout("Path:         ", Console::FG_YELLOW);
        $this->stdout($resolvedPath . "\n");
        $this->stdout("SVG files:    ", Console::FG_YELLOW);
        $this->stdout(count($svgFiles) . "\n");
        $this->stdout("SVGO path:    ", Console::FG_YELLOW);
        $this->stdout($svgoService->getSvgoPath() . "\n");
        $this->stdout("Config:       ", Console::FG_YELLOW);
        $this->stdout(($this->config ?: $svgoService->getConfigPath() ?: 'default') . "\n\n");

        $failures = [];
        $changedRuns = 0;

        foreach ($svgFiles as $filePath) {
            $relativeLabel = $this->getRelativeDisplayPath($resolvedPath, $filePath);
            $this->stdout("Verifying {$relativeLabel}\n", Console::FG_YELLOW);

            $tempFile = $this->copyToVerificationTemp($filePath);
            $result = $svgoService->optimizeFile($tempFile, $this->config ?: null);

            if (($result['success'] ?? false) === false && (($result['changed'] ?? false) === false)) {
                if (($result['message'] ?? '') !== 'No optimization needed') {
                    $failures[] = [
                        'file' => $filePath,
                        'message' => $result['message'] ?? 'Unknown SVGO error',
                    ];
                    $this->stdout("  [FAIL] " . ($result['message'] ?? 'Unknown SVGO error') . "\n", Console::FG_RED);
                    @unlink($tempFile);
                    continue;
                }
            }

            $optimizedContent = file_get_contents($tempFile);
            if ($optimizedContent === false || !$this->isValidSvgContent($optimizedContent)) {
                $failures[] = [
                    'file' => $filePath,
                    'message' => 'Optimized output is not valid SVG XML',
                ];
                $this->stdout("  [FAIL] Optimized output is not valid SVG XML\n", Console::FG_RED);
                @unlink($tempFile);
                continue;
            }

            if (($result['changed'] ?? false) === true) {
                $changedRuns++;
            }

            if ($this->keepOutputs) {
                $this->persistVerificationOutput($filePath, 'svgo', $optimizedContent);
            }

            @unlink($tempFile);
        }

        $this->stdout("\nSummary\n", Console::FG_CYAN);
        $this->stdout("-------\n");
        $this->stdout("Files checked:   " . count($svgFiles) . "\n");
        $this->stdout("Changed outputs: {$changedRuns}\n");
        $this->stdout("Failures:        " . count($failures) . "\n");

        if ($this->keepOutputs) {
            $this->stdout("Saved outputs:   " . Craft::$app->getRuntimePath() . "/icon-manager/verify/svgo\n");
        }

        if ($failures !== []) {
            $this->stdout("\nFailures\n", Console::FG_RED);
            $this->stdout("--------\n");
            foreach ($failures as $failure) {
                $this->stdout($failure['file'] . " :: " . $failure['message'] . "\n", Console::FG_RED);
            }
            $this->stdout("\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("\nSVGO verification completed without parser or optimizer failures.\n", Console::FG_GREEN);
        $this->stdout("This verifies structural validity, not visual equivalence. Spot-check representative outputs before release.\n\n", Console::FG_YELLOW);

        return ExitCode::OK;
    }

    /**
     * Optimize SVG icons in an icon set
     *
     * @return int
     */
    public function actionIndex(): int
    {
        if ($this->engine !== '' && $this->engine !== 'svgo') {
            $this->stderr("Only explicit --engine=svgo is supported. The PHP optimizer is no longer available.\n", Console::FG_RED);
            return ExitCode::USAGE;
        }

        if (!$this->set) {
            if (!$this->interactive) {
                $this->stderr("Provide --set=<id> --engine=svgo for non-interactive optimization.\n", Console::FG_RED);
                return ExitCode::USAGE;
            }
            return $this->interactiveMode();
        }

        if ($this->engine !== 'svgo') {
            $this->stderr("Select SVGO explicitly with --engine=svgo. SVG source files will be rewritten in place.\n", Console::FG_RED);
            return ExitCode::USAGE;
        }

        // Get icon set
        $iconSet = IconManager::getInstance()->iconSets->getIconSetById($this->set);
        if (!$iconSet) {
            $this->stderr("Error: Icon set #{$this->set} not found\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        // Only SVG folder icon sets can be optimized
        if (!$iconSet->isFilesystemSource()) {
            $this->stderr("Error: Only filesystem SVG folder icon sets can be optimized\n", Console::FG_RED);
            $this->stdout("Icon set '{$iconSet->name}' is type: {$iconSet->type}\n");
            return ExitCode::DATAERR;
        }

        $this->stdout("\n");
        $this->stdout("Icon Manager - SVG Optimization\n", Console::FG_CYAN);
        $this->stdout("================================\n\n");
        $this->stdout("Icon Set: ", Console::FG_YELLOW);
        $this->stdout("{$iconSet->name} (#{$iconSet->id})\n");
        $this->stdout("Engine:   ", Console::FG_YELLOW);
        $this->stdout("{$this->engine}\n");

        if ($this->dryRun) {
            $this->stdout("Mode:     ", Console::FG_YELLOW);
            $this->stdout("Dry run (no changes will be made)\n", Console::FG_GREY);
        }

        $this->stdout("\n");

        return $this->optimizeWithSvgo($iconSet);
    }

    /**
     * Interactive mode - prompts for icon set and engine selection
     */
    private function interactiveMode(): int
    {
        $this->stdout("\n");
        $this->stdout("Icon Manager - SVG Optimization\n", Console::FG_CYAN);
        $this->stdout("================================\n\n");

        // Get all SVG folder icon sets
        $allIconSets = IconManager::getInstance()->iconSets->getAllIconSets();
        $svgFolderSets = array_filter($allIconSets, function($set) {
            return $set->isFilesystemSource() && $set->enabled;
        });

        if (empty($svgFolderSets)) {
            $this->stderr("No filesystem SVG folder icon sets found.\n", Console::FG_RED);
            $this->stdout("\nCreate a filesystem SVG folder icon set first in the Control Panel.\n");
            return ExitCode::DATAERR;
        }

        // Show available icon sets
        $this->stdout("Available Icon Sets:\n\n", Console::FG_YELLOW);

        $choices = [];
        $index = 1;
        foreach ($svgFolderSets as $set) {
            $this->stdout("  [{$index}] ", Console::FG_GREY);
            $this->stdout("{$set->name}", Console::FG_GREEN);
            $this->stdout(" (ID: {$set->id})\n");
            $choices[$index] = $set;
            $index++;
        }

        $this->stdout("\n");

        // Prompt for icon set
        $choice = $this->prompt("Select an icon set [1-" . count($choices) . "]:", [
            'required' => true,
            'validator' => function($input) use ($choices) {
                return isset($choices[(int)$input]) ? true : 'Invalid choice';
            },
        ]);

        $selectedSet = $choices[(int)$choice];
        $this->set = $selectedSet->id;

        $this->stdout("\n");
        $this->stdout("Selected: ", Console::FG_YELLOW);
        $this->stdout("{$selectedSet->name}\n\n");

        $svgoService = new SvgoService();
        if (!$svgoService->isAvailable()) {
            $this->stderr("SVGO is not available. Run icon-manager/optimize/check for installation guidance.\n", Console::FG_RED);
            return ExitCode::UNAVAILABLE;
        }

        if (!$this->confirm("Use SVGO for this icon set? SVGO rewrites source SVG files in place.", false)) {
            return ExitCode::OK;
        }
        $this->engine = 'svgo';

        // If SVGO selected, ask about configuration
        if ($this->engine === 'svgo' && !$this->config) {
            $svgoService = new SvgoService();
            $existingConfig = $svgoService->getConfigPath();

            if ($existingConfig) {
                $this->stdout("✓ Using project config: ", Console::FG_GREEN);
                $this->stdout($existingConfig . "\n\n");
            } else {
                $this->stdout("No SVGO config found in project root.\n\n", Console::FG_YELLOW);
                $this->stdout("Optimization Presets:\n\n", Console::FG_YELLOW);
                $this->stdout("  [1] ", Console::FG_GREY);
                $this->stdout("Safe", Console::FG_GREEN);
                $this->stdout(" - Remove metadata, comments (preserves visual elements)\n");
                $this->stdout("  [2] ", Console::FG_GREY);
                $this->stdout("Balanced", Console::FG_GREEN);
                $this->stdout(" - Safe + cleanup IDs, remove hidden elements\n");
                $this->stdout("  [3] ", Console::FG_GREY);
                $this->stdout("Aggressive", Console::FG_GREEN);
                $this->stdout(" - Balanced + merge paths, convert colors (may affect styling)\n");
                $this->stdout("  [4] ", Console::FG_GREY);
                $this->stdout("Default", Console::FG_GREEN);
                $this->stdout(" - Use SVGO defaults (no custom config)\n");

                $this->stdout("\n");

                $preset = $this->prompt("Select optimization preset [1-4]:", [
                    'required' => true,
                    'default' => '1',
                    'validator' => function($input) {
                        return in_array($input, ['1', '2', '3', '4']) ? true : 'Invalid choice';
                    },
                ]);

                // Create temporary config based on preset
                if ($preset !== '4') {
                    $this->config = $this->createTempConfig($preset);
                    $this->stdout("\n");
                    $this->stdout("✓ Using temporary config (", Console::FG_GREEN);
                    $this->stdout(["Safe", "Balanced", "Aggressive"][(int)$preset - 1]);
                    $this->stdout(" preset)\n");
                }

                $this->stdout("\n");
            }
        }

        // Run optimization
        return $this->actionIndex();
    }

    /**
     * Optimize using SVGO
     */
    private function optimizeWithSvgo($iconSet): int
    {
        // Check if SVGO is available
        $svgoService = new SvgoService();

        if (!$svgoService->isAvailable()) {
            $this->stderr("✗ SVGO not found in project\n\n", Console::FG_RED);
            $this->stdout("To use SVGO optimization, install it first:\n\n");

            // Detect package manager
            $projectRoot = \Craft::getAlias('@root');
            $packageManager = $this->detectPackageManager($projectRoot);

            $this->stdout("  ", Console::FG_GREY);

            if ($packageManager === 'pnpm') {
                $this->stdout("pnpm add -D svgo\n", Console::FG_GREEN);
            } elseif ($packageManager === 'yarn') {
                $this->stdout("yarn add --dev svgo\n", Console::FG_GREEN);
            } else {
                $this->stdout("npm install --save-dev svgo\n", Console::FG_GREEN);
            }

            $this->stdout("\n");
            $this->stdout("Then run the command again.\n");
            $this->stdout("\n");
            $this->stdout("Optional: Create a custom svgo.config.js in your project root.\n");
            $this->stdout("See documentation for example configuration.\n\n");

            return ExitCode::UNAVAILABLE;
        }

        $this->stdout("✓ SVGO found: ", Console::FG_GREEN);
        $this->stdout($svgoService->getSvgoPath() . "\n");

        // Determine which config to use
        $configToUse = null;
        if ($this->config) {
            // User provided --config flag
            $configToUse = $this->config;
            $this->stdout("✓ Config:     ", Console::FG_GREEN);
            $this->stdout($configToUse . " (user provided)\n");
        } elseif ($svgoService->getConfigPath()) {
            // Project has svgo.config.js
            $configToUse = $svgoService->getConfigPath();
            $this->stdout("✓ Config:     ", Console::FG_GREEN);
            $this->stdout($configToUse . " (project config)\n");
        } else {
            // No config found - default to Safe preset
            $configToUse = $this->createTempConfig('1');
            $this->stdout("✓ Config:     ", Console::FG_YELLOW);
            $this->stdout("Using Safe preset (no project config found)\n");
        }

        $this->stdout("\n");

        // Run optimization
        if ($this->dryRun) {
            $this->stdout("Dry run mode - no files will be modified\n\n", Console::FG_GREY);
            return ExitCode::OK;
        }

        try {
            $result = $svgoService->optimizeIconSet($iconSet, $configToUse);

            $this->stdout("\n");

            // Check if there were any files to process
            if ($result['total'] === 0) {
                $this->stdout("No SVG files found in this icon set.\n", Console::FG_YELLOW);
                $this->stdout("\nCheck that the icon set path is correct and contains SVG files.\n");
                $this->stdout("\n");
                return ExitCode::OK;
            }

            // Check if everything was already optimized (no changes made)
            if ($result['optimized'] === 0 && $result['errors'] === 0) {
                $this->stdout("✓ All files are already optimized!\n", Console::FG_GREEN);
                $this->stdout("\nNo changes needed.\n");
                $this->stdout("\n");
                return ExitCode::OK;
            }

            $this->stdout("Optimization Complete!\n", Console::FG_GREEN);
            $this->stdout("=====================\n\n");
            $this->stdout("Files processed: ", Console::FG_YELLOW);
            $this->stdout("{$result['total']}\n");
            $this->stdout("Optimized:       ", Console::FG_GREEN);
            $this->stdout("{$result['optimized']}\n");
            $this->stdout("Skipped:         ", Console::FG_GREY);
            $this->stdout("{$result['skipped']}\n");
            $this->stdout("Errors:          ", Console::FG_RED);
            $this->stdout("{$result['errors']}\n");

            if ($result['errors'] > 0) {
                $this->stdout("\nSome files had errors. Check the logs for details.\n", Console::FG_YELLOW);
            }

            $this->stdout("\n");

            return $result['errors'] > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
        } catch (\Exception $e) {
            $this->stderr("\n✗ Optimization failed: " . $e->getMessage() . "\n\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Detect which package manager is being used
     */
    private function detectPackageManager(string $projectRoot): string
    {
        if (file_exists($projectRoot . '/pnpm-lock.yaml')) {
            return 'pnpm';
        }
        if (file_exists($projectRoot . '/yarn.lock')) {
            return 'yarn';
        }
        return 'npm';
    }

    /**
     * Create temporary SVGO config file based on preset
     */
    private function createTempConfig(string $preset): string
    {
        $runtimePath = \Craft::$app->getRuntimePath();
        $tempPath = $runtimePath . '/icon-manager/svgo-preset-' . $preset . '.js';

        // Ensure directory exists
        $dir = dirname($tempPath);
        if (!is_dir($dir)) {
            \craft\helpers\FileHelper::createDirectory($dir);
        }

        $configs = [
            '1' => "export default {
    plugins: [
        'removeDoctype',
        'removeXMLProcInst',
        'removeComments',
        'removeMetadata',
        'removeEditorsNSData',
        'cleanupAttrs',
        'removeEmptyAttrs',
        'removeEmptyContainers',
    ],
};",
            '2' => "export default {
    plugins: [
        'removeDoctype',
        'removeXMLProcInst',
        'removeComments',
        'removeMetadata',
        'removeEditorsNSData',
        'cleanupAttrs',
        'removeEmptyAttrs',
        'removeEmptyContainers',
        'removeHiddenElems',
        'removeEmptyText',
        'cleanupIds',
        'removeUselessDefs',
    ],
};",
            '3' => "export default {
    plugins: [
        {
            name: 'preset-default',
            params: {
                overrides: {
                    convertColors: true,
                    mergePaths: true,
                },
            },
        },
        'cleanupIds',
    ],
};",
        ];

        file_put_contents($tempPath, $configs[$preset]);
        return $tempPath;
    }

    /**
     * Check SVGO availability
     *
     * @return int
     */
    public function actionCheck(): int
    {
        $this->stdout("\n");
        $this->stdout("Checking SVGO availability...\n", Console::FG_CYAN);
        $this->stdout("============================\n\n");

        $svgoService = new SvgoService();

        if ($svgoService->isAvailable()) {
            $this->stdout("✓ SVGO is installed\n\n", Console::FG_GREEN);
            $this->stdout("Path:    ", Console::FG_YELLOW);
            $this->stdout($svgoService->getSvgoPath() . "\n");

            if ($svgoService->getConfigPath()) {
                $this->stdout("Config:  ", Console::FG_YELLOW);
                $this->stdout($svgoService->getConfigPath() . "\n");
            } else {
                $this->stdout("Config:  ", Console::FG_YELLOW);
                $this->stdout("Not found (using defaults)\n", Console::FG_GREY);
            }

            $this->stdout("\n");
            $this->stdout("You can now use SVGO for optimization:\n");
            $this->stdout("  ./craft icon-manager/optimize --set=ID --engine=svgo\n\n");

            return ExitCode::OK;
        } else {
            $this->stderr("✗ SVGO is not installed\n\n", Console::FG_RED);

            $projectRoot = \Craft::getAlias('@root');
            $packageManager = $this->detectPackageManager($projectRoot);

            $this->stdout("Install with:\n  ", Console::FG_GREY);

            if ($packageManager === 'pnpm') {
                $this->stdout("pnpm add -D svgo\n\n", Console::FG_GREEN);
            } elseif ($packageManager === 'yarn') {
                $this->stdout("yarn add --dev svgo\n\n", Console::FG_GREEN);
            } else {
                $this->stdout("npm install --save-dev svgo\n\n", Console::FG_GREEN);
            }

            return ExitCode::UNAVAILABLE;
        }
    }

    /**
     * @return array<int, string>
     */
    private function resolveSvgFiles(string $path): array
    {
        if (is_file($path)) {
            return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg' ? [$path] : [];
        }

        if (!is_dir($path)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'svg') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    private function isValidSvgContent(string $content): bool
    {
        if (trim($content) === '') {
            return false;
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $document = new \DOMDocument();
        $loaded = $document->loadXML($content, \LIBXML_NONET);
        $errors = libxml_get_errors();

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || $errors !== []) {
            return false;
        }

        $root = $document->documentElement;

        return $root instanceof \DOMElement && strtolower($root->localName ?: $root->nodeName) === 'svg';
    }

    private function persistVerificationOutput(string $sourceFilePath, string $ruleName, string $content): void
    {
        $baseDir = Craft::$app->getRuntimePath() . '/icon-manager/verify/' . $ruleName;
        FileHelper::createDirectory($baseDir);
        file_put_contents($baseDir . '/' . basename($sourceFilePath), $content);
    }

    private function copyToVerificationTemp(string $sourceFilePath): string
    {
        $tempDir = Craft::$app->getRuntimePath() . '/icon-manager/verify-temp';
        FileHelper::createDirectory($tempDir);

        $tempFile = $tempDir . '/' . uniqid('svgo-', true) . '-' . basename($sourceFilePath);
        copy($sourceFilePath, $tempFile);

        return $tempFile;
    }

    private function getRelativeDisplayPath(string $basePath, string $filePath): string
    {
        if (is_dir($basePath)) {
            $prefix = rtrim($basePath, '/') . '/';
            if (str_starts_with($filePath, $prefix)) {
                return substr($filePath, strlen($prefix));
            }
        }

        return basename($filePath);
    }
}
