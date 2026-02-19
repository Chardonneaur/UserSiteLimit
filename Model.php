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

class Model
{
    private string $table;

    public function __construct()
    {
        $this->table = Common::prefixTable('user_site_limit');
    }

    /**
     * Get the per-user site limit. Returns -1 if not set (use global default).
     */
    public function getUserSiteLimit(string $userLogin): int
    {
        $result = Db::fetchOne(
            "SELECT site_limit FROM `{$this->table}` WHERE user_login = ?",
            [$userLogin]
        );
        return $result !== false ? (int)$result : -1;
    }

    /**
     * Set the per-user site limit. Use -1 to revert to global default, 0 for unlimited.
     */
    public function setUserSiteLimit(string $userLogin, int $limit): void
    {
        Db::query(
            "INSERT INTO `{$this->table}` (user_login, site_limit) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE site_limit = VALUES(site_limit)",
            [$userLogin, $limit]
        );
    }

    /**
     * Get all rows from the user_site_limit table (user_login => site_limit).
     */
    public function getAllUserLimits(): array
    {
        $rows = Db::fetchAll("SELECT user_login, site_limit FROM `{$this->table}`");
        $result = [];
        foreach ($rows as $row) {
            $result[$row['user_login']] = (int)$row['site_limit'];
        }
        return $result;
    }
}
