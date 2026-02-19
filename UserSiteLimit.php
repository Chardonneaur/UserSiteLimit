<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UserSiteLimit;

use Piwik\Common;
use Piwik\Db;
use Piwik\Piwik;
use Piwik\Plugins\UsersManager\API as UsersManagerAPI;

class UserSiteLimit extends \Piwik\Plugin
{
    public function registerEvents(): array
    {
        return [
            'API.Request.dispatch' => 'onApiRequestDispatch',
        ];
    }

    public function install(): void
    {
        $table = Common::prefixTable('user_site_limit');
        try {
            Db::exec("CREATE TABLE IF NOT EXISTS `$table` (
                `user_login` VARCHAR(100) NOT NULL,
                `site_limit` INT NOT NULL DEFAULT -1,
                PRIMARY KEY (`user_login`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=DYNAMIC");
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'already exists') === false) {
                throw $e;
            }
        }
    }

    public function uninstall(): void
    {
        $table = Common::prefixTable('user_site_limit');
        Db::exec("DROP TABLE IF EXISTS `$table`");
    }

    /**
     * Intercepts UsersManager.setUserAccess calls to enforce per-user site limits.
     *
     * @param array  $finalParameters Request parameters by name
     * @param string $pluginName      Plugin being called
     * @param string $methodName      Method being called
     */
    public function onApiRequestDispatch(array &$finalParameters, string $pluginName, string $methodName): void
    {
        if ($pluginName !== 'UsersManager' || $methodName !== 'setUserAccess') {
            return;
        }

        // Only superadmins can set access; non-superadmins will be rejected by UsersManager itself
        if (!Piwik::hasUserSuperUserAccess()) {
            return;
        }

        $userLogin = $finalParameters['userLogin'] ?? null;
        $access    = $finalParameters['access'] ?? null;
        $idSites   = $finalParameters['idSites'] ?? [];

        if (!$userLogin || !$access) {
            return;
        }

        // 'noaccess' is a removal — no limit applies
        if ($access === 'noaccess') {
            return;
        }

        // Superadmins are exempt from site limits
        $superUsers  = UsersManagerAPI::getInstance()->getUsersHavingSuperUserAccess();
        $superLogins = array_column($superUsers, 'login');
        if (in_array($userLogin, $superLogins, true)) {
            return;
        }

        // Normalize idSites to an array of ints
        if (!is_array($idSites)) {
            $idSites = array_filter(array_map('trim', explode(',', (string)$idSites)));
        }
        $idSites = array_map('intval', array_values($idSites));

        if (empty($idSites)) {
            return;
        }

        // Find which sites the user does NOT already have access to (net-new grants)
        $existingRows    = Db::fetchAll(
            "SELECT idsite FROM " . Common::prefixTable('access') . " WHERE login = ?",
            [$userLogin]
        );
        $existingSiteIds = array_map('intval', array_column($existingRows, 'idsite'));
        $newSites        = array_diff($idSites, $existingSiteIds);
        $newSiteCount    = count($newSites);

        if ($newSiteCount === 0) {
            return; // No new sites being granted
        }

        $currentCount = count($existingSiteIds);

        // Resolve the effective limit for this user
        $model    = new Model();
        $settings = new SystemSettings();

        $defaultLimit    = (int)$settings->defaultSiteLimit->getValue();
        $configuredLimit = $model->getUserSiteLimit($userLogin);

        // -1 means "use global default"
        $effectiveLimit = ($configuredLimit === -1) ? $defaultLimit : $configuredLimit;

        // 0 means unlimited
        if ($effectiveLimit === 0) {
            return;
        }

        if (($currentCount + $newSiteCount) > $effectiveLimit) {
            throw new \Exception(Piwik::translate(
                'UserSiteLimit_LimitExceeded',
                [$userLogin, $effectiveLimit, $currentCount]
            ));
        }
    }
}
