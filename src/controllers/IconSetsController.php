<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\iconmanager\controllers;

use Craft;
use craft\helpers\Assets;
use craft\models\VolumeFolder;
use craft\web\Controller;
use lindemannrock\base\helpers\CpNavHelper;
use lindemannrock\base\helpers\SlugHandleHelper;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\iconmanager\models\IconSet;
use lindemannrock\iconmanager\records\IconSetRecord;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use yii\base\UserException;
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
    public function actionEdit(?int $iconSetId = null, ?IconSet $iconSet = null, string $assetFolderMode = 'existing', string $assetFolderName = ''): Response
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

        if ($iconSet->id) {
            $storedSet = IconManager::getInstance()->iconSets->getIconSetById($iconSet->id, true);
            if ($storedSet) {
                $this->_requireAssetManagement($storedSet);
            }
        }

        $templateVars = [
            'iconSet' => $iconSet,
            'assetSource' => $this->_assetSourceContext($iconSet),
            'assetFolderMode' => $assetFolderMode,
            'assetFolderName' => $assetFolderName,
            'isNew' => !$iconSet->id,
            'availableFolders' => $iconSet->getAvailableFolders(),
            'localRoot' => IconManager::getInstance()->getSettings()->getResolvedIconSetsPath(),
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
        $assetFolderMode = $request->getBodyParam('assetFolderMode', 'existing');
        $assetFolderName = $request->getBodyParam('assetFolderName', '');
        if (!in_array($assetFolderMode, ['existing', 'new'], true) || !is_string($assetFolderName)) {
            throw new \yii\web\BadRequestHttpException('Invalid folder setup payload.');
        }

        if ($iconSetId) {
            $iconSet = IconManager::getInstance()->iconSets->getIconSetById($iconSetId);
            if (!$iconSet) {
                throw new \yii\web\NotFoundHttpException(Craft::t('icon-manager', 'Icon set not found'));
            }
        } else {
            $iconSet = new IconSet();
        }

        $this->_requireAssetManagement($iconSet);

        // Keep the persisted binding separate from submitted settings and cached models.
        $previousType = $iconSet->type;
        $previousSettings = $iconSet->settings;
        $iconSet = clone $iconSet;

        // Populate model
        $iconSet->name = $request->getBodyParam('name');
        $iconSet->handle = $request->getBodyParam('handle');
        $iconSet->type = $request->getBodyParam('type');
        $iconSet->enabled = (bool)$request->getBodyParam('enabled');
        
        // Get settings and ensure proper types
        $settings = $request->getBodyParam('settings', []);
        if (!is_array($settings)) {
            throw new \yii\web\BadRequestHttpException('Invalid settings payload.');
        }

        // Convert includeSubfolders to boolean
        if (isset($settings['includeSubfolders'])) {
            $settings['includeSubfolders'] = (bool)$settings['includeSubfolders'];
        }
        
        if (isset($settings['folder']) && !is_string($settings['folder'])) {
            throw new \yii\web\BadRequestHttpException('Invalid folder payload.');
        }

        // Normalize folder path - ensure it has a leading slash if not empty
        if (isset($settings['folder']) && $settings['folder'] !== '') {
            $settings['folder'] = '/' . ltrim($settings['folder'], '/');
        }
        
        $iconSet->settings = $settings;

        $plugin = IconManager::getInstance();
        if (!$this->_validateAssetSource($iconSet, $previousType, $previousSettings)) {
            return $this->_failedSave($iconSet, $assetFolderMode, $assetFolderName);
        }

        $createdFolder = null;
        if ($assetFolderMode === 'new') {
            // The parent is validated as the temporary binding before any filesystem write.
            $iconSet->handle = SlugHandleHelper::normalizeSlug($iconSet->handle, (string)$iconSet->name);
            if (!$iconSet->id && $iconSet->handle !== '') {
                $iconSet->handle = SlugHandleHelper::makeUnique(IconSetRecord::tableName(), 'handle', $iconSet->handle);
            }
            if (!$iconSet->validate()) {
                return $this->_failedSave($iconSet, $assetFolderMode, $assetFolderName);
            }
            $createdFolder = $this->_createAssetFolder($iconSet, $assetFolderName);
            if (!$createdFolder) {
                return $this->_failedSave($iconSet, $assetFolderMode, $assetFolderName);
            }
            // Craft's folder record is committed before the separate icon-set transaction.
            // Keep it selected on a failed save, so retries do not create it twice.
            $iconSet->settings['folderUid'] = $createdFolder->uid;
            $assetFolderMode = 'existing';
        }

        $originalId = $iconSet->id;
        try {
            $saved = $plugin->iconSets->saveIconSet($iconSet);
        } catch (\Throwable $error) {
            if (!$createdFolder) {
                throw $error;
            }
            $plugin->iconSets->clearCache();
            $persisted = $iconSet->id ? $plugin->iconSets->getIconSetById($iconSet->id, true) : null;
            // Post-commit cache/logging failures must not masquerade as a rolled-back save.
            $saved = $persisted && ($persisted->settings['folderUid'] ?? null) === $createdFolder->uid;
            if (!$saved) {
                $iconSet->id = $originalId;
                $plugin->iconSets->clearCache();
            }
        }
        if (!$saved) {
            return $this->_failedSave($iconSet, $assetFolderMode, $assetFolderName);
        }

        Craft::$app->getSession()->setNotice(Craft::t('icon-manager', 'Icon set saved.'));

        return $this->redirectToPostedUrl($iconSet);
    }

    private function _failedSave(IconSet $iconSet, string $mode, string $name): null
    {
        Craft::$app->getSession()->setError(Craft::t('icon-manager', 'Couldn\'t save icon set.'));
        Craft::$app->getUrlManager()->setRouteParams([
            'iconSet' => $iconSet,
            'assetFolderMode' => $mode,
            'assetFolderName' => $name,
        ]);
        return null;
    }

    private function _createAssetFolder(IconSet $iconSet, string $name): ?VolumeFolder
    {
        if (!$iconSet->isAssetVolumeSource()) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'Select a valid SVG source.'));
            return null;
        }
        $volumeUid = $iconSet->settings['volumeUid'];
        if (!Craft::$app->getUser()->checkPermission('createFolders:' . $volumeUid)) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'You do not have permission to create folders in this volume.'));
            return null;
        }
        $normalizedName = Assets::prepareAssetName($name, false);
        if (trim($name) === '' || in_array(trim($name), ['.', '..'], true) ||
            preg_match('~[/\\\\\x00-\x1f\x7f]~', $name) ||
            $normalizedName === '' || in_array($normalizedName, ['.', '..'], true) ||
            preg_match('~[/\\\\\x00-\x1f\x7f]~', $normalizedName)) {
            $iconSet->addError('assetFolderName', Craft::t('icon-manager', 'Enter a valid folder name.'));
            return null;
        }
        $parent = IconManager::getInstance()->assetSources->getBoundFolder($iconSet);
        if (!$parent) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'Select an asset folder within the configured root folder.'));
            return null;
        }
        $folder = new VolumeFolder([
            'name' => $normalizedName,
            'parentId' => $parent->id,
            'volumeId' => $parent->volumeId,
            'path' => $parent->path . $normalizedName . '/',
        ]);
        try {
            Craft::$app->getAssets()->createFolder($folder);
        } catch (\Throwable $error) {
            $iconSet->addError('assetFolderName', $error instanceof UserException ? $error->getMessage() : Craft::t('icon-manager', 'Could not create folder.'));
            return null;
        }
        return $folder;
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
     * Build the asset source form from a persisted binding or current defaults.
     * Submitted values never define the volume or the allowed root.
     *
     * @return array<string, mixed>
     */
    private function _assetSourceContext(IconSet $iconSet): array
    {
        $plugin = IconManager::getInstance();
        $stored = $iconSet->id ? $plugin->iconSets->getIconSetById($iconSet->id, true) : null;
        $hasBinding = $stored && $stored->type === 'svg-folder' && ($stored->settings['source'] ?? 'filesystem') === 'asset-volume';
        $volumeUid = $hasBinding ? ($stored->settings['volumeUid'] ?? '') : ($plugin->getSettings()->iconSetsVolumeUid ?? '');
        $rootUid = $hasBinding ? ($stored->settings['rootFolderUid'] ?? '') : ($plugin->getSettings()->iconSetsFolderUid ?? '');
        $root = $volumeUid !== '' ? $plugin->assetSources->resolveFolder($volumeUid, $rootUid) : null;
        $canManage = $volumeUid !== '' && $plugin->assetSources->canManageVolume($volumeUid);
        $volume = $volumeUid !== '' ? Craft::$app->getVolumes()->getVolumeByUid($volumeUid) : null;
        $folders = $canManage && $root ? $plugin->assetSources->getFolderOptions($volumeUid, $root->uid) : [];

        $selectedFolder = $iconSet->settings['folderUid'] ?? ($hasBinding ? ($stored->settings['folderUid'] ?? '') : ($root?->uid ?? ''));

        return [
            'volumeUid' => $volumeUid,
            'volumeName' => $canManage ? ($volume->name ?? '') : '',
            'rootFolderUid' => $root?->uid ?? $rootUid,
            'folderUid' => is_string($selectedFolder) ? $selectedFolder : '',
            'folders' => $folders,
            'available' => $canManage && $root !== null,
            'hasBinding' => $hasBinding,
            'canCreate' => $canManage && $root !== null && Craft::$app->getUser()->checkPermission('createFolders:' . $volumeUid),
        ];
    }

    /**
     * Bind a submitted folder to the server-owned root before the service validates and saves.
     *
     * @param array<string, mixed> $previousSettings
     */
    private function _validateAssetSource(IconSet $iconSet, ?string $previousType, array $previousSettings): bool
    {
        if ($iconSet->type !== 'svg-folder') {
            return true;
        }

        $settings = $iconSet->settings;
        $source = $settings['source'] ?? ($previousType === 'svg-folder' ? ($previousSettings['source'] ?? 'filesystem') : 'filesystem');
        if (!in_array($source, ['filesystem', 'asset-volume'], true)) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'Select a valid SVG source.'));
            return false;
        }
        $settings['source'] = $source;
        $hadBinding = $previousType === 'svg-folder' && ($previousSettings['source'] ?? 'filesystem') === 'asset-volume';
        if ($hadBinding && !IconManager::getInstance()->assetSources->canManageVolume($previousSettings['volumeUid'] ?? '')) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'You do not have permission to use this volume.'));
            return false;
        }
        if ($source === 'filesystem') {
            unset($settings['volumeUid'], $settings['rootFolderUid'], $settings['folderUid']);
            $iconSet->settings = $settings;
            return true;
        }

        $plugin = IconManager::getInstance();
        $volumeUid = $hadBinding ? ($previousSettings['volumeUid'] ?? '') : ($plugin->getSettings()->iconSetsVolumeUid ?? '');
        $rootUid = $hadBinding ? ($previousSettings['rootFolderUid'] ?? '') : ($plugin->getSettings()->iconSetsFolderUid ?? '');
        $root = $volumeUid !== '' ? $plugin->assetSources->resolveFolder($volumeUid, $rootUid) : null;
        if (!$root) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'The saved asset location is unavailable or you do not have permission to view it.'));
            return false;
        }
        if (!$plugin->assetSources->canManageVolume($volumeUid)) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'You do not have permission to use this volume.'));
            return false;
        }
        if ((isset($settings['volumeUid']) && $settings['volumeUid'] !== $volumeUid) ||
            (isset($settings['rootFolderUid']) && $settings['rootFolderUid'] !== $root->uid)) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'The asset volume and main folder cannot be changed for this icon set.'));
            return false;
        }

        $folderUid = $settings['folderUid'] ?? ($hadBinding ? ($previousSettings['folderUid'] ?? '') : $root->uid);
        $folder = is_string($folderUid) && $folderUid !== '' ? $plugin->assetSources->resolveFolder($volumeUid, $folderUid) : null;
        if (!$folder || !$plugin->assetSources->isWithinFolder($folder, $root)) {
            $iconSet->addError('settings', Craft::t('icon-manager', 'Select an asset folder within the configured root folder.'));
            return false;
        }

        unset($settings['folder']);
        $settings['volumeUid'] = $volumeUid;
        $settings['rootFolderUid'] = $root->uid;
        $settings['folderUid'] = $folder->uid;
        $iconSet->settings = $settings;
        return true;
    }

    private function _requireAssetManagement(IconSet $iconSet): void
    {
        if ($iconSet->type === 'svg-folder' && ($iconSet->settings['source'] ?? 'filesystem') === 'asset-volume' &&
            !IconManager::getInstance()->assetSources->canManageVolume($iconSet->settings['volumeUid'] ?? '')) {
            throw new ForbiddenHttpException(Craft::t('icon-manager', 'You do not have permission to use this volume.'));
        }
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

        $this->_requireAssetManagement($iconSet);

        try {
            IconManager::getInstance()->icons->refreshIconsForSet($iconSet);
            Craft::$app->getSession()->setNotice(Craft::t('icon-manager', 'Icons refreshed.'));
        } catch (\Exception $e) {
            Craft::$app->getSession()->setError(Craft::t('icon-manager', 'Could not refresh icons: {error}', ['error' => $e->getMessage()]));
        }

        return $this->redirectToPostedUrl();
    }
}
