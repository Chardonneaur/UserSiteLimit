<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UserSiteLimit;

use Piwik\Common;
use Piwik\Log;
use Piwik\Nonce;
use Piwik\Piwik;
use Piwik\View;

class Controller extends \Piwik\Plugin\ControllerAdmin
{
    private const NONCE_NAME = 'UserSiteLimit.saveLimit';

    public function index(): string
    {
        Piwik::checkUserHasSuperUserAccess();

        $notification = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Nonce::checkNonce(self::NONCE_NAME, Common::getRequestVar('nonce', '', 'string'));

            $userLogin = Common::getRequestVar('userLogin', '', 'string');
            $limit     = Common::getRequestVar('siteLimit', -1, 'int');

            if ($userLogin !== '') {
                try {
                    API::getInstance()->setUserSiteLimit($userLogin, $limit);
                    $notification = [
                        'type'    => 'success',
                        'message' => Piwik::translate('UserSiteLimit_LimitSaved', [$userLogin]),
                    ];
                } catch (\InvalidArgumentException $e) {
                    // Input validation errors are safe to show verbatim (translated strings)
                    $notification = [
                        'type'    => 'error',
                        'message' => $e->getMessage(),
                    ];
                } catch (\Exception $e) {
                    // Unexpected errors: log internally, show generic message
                    Log::error('UserSiteLimit: unexpected error for user {login}: {msg}', [
                        'login' => $userLogin,
                        'msg'   => $e->getMessage(),
                    ]);
                    $notification = [
                        'type'    => 'error',
                        'message' => Piwik::translate('UserSiteLimit_UnexpectedError'),
                    ];
                }
            }
        }

        $settings     = new SystemSettings();
        $defaultLimit = (int)$settings->defaultSiteLimit->getValue();
        $nonce        = Nonce::getNonce(self::NONCE_NAME);

        $view = new View('@UserSiteLimit/index');
        $this->setBasicVariablesViewAs($view);
        $view->usersWithLimits = API::getInstance()->getAllUsersWithLimits();
        $view->defaultLimit    = $defaultLimit;
        $view->nonce           = $nonce;
        $view->notification    = $notification;

        return $view->render();
    }
}
