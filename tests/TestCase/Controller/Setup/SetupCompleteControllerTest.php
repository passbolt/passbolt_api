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
 * @since         2.0.0
 */
namespace App\Test\TestCase\Controller\Setup;

use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\AuthenticationToken;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Factory\GpgkeyFactory;
use App\Test\Factory\RoleFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppIntegrationTestCase;
use App\Test\Lib\Model\EmailQueueTrait;
use App\Utility\OpenPGP\OpenPGPBackendFactory;
use App\Utility\UuidFactory;
use Cake\Core\Configure;
use Cake\ORM\TableRegistry;
use Passbolt\Locale\Service\LocaleService;
use Passbolt\Log\LogPlugin;
use Passbolt\SelfRegistration\SelfRegistrationPlugin;
use Passbolt\SelfRegistration\Test\Lib\SelfRegistrationTestTrait;
use PHPUnit\Framework\Attributes\Group;

class SetupCompleteControllerTest extends AppIntegrationTestCase
{
    use EmailQueueTrait;
    use SelfRegistrationTestTrait;

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Success(): void
    {
        $this->enableFeaturePlugin(LogPlugin::class);
        [$admin1, $admin2] = UserFactory::make(2)->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->admin()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
        ];
        $this->postJson($url, $data);
        $this->assertSuccess();

        // Check key is saved
        $key = TableRegistry::getTableLocator()->get('Gpgkeys')
            ->find()->select()->where(['user_id' => $user->id])->first();
        $this->assertEquals($armoredKey, $key->armored_key);
        $this->assertEquals('7A795A51A4ABEC4A79AA64BBD5A3CA6EFA858DEE', $key->fingerprint);

        // Check auth token is disabled
        $token = TableRegistry::getTableLocator()->get('AuthenticationTokens')
            ->find()->select()->where(['token' => $t->token])->first();
        $this->assertEquals(false, $token->active);

        // Check that the locale in the payload was stored in the user's settings.
        $userLocale = TableRegistry::getTableLocator()->get('Passbolt/AccountSettings.AccountSettings')
            ->getFirstPropertyOrFail($user->id, LocaleService::SETTING_PROPERTY)
            ->value;
        $this->assertSame('fr-FR', $userLocale);
        $this->assertEmailIsInQueue([
            'email' => $admin1->username,
            'template' => 'AD/user_setup_complete',
            'subject' => $user->profile->first_name . ' just activated their account on passbolt',
        ]);
        $this->assertEmailIsInQueue([
            'email' => $admin2->username,
            'template' => 'AD/user_setup_complete',
            'subject' => $user->profile->first_name . ' just activated their account on passbolt',
        ]);
        $this->assertEmailQueueCount(2);
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Success_BackwardCompat(): void
    {
        $logEnabled = Configure::read('passbolt.plugins.log.enabled');
        Configure::write('passbolt.plugins.log.enabled', true);
        [$admin1, $admin2] = UserFactory::make(2)->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->user()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $data = [
            'authenticationtoken' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
        ];
        $this->postJson($url, $data);
        $this->assertSuccess();

        // Check key is saved
        $key = TableRegistry::getTableLocator()->get('Gpgkeys')
            ->find()->select()->where(['user_id' => $user->id])->first();
        $this->assertEquals($armoredKey, $key->armored_key);
        $this->assertEquals('7A795A51A4ABEC4A79AA64BBD5A3CA6EFA858DEE', $key->fingerprint);

        // Check auth token is disabled
        $token = TableRegistry::getTableLocator()->get('AuthenticationTokens')
            ->find()->select()->where(['token' => $t->token])->first();
        $this->assertEquals(false, $token->active);

        // Check that the locale in the payload was stored in the user's settings.
        $userLocale = TableRegistry::getTableLocator()->get('Passbolt/AccountSettings.AccountSettings')
            ->getFirstPropertyOrFail($user->id, LocaleService::SETTING_PROPERTY)
            ->value;
        $this->assertSame('fr-FR', $userLocale);
        $this->assertEmailIsInQueue([
            'email' => $admin1->username,
            'template' => 'AD/user_setup_complete',
            'subject' => $user->profile->first_name . ' just activated their account on passbolt',
        ]);
        $this->assertEmailIsInQueue([
            'email' => $admin2->username,
            'template' => 'AD/user_setup_complete',
            'subject' => $user->profile->first_name . ' just activated their account on passbolt',
        ]);
        $this->assertEmailQueueCount(2);
        Configure::write('passbolt.plugins.log.enabled', $logEnabled);
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Success_Ecc(): void
    {
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->user()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'ecc_nistp521_public.key');
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
        ];
        $this->postJson($url, $data);
        $this->assertSuccess();

        $userK = TableRegistry::getTableLocator()->get('Gpgkeys')
            ->find()
            ->where(['fingerprint' => 'AEE8E22ACFBF70527C1BD918F571FEB3B15105EE'])
            ->firstOrFail();

        $this->assertEquals('ECDSA', $userK->type);
        $this->assertEquals('521', $userK->bits);
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_ExpiredKey(): void
    {
        // Complete setup with sofia's key (deleted user)
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();

        $url = '/setup/complete/' . $t->user->id . '.json';
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'rsa4096_expired_public.key'),
            ],
        ];
        $this->postJson($url, $data);
        $this->assertError();
        $this->assertNotEmpty($this->_responseJsonBody);
        $this->assertStringContainsString('expired', $this->_getBodyAsString());
    }

    #[Group('AN')]
    #[Group('setup')]
    #[Group('setupComplete')]
    public function testSetupCompleteController_Error_SecretKeyMaterial(): void
    {
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();
        $userId = $t->user->id;

        $url = '/setup/complete/' . $userId . '.json';
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => self::getPrivateKeyModifiedAsPublicKey(),
            ],
        ];
        $this->postJson($url, $data);

        $this->assertError(400, 'A valid OpenPGP key must be provided.');
        $this->assertFalse(UserFactory::get($userId)->active);
        $this->assertSame(0, GpgkeyFactory::count());
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_WeakKey(): void
    {
        // Complete setup with sofia's key (deleted user)
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();

        $url = '/setup/complete/' . $t->user->id . '.json';
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'elgamal_public.key'),
            ],
        ];
        $this->postJson($url, $data);
        $this->assertError();
        $this->assertNotEmpty($this->_responseJsonBody);
        $this->assertStringContainsString('isValidAlgorithmStrictRule', $this->_getBodyAsString());
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_KeyBelongingToDeletedUser(): void
    {
        // Complete setup with sofia's key (deleted user)
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();

        $user = $t->user;
        $deletedUser = UserFactory::make()
            ->deleted()
            ->with('Gpgkeys', GpgkeyFactory::make()->withValidOpenPGPKey())
            ->persist();

        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = $deletedUser->gpgkey->armored_key;
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
        ];
        $this->postJson($url, $data);
        $this->assertError();
        $this->assertNotEmpty($this->_responseJsonBody);
        $this->assertStringContainsString('_isUnique', $this->_getBodyAsString());
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_InvalidUserId(): void
    {
        $url = '/setup/complete/nope.json';
        $data = [];
        $this->postJson($url, $data);
        $this->assertError(400, 'The user identifier should be a valid UUID.');
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_InvalidUserToken(): void
    {
        $url = '/setup/complete/' . UuidFactory::uuid('user.id.nope') . '.json';
        $data = [];
        $this->postJson($url, $data);
        $this->assertError(400, 'The user does not exist');
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_InvalidAuthenticationToken(): void
    {
        $user = UserFactory::make()->inactive()->persist();
        $url = '/setup/complete/' . $user->id . '.json';
        $tokenInactive = AuthenticationTokenFactory::make()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->inactive()
            ->userId($user->id)
            ->persist()->token;

        $tokenExpired = AuthenticationTokenFactory::make()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->active()
            ->expired()
            ->userId($user->id)
            ->persist()->token;

        $fails = [
            'empty array' => [
                'data' => [],
                'message' => 'An authentication token should be provided.',
            ],
            'null' => [
                'data' => null,
                'message' => 'An authentication token should be provided.',
            ],
            'array with null' => [
                'data' => ['token' => null],
                'message' => 'An authentication token should be provided.',
            ],
            'int' => [
                'data' => ['token' => 100],
                'message' => 'The authentication token should be a valid UUID.',
            ],
            'string' => [
                'data' => ['token' => 'nope'],
                'message' => 'The authentication token should be a valid UUID.',
            ],
            'expired token' => [
                'data' => ['token' => $tokenExpired],
                'message' => 'The authentication token is not valid.',
            ],
            'inactive token' => [
                'data' => ['token' => $tokenInactive],
                'message' => 'The authentication token is not valid.',
            ],
        ];
        foreach ($fails as $caseName => $case) {
            $data = [
                'authentication_token' => $case['data'],
            ];
            $this->postJson($url, $data);
            $this->assertError(400, $case['message'], 'Issue with test case: ' . $caseName);
        }
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_InvalidGpgkey(): void
    {
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/users/validateAccount/' . $user->id . '.json';

        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $cutKey = substr($armoredKey, 0, strlen($armoredKey) / 2);
        $fails = [
            'empty array' => [
                'data' => [],
                'message' => 'An OpenPGP key must be provided.',
            ],
            'null' => [
                'data' => null,
                'message' => 'An OpenPGP key must be provided.',
            ],
            'array with null' => [
                'data' => ['armored_key' => null],
                'message' => 'An OpenPGP key must be provided.',
            ],
            'int' => [
                'data' => ['armored_key' => 100],
                'message' => 'A valid OpenPGP key must be provided.',
            ],
            'string' => [
                'data' => ['armored_key' => 'nope'],
                'message' => 'A valid OpenPGP key must be provided.',
            ],
            'partial key' => [
                'data' => ['armored_key' => $cutKey],
                'message' => 'A valid OpenPGP key must be provided.',
            ],
        ];
        foreach ($fails as $caseName => $case) {
            $data = [
                'authentication_token' => [
                    'token' => $t->token,
                ],
                'gpgkey' => $case['data'],
            ];
            $this->postJson($url, $data);
            $this->assertError(400, $case['message'], 'Issue with case: ' . $caseName);
        }
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_DeletedUser(): void
    {
        $user = UserFactory::make()->active()->deleted()->persist();
        $url = '/setup/complete/' . $user->id . '.json';
        $this->postJson($url, []);
        $this->assertError(400, 'The user does not exist or is already active or is disabled.');
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_AlreadyActiveUser(): void
    {
        $user = UserFactory::make()->active()->persist();
        $url = '/setup/complete/' . $user->id . '.json';
        $this->postJson($url, []);
        $this->assertError(400, 'The user does not exist or is already active or is disabled.');
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_DisabledUser(): void
    {
        $user = UserFactory::make()->active()->disabled()->persist();
        $url = '/setup/complete/' . $user->id . '.json';
        $this->postJson($url, []);
        $this->assertError(400, 'The user does not exist or is already active or is disabled.');
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_FuturamaKey(): void
    {
        UserFactory::make(2)->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'fry_public.key');
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
        ];
        $this->postJson($url, $data);
        $this->assertError(400, 'The OpenPGP armored key could not be validated.');
        $this->assertNotEmpty($this->_responseJsonBody->gpgkey->key_created->custom);
        $this->assertFalse(OpenPGPBackendFactory::get()->isKeyInKeyring('8F83E4120302FFAE8884D6E5BD2BC91258CA79B3'));
    }

    /**
     * @group AN
     * @group setup
     * @group setupComplete
     */
    public function testSetupCompleteController_Error_BrokenKey(): void
    {
        OpenPGPBackendFactory::get()->deleteKey('26FD986838F4F9AB318FF56AE5DFCEE142949B78');
        $armoredKeyOk = file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'rsa2048_public.key');
        OpenPGPBackendFactory::get()->importKeyIntoKeyring($armoredKeyOk);
        $this->assertTrue(OpenPGPBackendFactory::get()->isKeyInKeyring('26FD986838F4F9AB318FF56AE5DFCEE142949B78'));

        UserFactory::make(2)->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id . '.json';
        $armoredKey = file_get_contents(FIXTURES . DS . 'OpenPGP' . DS . 'PublicKeys' . DS . 'rsa3072_public_broken.key');
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr_FR', // Putting on purpose an underscore, though convention is dashed.
            ],
        ];
        $this->postJson($url, $data);
        $this->assertError(400, 'The OpenPGP key can not be used to encrypt.');
        $this->assertFalse(OpenPGPBackendFactory::get()->isKeyInKeyring('AE77104424962CDF8C2BB6A53C557610555EC24C'));
    }

    /**
     * Check that calling url without JSON extension throws a 404
     */
    public function testSetupCompleteController_Error_NotJson(): void
    {
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->inactive())
            ->persist();
        $user = $t->user;
        $url = '/setup/complete/' . $user->id;
        $armoredKey = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $data = [
            'authentication_token' => [
                'token' => $t->token,
            ],
            'gpgkey' => [
                'armored_key' => $armoredKey,
            ],
            'user' => [
                'locale' => 'fr-FR',
            ],
        ];
        $this->post($url, $data);
        $this->assertResponseCode(404);
    }

    public function testSetupCompleteController_Success_AdminEmail_RegistrationSourceCli(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->data([RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_CLI])
            ->with('Users', UserFactory::make()->user()->inactive())
            ->persist();

        $this->postSetupComplete($t->user_id, $t->token);
        $this->assertSuccess();

        $this->assertEmailInBatchContains(
            'This user was invited from the command line.',
            $admin->username,
            template: 'AD/user_setup_complete',
        );
        $this->assertEmailInBatchNotContains('This user signed up themselves', $admin->username);
    }

    public function testSetupCompleteController_Success_AdminEmail_InvitedByAdmin(): void
    {
        $invitingAdmin = UserFactory::make()
            ->admin()
            ->with('Profiles', ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
            ->persist();
        $otherAdmin = UserFactory::make()->admin()->persist();
        RoleFactory::make()->guest()->persist();
        RoleFactory::make()->user()->persist();

        $this->logInAs($invitingAdmin);
        $this->postJson('/users.json', [
            'username' => 'borka@passbolt.com',
            'profile' => ['first_name' => 'Borka', 'last_name' => 'Jerman Blažič'],
        ]);
        $this->assertSuccess();
        $this->_session = [];

        $userId = $this->_responseJsonBody->id;
        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::find()
            ->where(['user_id' => $userId, 'type' => AuthenticationToken::TYPE_REGISTER])
            ->firstOrFail();
        $this->assertSame(RegistrationOriginDto::SOURCE_MANUAL, $token->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY));
        $this->assertSame($invitingAdmin->id, $token->getDataValue(RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY));

        $this->postSetupComplete($userId, $token->token);
        $this->assertSuccess();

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
        foreach ([$invitingAdmin, $otherAdmin] as $admin) {
            $this->assertStringNotContainsString(
                'This user signed up themselves',
                $this->renderEmail($admin->username, 'AD/user_setup_complete'),
            );
        }
    }

    public function testSetupCompleteController_Success_AdminEmail_InviteResentByAdmin_InvitedByAdmin(): void
    {
        $resendingAdmin = UserFactory::make()
            ->admin()
            ->with('Profiles', ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
            ->persist();
        $otherAdmin = UserFactory::make()->admin()->persist();
        $originalToken = $this->persistDirectorySyncRegisterToken();

        $this->logInAs($resendingAdmin);
        $resentToken = $this->resendInvite($originalToken);
        $this->assertSame(RegistrationOriginDto::SOURCE_MANUAL, $resentToken->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY));
        $this->assertSame($resendingAdmin->id, $resentToken->getDataValue(RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY));

        $this->postSetupComplete($resentToken->user_id, $resentToken->token);
        $this->assertSuccess();

        $this->assertEmailInBatchContains(
            'This user was invited by you',
            $resendingAdmin->username,
            template: 'AD/user_setup_complete',
        );
        $this->assertEmailInBatchContains(
            'This user was invited by Ada',
            $otherAdmin->username,
            template: 'AD/user_setup_complete',
        );
        foreach ([$resendingAdmin, $otherAdmin] as $admin) {
            $renderedEmail = $this->renderEmail($admin->username, 'AD/user_setup_complete');
            $this->assertStringNotContainsString('This user was invited by the users directory', $renderedEmail);
            $this->assertStringNotContainsString('This user signed up themselves', $renderedEmail);
        }
    }

    public function testSetupCompleteController_Success_AdminEmail_InvitedByAdmin_InviteResentByOtherAdmin(): void
    {
        $invitingAdmin = UserFactory::make()
            ->admin()
            ->with('Profiles', ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
            ->persist();
        $resendingAdmin = UserFactory::make()
            ->admin()
            ->with('Profiles', ['first_name' => 'Bob', 'last_name' => 'Kahn'])
            ->persist();
        RoleFactory::make()->guest()->persist();
        RoleFactory::make()->user()->persist();

        $this->logInAs($invitingAdmin);
        $this->postJson('/users.json', [
            'username' => 'borka@passbolt.com',
            'profile' => ['first_name' => 'Borka', 'last_name' => 'Jerman Blažič'],
        ]);
        $this->assertSuccess();
        $this->_session = [];
        /** @var \App\Model\Entity\AuthenticationToken $originalToken */
        $originalToken = AuthenticationTokenFactory::find()
            ->where(['user_id' => $this->_responseJsonBody->id, 'type' => AuthenticationToken::TYPE_REGISTER])
            ->firstOrFail();

        $this->logInAs($resendingAdmin);
        $resentToken = $this->resendInvite($originalToken);
        $this->assertSame(RegistrationOriginDto::SOURCE_MANUAL, $resentToken->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY));
        $this->assertSame($resendingAdmin->id, $resentToken->getDataValue(RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY));

        $this->postSetupComplete($resentToken->user_id, $resentToken->token);
        $this->assertSuccess();

        $this->assertEmailInBatchContains(
            'This user was invited by you',
            $resendingAdmin->username,
            template: 'AD/user_setup_complete',
        );
        $this->assertEmailInBatchContains(
            'This user was invited by Bob',
            $invitingAdmin->username,
            template: 'AD/user_setup_complete',
        );
    }

    public function testSetupCompleteController_Success_AdminEmail_InviteResentByAdmin_AdminDeleted(): void
    {
        $resendingAdmin = UserFactory::make()->admin()->persist();
        $otherAdmin = UserFactory::make()->admin()->persist();
        $originalToken = $this->persistDirectorySyncRegisterToken();

        $this->logInAs($resendingAdmin);
        $resentToken = $this->resendInvite($originalToken);
        TableRegistry::getTableLocator()->get('Users')->updateAll(['deleted' => true], ['id' => $resendingAdmin->id]);

        $this->postSetupComplete($resentToken->user_id, $resentToken->token);
        $this->assertSuccess();

        $this->assertAdminEmailHasNoRegistrationOrigin($otherAdmin->username);
    }

    public function testSetupCompleteController_Success_AdminEmail_InviteResentByUser_KeepsRegistrationSource(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $originalToken = $this->persistDirectorySyncRegisterToken();

        $resentToken = $this->resendInvite($originalToken);
        $this->assertSame(
            RegistrationOriginDto::SOURCE_DIRECTORY_SYNC,
            $resentToken->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY),
        );

        $this->postSetupComplete($resentToken->user_id, $resentToken->token);
        $this->assertSuccess();

        $this->assertEmailInBatchContains(
            'This user was invited by the users directory synchronization (LDAP).',
            $admin->username,
            template: 'AD/user_setup_complete',
        );
    }

    public function testSetupCompleteController_Success_AdminEmail_NoRegistrationSource(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $t = AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->with('Users', UserFactory::make()->user()->inactive())
            ->persist();
        $this->assertNull($t->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY));

        $this->postSetupComplete($t->user_id, $t->token);
        $this->assertSuccess();

        $this->assertAdminEmailHasNoRegistrationOrigin($admin->username);
    }

    public function testSetupCompleteController_Success_AdminEmail_SelfRegistration(): void
    {
        $this->enableFeaturePlugin(SelfRegistrationPlugin::class);
        $this->setSelfRegistrationSettingsData();
        $admin = UserFactory::make()->admin()->persist();
        RoleFactory::make()->user()->persist();

        $this->postJson('/users/register.json', [
            'username' => 'borka@passbolt.com',
            'profile' => ['first_name' => 'Borka', 'last_name' => 'Jerman Blažič'],
        ]);
        $this->assertSuccess();
        $userId = $this->_responseJsonBody->id;

        /** @var \App\Model\Entity\AuthenticationToken $token */
        $token = AuthenticationTokenFactory::find()
            ->where(['user_id' => $userId, 'type' => AuthenticationToken::TYPE_REGISTER])
            ->firstOrFail();
        $this->assertSame(
            RegistrationOriginDto::SOURCE_SELF_REGISTRATION,
            $token->getDataValue(RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY),
        );

        $this->postSetupComplete($userId, $token->token);
        $this->assertSuccess();

        $this->assertEmailInBatchContains(
            'This user signed up themselves, since the public registration is enabled.',
            $admin->username,
            template: 'AD/user_setup_complete',
        );
    }

    private function assertAdminEmailHasNoRegistrationOrigin(string $adminUsername): void
    {
        $renderedEmail = $this->renderEmail($adminUsername, 'AD/user_setup_complete');
        $this->assertStringContainsString('The user is now active on passbolt', $renderedEmail);
        $this->assertStringNotContainsString('This user signed up themselves', $renderedEmail);
        $this->assertStringNotContainsString('This user was invited by', $renderedEmail);
        $this->assertStringNotContainsString('This user was invited from', $renderedEmail);
    }

    private function persistDirectorySyncRegisterToken(): AuthenticationToken
    {
        return AuthenticationTokenFactory::make()
            ->active()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->data([
                RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_DIRECTORY_SYNC,
            ])
            ->with('Users', UserFactory::make()->user()->inactive())
            ->persist();
    }

    /**
     * Re-send the invite as the user logged in the session, or as a guest, then log out.
     */
    private function resendInvite(AuthenticationToken $originalToken): AuthenticationToken
    {
        $user = UserFactory::get($originalToken->user_id);
        $this->postJson('/users/recover.json', ['username' => $user->username]);
        $this->assertSuccess();
        $this->_session = [];

        /** @var \App\Model\Entity\AuthenticationToken $resentToken */
        $resentToken = AuthenticationTokenFactory::find()
            ->where([
                'user_id' => $user->id,
                'type' => AuthenticationToken::TYPE_REGISTER,
                'token !=' => $originalToken->token,
            ])
            ->firstOrFail();

        return $resentToken;
    }

    private function postSetupComplete(string $userId, string $token): void
    {
        $this->postJson('/setup/complete/' . $userId . '.json', [
            'authentication_token' => ['token' => $token],
            'gpgkey' => ['armored_key' => file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key')],
        ]);
    }
}
