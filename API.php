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
use Piwik\Log;
use Piwik\Piwik;
use Piwik\Plugins\UsersManager\API as UsersManagerAPI;

class API extends \Piwik\Plugin\API
{
    /**
     * Get the configured site limit for a specific user.
     * Returns -1 if using global default, 0 if explicitly unlimited.
     */
    public function getUserSiteLimit(string $userLogin): int
    {
        Piwik::checkUserHasSuperUserAccess();
        $model = new Model();
        return $model->getUserSiteLimit($userLogin);
    }

    /**
     * Set the site limit for a specific user.
     * Use -1 to revert to global default, 0 for unlimited, or a positive integer.
     */
    public function setUserSiteLimit(string $userLogin, int $limit): void
    {
        Piwik::checkUserHasSuperUserAccess();

        if ($limit < -1) {
            throw new \InvalidArgumentException(Piwik::translate('UserSiteLimit_InvalidLimit'));
        }

        // Validate the user actually exists to prevent phantom entries
        $user = UsersManagerAPI::getInstance()->getUser($userLogin);
        if (empty($user)) {
            throw new \InvalidArgumentException(Piwik::translate('UsersManager_ExceptionUserDoesNotExist', [$userLogin]));
        }

        $model = new Model();
        $model->setUserSiteLimit($userLogin, $limit);
    }

    /**
     * Get all non-superadmin users with their current site counts and configured limits.
     */
    public function getAllUsersWithLimits(): array
    {
        Piwik::checkUserHasSuperUserAccess();

        $settings     = new SystemSettings();
        $defaultLimit = (int)$settings->defaultSiteLimit->getValue();

        $allUsers   = UsersManagerAPI::getInstance()->getUsers();
        $superUsers = UsersManagerAPI::getInstance()->getUsersHavingSuperUserAccess();
        $superLogins = array_column($superUsers, 'login');

        $model          = new Model();
        $configuredLimits = $model->getAllUserLimits();

        $result = [];
        foreach ($allUsers as $user) {
            $login = $user['login'];

            if (in_array($login, $superLogins, true)) {
                continue;
            }

            $currentCount = (int)Db::fetchOne(
                "SELECT COUNT(*) FROM " . Common::prefixTable('access') . " WHERE login = ?",
                [$login]
            );

            $configuredLimit = $configuredLimits[$login] ?? -1;

            $result[] = [
                'login'            => $login,
                'email'            => $user['email'] ?? '',
                'current_count'    => $currentCount,
                'configured_limit' => $configuredLimit,
                'effective_limit'  => $configuredLimit === -1 ? $defaultLimit : $configuredLimit,
                'default_limit'    => $defaultLimit,
            ];
        }

        return $result;
    }
}
