<?php
/**
 * Icon Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025 LindemannRock
 */

namespace lindemannrock\iconmanager\controllers;

use Craft;
use craft\web\Controller;
use lindemannrock\iconmanager\IconManager;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Utilities Controller
 *
 * @since 1.9.0
 */
class UtilitiesController extends Controller
{
    use LoggingTrait;

    /**
     * @inheritdoc
     */
    public function beforeAction($action): bool
    {
        $user = Craft::$app->getUser();

        switch ($action->id) {
            case 'refresh-all-icons':
                if (!$user->checkPermission('iconManager:editIconSets')) {
                    throw new ForbiddenHttpException(Craft::t('icon-manager', 'User does not have permission to refresh icons.'));
                }
                break;
        }

        return parent::beforeAction($action);
    }

    /**
     * Refresh all icon sets
     *
     * @return Response
     */
    public function actionRefreshAllIcons(): Response
    {
        $this->requirePostRequest();

        try {
            $iconSets = IconManager::getInstance()->iconSets->getAllIconSets();
            $refreshed = 0;
            $failed = 0;

            foreach ($iconSets as $iconSet) {
                try {
                    IconManager::getInstance()->icons->refreshIconsForSet($iconSet);
                    $refreshed++;
                } catch (\Exception $e) {
                    $this->logError("Failed to refresh icon set", [
                        'iconSetName' => $iconSet->name,
                        'error' => $e->getMessage(),
                    ]);
                    $failed++;
                }
            }

            if ($failed > 0) {
                Craft::$app->getSession()->setNotice(
                    Craft::t('icon-manager', 'Refreshed {refreshed} icon sets. {failed} failed.', [
                        'refreshed' => $refreshed,
                        'failed' => $failed,
                    ])
                );
            } else {
                Craft::$app->getSession()->setNotice(
                    Craft::t('icon-manager', 'Successfully refreshed {count} icon sets.', [
                        'count' => $refreshed,
                    ])
                );
            }
        } catch (\Exception $e) {
            $this->logError("Failed to refresh all icons", ['error' => $e->getMessage()]);
            Craft::$app->getSession()->setError(
                Craft::t('icon-manager', 'Could not refresh icons: {error}', ['error' => $e->getMessage()])
            );
        }

        return $this->redirectToPostedUrl();
    }
}
