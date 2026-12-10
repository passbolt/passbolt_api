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

use Cake\Core\Configure;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Passbolt\AccountSettings\Model\Entity\AccountSetting;
use Passbolt\PasskeyResourceTypes\PasskeyResourceTypesPlugin;

class PasskeyVerificationSettingsPostService
{
    use LocatorAwareTrait;

    public const USER_VERIFICATION_POLICY_CONFIG_KEY = 'passbolt.plugins.passkeyResourceTypes.userVerificationPolicy';
    public const USER_VERIFICATION_POLICY_STRICT = 'strict';
    public const USER_VERIFICATION_POLICY_USER_CHOICE = 'user_choice';
    public const USER_VERIFICATION_POLICIES = [
        self::USER_VERIFICATION_POLICY_STRICT,
        self::USER_VERIFICATION_POLICY_USER_CHOICE,
    ];

    /**
     * Save the user's passkey verification preference.
     *
     * @param string $userId user id
     * @param mixed $value preference to save
     * @return \Passbolt\AccountSettings\Model\Entity\AccountSetting
     * @throws \Cake\Http\Exception\ForbiddenException if the organization policy does not let users choose
     * @throws \Cake\Http\Exception\BadRequestException if the preference is not valid
     */
    public function save(string $userId, mixed $value): AccountSetting
    {
        $policy = Configure::read(self::USER_VERIFICATION_POLICY_CONFIG_KEY);
        if ($policy !== self::USER_VERIFICATION_POLICY_USER_CHOICE) {
            throw new ForbiddenException(
                __('The organization policy does not let users choose the passkey verification.'),
            );
        }
        if (!in_array($value, PasskeyResourceTypesPlugin::PASSKEY_VERIFICATION_PREFERENCES, true)) {
            throw new BadRequestException(__(
                'The passkey verification should be one of the following: {0}.',
                implode(', ', PasskeyResourceTypesPlugin::PASSKEY_VERIFICATION_PREFERENCES),
            ));
        }

        /** @var \Passbolt\AccountSettings\Model\Table\AccountSettingsTable $accountSettingsTable */
        $accountSettingsTable = $this->fetchTable('Passbolt/AccountSettings.AccountSettings');

        return $accountSettingsTable->createOrUpdateSetting(
            $userId,
            PasskeyResourceTypesPlugin::PASSKEY_VERIFICATION_PROPERTY,
            $value,
        );
    }
}
