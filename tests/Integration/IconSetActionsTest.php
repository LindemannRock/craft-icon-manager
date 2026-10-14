<?php
/**
 * Icon Manager action surface tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\iconmanager\tests\Integration;

use lindemannrock\iconmanager\controllers\IconSetsController;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\tests\TestCase;

/**
 * Retains browsing actions without exposing removed filesystem mutations.
 *
 * @since 5.18.0
 */
final class IconSetActionsTest extends TestCase
{
    public function testFilesystemMutationActionsCannotBeDispatched(): void
    {
        $controller = new IconSetsController('icon-sets', IconManager::$plugin);
        foreach (['optimize', 'apply-optimizations', 'get-backups', 'restore-backup', 'get-svg-files', 'save-optimized-svgs', 'delete-backup'] as $id) {
            self::assertNull($controller->createAction($id), $id);
        }
        foreach (['edit', 'refresh-icons'] as $id) {
            self::assertNotNull($controller->createAction($id), $id);
        }
    }
}
