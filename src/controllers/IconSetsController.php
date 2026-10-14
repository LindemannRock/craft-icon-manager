<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\controllers;

use Craft;
use craft\web\Controller;
use lindemannrock\base\helpers\CpNavHelper;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Icon Sets Controller
 *
 * @since 1.0.0
 */
class IconSetsController extends Controller
{
    use LoggingTrait;

    /**
     * @inheritdoc
     */
    public function beforeAction($action): bool
    {
        $user = Craft::$app->getUser();

        // Check permissions based on action
        switch ($action->id) {
            case 'index':
                // View icon sets list requires manageIconSets permission
                if (!$user->checkPermission('iconManager:manageIconSets')) {
                    // Redirect to first accessible section
                    $settings = IconManager::getInstance()->getSettings();
                    $sections = IconManager::getInstance()->getCpSections($settings, false, true);
                    $route = CpNavHelper::firstAccessibleRoute($user, $settings, $sections);
                    if ($route) {
                        Craft::$app->getResponse()->redirect($route)->send();
                        return false;
                    }
                    // No access at all
                    throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to access Icon Manager.'));
                }
                break;

            case 'edit':
                // Edit page requires create (for new) or edit (for existing)
                $iconSetId = Craft::$app->getRequest()->getParam('iconSetId');
                if ($iconSetId) {
                    // Viewing/editing existing icon set
                    if (!$user->checkPermission('iconManager:editIconSets')) {
                        throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to edit icon sets.'));
                    }
                } else {
                    // Creating new icon set
                    if (!$user->checkPermission('iconManager:createIconSets')) {
                        throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to create icon sets.'));
                    }
                }
                break;

            case 'save':
                // Save requires create (for new) or edit (for existing)
                $iconSetId = Craft::$app->getRequest()->getBodyParam('iconSetId');
                if ($iconSetId) {
                    // Editing existing
                    if (!$user->checkPermission('iconManager:editIconSets')) {
                        throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to edit icon sets.'));
                    }
                } else {
                    // Creating new
                    if (!$user->checkPermission('iconManager:createIconSets')) {
                        throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to create icon sets.'));
                    }
                }
                break;

            case 'delete':
            case 'bulk-delete':
                if (!$user->checkPermission('iconManager:deleteIconSets')) {
                    throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to delete icon sets.'));
                }
                break;

            case 'bulk-enable':
            case 'bulk-disable':
            case 'refresh-icons':
                if (!$user->checkPermission('iconManager:editIconSets')) {
                    throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to edit icon sets.'));
                }
                break;
        }

        return parent::beforeAction($action);
    }
    /**
     * Icon sets index
     *
     * @return Response
     */
    public function actionIndex(): Response
    {
        $request = Craft::$app->getRequest();
        $settings = IconManager::getInstance()->getSettings();
        $user = Craft::$app->getUser();

        // ---- Param parsing + allowlist validation -------------------------
        // Every parameter that controls filtering or sorting goes through an
        // explicit allowlist. Off-list values snap back to the default.

        $statusFilter = (string) $request->getQueryParam('status', 'all');
        $validStatuses = ['all', 'enabled', 'disabled'];
        if (!in_array($statusFilter, $validStatuses, true)) {
            $statusFilter = 'all';
        }

        $typeFilter = (string) $request->getQueryParam('type', 'all');
        $validTypes = ['all', 'svg-folder', 'svg-sprite', 'font-awesome', 'material-icons', 'web-font'];
        if (!in_array($typeFilter, $validTypes, true)) {
            $typeFilter = 'all';
        }

        // 64-char defensive clamp on free-text search. Keeps a runaway payload
        // (URL of any length) from reaching the filter loop.
        $search = trim((string) $request->getQueryParam('search', ''));
        if (mb_strlen($search) > 64) {
            $search = mb_substr($search, 0, 64);
        }

        $validSortFields = ['name', 'type', 'iconCount', 'enabled'];
        $sort = (string) $request->getQueryParam('sort', 'name');
        if (!in_array($sort, $validSortFields, true)) {
            $sort = 'name';
        }
        $dir = strtolower((string) $request->getQueryParam('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $page = max(1, (int) $request->getQueryParam('page', 1));
        $limit = max(1, (int) $settings->itemsPerPage);

        // ---- Load + filter ------------------------------------------------
        $iconSets = IconManager::getInstance()->iconSets->getAllIconSets();
        $enabledTypes = $settings->enabledIconTypes ?? [];

        // Filter by allowed types (from settings)
        $iconSets = array_values(array_filter($iconSets, fn($iconSet): bool =>
            ($enabledTypes[$iconSet->type] ?? false) === true
        ));

        if ($statusFilter === 'enabled') {
            $iconSets = array_values(array_filter($iconSets, fn($iconSet): bool => $iconSet->enabled));
        } elseif ($statusFilter === 'disabled') {
            $iconSets = array_values(array_filter($iconSets, fn($iconSet): bool => !$iconSet->enabled));
        }

        if ($typeFilter !== 'all') {
            $iconSets = array_values(array_filter($iconSets, fn($iconSet): bool => $iconSet->type === $typeFilter));
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $iconSets = array_values(array_filter($iconSets, fn($iconSet): bool =>
                stripos((string) $iconSet->name, $needle) !== false ||
                stripos((string) $iconSet->handle, $needle) !== false
            ));
        }

        // ---- Sort + paginate ----------------------------------------------
        $iconSets = $this->sortIconSets($iconSets, $sort, $dir);

        // totalCount is computed *after* filtering so the pager reflects what
        // the user can actually see, not the underlying set size.
        $totalCount = count($iconSets);
        $offset = ($page - 1) * $limit;
        $iconSets = array_slice($iconSets, $offset, $limit);

        return $this->renderTemplate('icon-manager/icon-sets/index', [
            'iconSets' => $iconSets,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'limit' => $limit,
            'totalCount' => $totalCount,
            'canCreate' => $user->checkPermission('iconManager:createIconSets'),
            'canEdit' => $user->checkPermission('iconManager:editIconSets'),
            'canDelete' => $user->checkPermission('iconManager:deleteIconSets'),
        ]);
    }

    /**
     * @param IconSet[] $iconSets
     * @return IconSet[]
     */
    private function sortIconSets(array $iconSets, string $sort, string $dir): array
    {
        // Pre-compute expensive sort values once per icon set. usort can call
        // the comparator O(N log N) times — cache the icon count DB lookup
        // for the duration of this sort.
        $sortValues = [];
        if ($sort === 'iconCount') {
            foreach ($iconSets as $iconSet) {
                $sortValues[$iconSet->id] = $iconSet->getIconCount();
            }
        }

        $multiplier = $dir === 'desc' ? -1 : 1;

        usort($iconSets, function(IconSet $a, IconSet $b) use ($sort, $multiplier, $sortValues): int {
            $cmp = match ($sort) {
                'type' => strcasecmp((string) $a->type, (string) $b->type),
                'iconCount' => $sortValues[$a->id] <=> $sortValues[$b->id],
                'enabled' => ((int) $a->enabled) <=> ((int) $b->enabled),
                default => strcasecmp((string) $a->name, (string) $b->name),
            };

            // Stable tie-break by name so equal primary keys don't shuffle
            // between requests — keeps pagination predictable.
            if ($cmp === 0 && $sort !== 'name') {
                $cmp = strcasecmp((string) $a->name, (string) $b->name);
            }

            return $cmp * $multiplier;
        });

        return $iconSets;
    }

    /**
     * Edit an icon set
     *
     * @param int|null $iconSetId
     * @param IconSet|null $iconSet
     * @return Response
     */
    public function actionEdit(?int $iconSetId = null, ?IconSet $iconSet = null): Response
    {
        // If we have an icon set passed (from save redirect), use it
        if ($iconSet === null) {
            if ($iconSetId) {
                // Force fresh load
                $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId, true);
                if (!$iconSet) {
                    throw new \yii\web\NotFoundHttpException(Craft::t('icon-manager', 'Icon set not found'));
                }
            } else {
                $iconSet = new IconSet();
            }
        }

        $templateVars = [
            'iconSet' => $iconSet,
            'isNew' => !$iconSet->id,
            'availableFolders' => $iconSet->getAvailableFolders(),
            'availableFonts' => \lindemannrock\iconmanager\iconsets\WebFont::getAvailableFonts(),
            'availableSprites' => \lindemannrock\iconmanager\iconsets\SvgSprite::getAvailableSprites(),
        ];

        // Add icons for preview tab
        if ($iconSet->id) {
            $templateVars['icons'] = IconManager::getInstance()->icons->getIconsBySetId($iconSet->id);
        }

        return $this->renderTemplate('icon-manager/icon-sets/edit', $templateVars);
    }

    /**
     * Save an icon set
     *
     * @return Response|null
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $iconSetId = $request->getBodyParam('iconSetId');

        if ($iconSetId) {
            $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
            if (!$iconSet) {
                throw new \yii\web\NotFoundHttpException(Craft::t('icon-manager', 'Icon set not found'));
            }
        } else {
            $iconSet = new IconSet();
        }

        // Populate model
        $iconSet->name = $request->getBodyParam('name');
        $iconSet->handle = $request->getBodyParam('handle');
        $iconSet->type = $request->getBodyParam('type');
        $iconSet->enabled = (bool)$request->getBodyParam('enabled');
        
        // Get settings and ensure proper types
        $settings = $request->getBodyParam('settings', []);

        // Convert includeSubfolders to boolean
        if (isset($settings['includeSubfolders'])) {
            $settings['includeSubfolders'] = (bool)$settings['includeSubfolders'];
        }
        
        // Normalize folder path - ensure it has a leading slash if not empty
        if (isset($settings['folder']) && $settings['folder'] !== '') {
            $settings['folder'] = '/' . ltrim($settings['folder'], '/');
        }
        
        $iconSet->settings = $settings;

        // Save
        if (!IconManager::getInstance()->iconSets->saveIconSet($iconSet)) {
            Craft::$app->getSession()->setError(Craft::t('icon-manager', 'Couldn\'t save icon set.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'iconSet' => $iconSet,
            ]);

            return null;
        }

        Craft::$app->getSession()->setNotice(Craft::t('icon-manager', 'Icon set saved.'));

        return $this->redirectToPostedUrl($iconSet);
    }

    /**
     * Delete an icon set
     *
     * @return Response
     */
    public function actionDelete(): Response
    {
        $this->requirePostRequest();

        $iconSetId = Craft::$app->getRequest()->getRequiredBodyParam('iconSetId');
        $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);

        if (!$iconSet) {
            throw new \yii\web\NotFoundHttpException(Craft::t('icon-manager', 'Icon set not found'));
        }

        if (!IconManager::getInstance()->iconSets->deleteIconSet($iconSet)) {
            if ($this->request->getAcceptsJson()) {
                return $this->asJson(['success' => false, 'error' => Craft::t('icon-manager', 'Couldn\'t delete icon set.')]);
            }
            Craft::$app->getSession()->setError(Craft::t('icon-manager', 'Couldn\'t delete icon set.'));
            return $this->redirectToPostedUrl();
        }

        if ($this->request->getAcceptsJson()) {
            return $this->asJson(['success' => true]);
        }

        Craft::$app->getSession()->setNotice(Craft::t('icon-manager', 'Icon set deleted.'));
        return $this->redirectToPostedUrl();
    }

    /**
     * Bulk enable icon sets
     *
     * @return Response
     * @since 5.10.0
     */
    public function actionBulkEnable(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $iconSetIds = Craft::$app->getRequest()->getRequiredBodyParam('iconSetIds');
        $count = 0;

        foreach ($iconSetIds as $iconSetId) {
            $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
            if ($iconSet) {
                $iconSet->enabled = true;
                if (IconManager::getInstance()->iconSets->saveIconSet($iconSet)) {
                    $count++;
                }
            }
        }

        return $this->asJson([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Bulk disable icon sets
     *
     * @return Response
     * @since 5.10.0
     */
    public function actionBulkDisable(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $iconSetIds = Craft::$app->getRequest()->getRequiredBodyParam('iconSetIds');
        $count = 0;

        foreach ($iconSetIds as $iconSetId) {
            $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
            if ($iconSet) {
                $iconSet->enabled = false;
                if (IconManager::getInstance()->iconSets->saveIconSet($iconSet)) {
                    $count++;
                }
            }
        }

        return $this->asJson([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Bulk delete icon sets
     *
     * @return Response
     * @since 5.10.0
     */
    public function actionBulkDelete(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $iconSetIds = Craft::$app->getRequest()->getRequiredBodyParam('iconSetIds');
        $count = 0;

        foreach ($iconSetIds as $iconSetId) {
            $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
            if ($iconSet && IconManager::getInstance()->iconSets->deleteIconSet($iconSet)) {
                $count++;
            }
        }

        return $this->asJson([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Refresh icons for an icon set
     *
     * @return Response
     * @since 1.9.0
     */
    public function actionRefreshIcons(): Response
    {
        $this->requirePostRequest();

        $iconSetId = Craft::$app->getRequest()->getRequiredBodyParam('iconSetId');
        $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);

        if (!$iconSet) {
            throw new \yii\web\NotFoundHttpException(Craft::t('icon-manager', 'Icon set not found'));
        }

        try {
            IconManager::getInstance()->icons->refreshIconsForSet($iconSet);
            Craft::$app->getSession()->setNotice(Craft::t('icon-manager', 'Icons refreshed.'));
        } catch (\Exception $e) {
            Craft::$app->getSession()->setError(Craft::t('icon-manager', 'Could not refresh icons: {error}', ['error' => $e->getMessage()]));
        }

        return $this->redirectToPostedUrl();
    }
}
