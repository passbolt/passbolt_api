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
 * @since         3.6.0
 */
namespace Passbolt\AccountRecovery\Test\TestCase\Controller\Setup;

use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\AuthenticationToken;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\Model\EmailQueueTrait;
use App\Test\Lib\Utility\Gpg\GpgAdaSetupTrait;
use App\Utility\UuidFactory;
use Passbolt\AccountRecovery\Model\Entity\AccountRecoveryPrivateKeyPassword;
use Passbolt\AccountRecovery\Model\Entity\AccountRecoveryUserSetting;
use Passbolt\AccountRecovery\Test\Factory\AccountRecoveryOrganizationPolicyFactory;
use Passbolt\AccountRecovery\Test\Factory\AccountRecoveryOrganizationPublicKeyFactory;
use Passbolt\AccountRecovery\Test\Lib\AccountRecoveryIntegrationTestCase;

class SetupCompleteControllerTest extends AccountRecoveryIntegrationTestCase
{
    use EmailQueueTrait;
    use GpgAdaSetupTrait;

    /**
     * @group Requests
     * @group setup
     * @group setupComplete
     */
    public function testAccountRecoverySetupComplete_Success()
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->inactive()->persist();
        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->userId($user->id)
            ->persist();

        $this->postAccountRecoverySetupComplete($user->id, $token->token);
        $this->assertResponseOk();
    }

    public function testAccountRecoverySetupComplete_Success_AdminEmail_InvitedByAdmin(): void
    {
        /** @var \App\Model\Entity\User $invitingAdmin */
        $invitingAdmin = UserFactory::make()
            ->admin()
            ->with('Profiles', ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
            ->persist();
        /** @var \App\Model\Entity\User $otherAdmin */
        $otherAdmin = UserFactory::make()->admin()->persist();
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->inactive()->persist();
        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->userId($user->id)
            ->data(RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_MANUAL, $invitingAdmin->id))
            ->persist();

        $this->postAccountRecoverySetupComplete($user->id, $token->token);
        $this->assertResponseOk();

        $this->assertEmailInBatchContains(
            'This user was invited by you',
            $invitingAdmin->username,
            template: 'AD/user_setup_complete',
        );
        $this->assertEmailInBatchContains(
            'This user was invited by Ada',
            $otherAdmin->username,
            template: 'AD/user_setup_complete',
        );
    }

    public function testAccountRecoverySetupComplete_Error_InvalidToken()
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->inactive()->persist();

        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $data = [
            'authenticationtoken' => [
                'token' => UuidFactory::uuid(),
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
        ];
        $this->postJson('/setup/complete/' . $user->id . '.json', $data);
        $this->assertError();
    }

    public function testAccountRecoverySetupComplete_Error_InvalidKey()
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->inactive()->persist();
        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->userId($user->id)
            ->persist();

        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'sofia_public.key');
        $data = [
            'authenticationtoken' => [
                'token' => $token->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
        ];
        $this->postJson('/setup/complete/' . $user->id . '.json', $data);
        $this->assertError(400);
    }

    public function testAccountRecoverySetupComplete_Error_InvalidUser()
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->active()->persist();
        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->userId($user->id)
            ->persist();
        /** @var \Passbolt\AccountRecovery\Model\Entity\AccountRecoveryOrganizationPolicy $policy */
        $policy = AccountRecoveryOrganizationPolicyFactory::make()
            ->optin()
            ->with(
                'AccountRecoveryOrganizationPublicKeys',
                AccountRecoveryOrganizationPublicKeyFactory::make()->rsa4096Key(),
            )
            ->persist();

        $orkArmored = $policy->account_recovery_organization_public_key->armored_key;
        $orkFingerprint = $policy->account_recovery_organization_public_key->fingerprint;

        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ada_public.key');
        $data = [
            'authenticationtoken' => [
                'token' => $token->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'account_recovery_user_setting' => [
                'user_id' => $user->id,
                'status' => AccountRecoveryUserSetting::ACCOUNT_RECOVERY_USER_SETTING_APPROVED,
                'account_recovery_private_key' => [
                    'data' => file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'Messages' . DS . 'symetric_secret_password_sig_ada.msg'),
                    'account_recovery_private_key_passwords' => [[
                        'recipient_fingerprint' => $orkFingerprint,
                        'recipient_foreign_model' => AccountRecoveryPrivateKeyPassword::RECIPIENT_FOREIGN_MODEL_ORGANIZATION_KEY,
                        'data' => $this->encrypt($orkFingerprint, $orkArmored),
                    ]],
                ],
            ],
        ];
        $this->postJson('/setup/complete/' . $user->id . '.json', $data);
        $this->assertError(400, 'The user does not exist or is already active.');
    }

    private function postAccountRecoverySetupComplete(string $userId, string $token): void
    {
        /** @var \Passbolt\AccountRecovery\Model\Entity\AccountRecoveryOrganizationPolicy $policy */
        $policy = AccountRecoveryOrganizationPolicyFactory::make()
            ->optin()
            ->with(
                'AccountRecoveryOrganizationPublicKeys',
                AccountRecoveryOrganizationPublicKeyFactory::make()->rsa4096Key(),
            )
            ->persist();

        $orkArmored = $policy->account_recovery_organization_public_key->armored_key;
        $orkFingerprint = $policy->account_recovery_organization_public_key->fingerprint;

        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $data = [
            'authenticationtoken' => [
                'token' => $token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
            'locale' => 'fr_FR',
            'account_recovery_user_setting' => [
                'user_id' => $userId,
                'status' => AccountRecoveryUserSetting::ACCOUNT_RECOVERY_USER_SETTING_APPROVED,
                'account_recovery_private_key' => [
                    'data' => file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'Messages' . DS . 'symetric_secret_password_sig_ada.msg'),
                    'account_recovery_private_key_passwords' => [[
                        'recipient_fingerprint' => $orkFingerprint,
                        'recipient_foreign_model' => AccountRecoveryPrivateKeyPassword::RECIPIENT_FOREIGN_MODEL_ORGANIZATION_KEY,
                        'data' => $this->encrypt($orkFingerprint, $orkArmored),
                    ]],
                ],
            ],
        ];
        $this->postJson('/setup/complete/' . $userId . '.json', $data);
    }
}
