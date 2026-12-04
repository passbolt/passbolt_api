<?php
declare(strict_types=1);

/**
 * Passbolt ~ Open source password manager for teams
 * Copyright (c) Passbolt SA (https://www.passbolt.com)
 *
 * Licensed under GNU Affero General Public License version 3 of the or any later version.
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Passbolt SA (https://www.passbolt.com)
 * @license       https://opensource.org/licenses/AGPL-3.0 AGPL License
 * @link          https://www.passbolt.com Passbolt(tm)
 * @since         5.19.0
 */
namespace Passbolt\PasskeyResourceTypes\Service;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Passbolt\PasskeyResourceTypes\PasskeyResourceTypesPlugin;

class PasskeyVerificationSettingsGetService
{
    use LocatorAwareTrait;

    /**
     * Get the user's passkey verification preference, null while the user has not chosen.
     *
     * @param string $userId user id
     * @return \Cake\Datasource\EntityInterface|null
     */
    public function get(string $userId): ?EntityInterface
    {
        /** @var \Passbolt\AccountSettings\Model\Table\AccountSettingsTable $accountSettingsTable */
        $accountSettingsTable = $this->fetchTable('Passbolt/AccountSettings.AccountSettings');
        /** @var \Cake\Datasource\EntityInterface|null $setting */
        $setting = $accountSettingsTable->getByProperty(
            $userId,
            PasskeyResourceTypesPlugin::PASSKEY_VERIFICATION_PROPERTY,
        );

        return $setting;
    }
}
