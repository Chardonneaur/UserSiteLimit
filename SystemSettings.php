<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UserSiteLimit;

use Piwik\Piwik;
use Piwik\Settings\FieldConfig;
use Piwik\Settings\Setting;

class SystemSettings extends \Piwik\Settings\Plugin\SystemSettings
{
    public Setting $defaultSiteLimit;

    protected function init(): void
    {
        $this->defaultSiteLimit = $this->makeSetting(
            'defaultSiteLimit',
            0,
            FieldConfig::TYPE_INT,
            function (FieldConfig $field) {
                $field->title       = Piwik::translate('UserSiteLimit_DefaultSiteLimit');
                $field->description = Piwik::translate('UserSiteLimit_DefaultSiteLimitDescription');
                $field->uiControl   = FieldConfig::UI_CONTROL_TEXT;
                $field->validate    = function ($value) {
                    if (!is_numeric($value) || (int)$value < 0) {
                        throw new \Exception(Piwik::translate('UserSiteLimit_InvalidDefaultLimit'));
                    }
                };
            }
        );
    }
}
