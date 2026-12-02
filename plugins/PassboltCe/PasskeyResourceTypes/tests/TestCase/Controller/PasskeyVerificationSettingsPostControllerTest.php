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
namespace Passbolt\PasskeyResourceTypes\Test\TestCase\Controller;

use App\Test\Factory\UserFactory;
use App\Test\Lib\AppIntegrationTestCase;
use App\Utility\UuidFactory;
use Cake\Core\Configure;
use Passbolt\AccountSettings\Test\Factory\AccountSettingFactory;
use Passbolt\PasskeyResourceTypes\Service\PasskeyVerificationSettingsPostService;

/**
 * @covers \Passbolt\PasskeyResourceTypes\Controller\PasskeyVerificationSettingsPostController
 */
class PasskeyVerificationSettingsPostControllerTest extends AppIntegrationTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('PasskeyResourceTypes');
        Configure::write(PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICY_CONFIG_KEY, 'user_choice');
    }

    public function testPasskeyVerificationSettingsPostController_Success_Create_And_Update(): void
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->persist();
        $conditions = [
            'user_id' => $user->id,
            'property_id' => UuidFactory::uuid('account.settings.property.id.passkey_verification'),
        ];
        $this->logInAs($user);

        $this->postJson('/account/settings/passkey-verification.json', ['value' => 'non_strict']);
        $this->assertSuccess();
        $this->assertSame('non_strict', $this->_responseJsonBody->value);

        $this->postJson('/account/settings/passkey-verification.json', ['value' => 'strict']);
        $this->assertSuccess();
        $this->assertSame(1, AccountSettingFactory::find()->where($conditions)->count());
        $this->assertSame('strict', AccountSettingFactory::find()->where($conditions)->firstOrFail()->get('value'));
    }

    public static function invalidValues(): array
    {
        return [
            ['sometimes'],
            [''],
            [null],
            [['strict']],
        ];
    }

    /**
     * @dataProvider invalidValues
     */
    public function testPasskeyVerificationSettingsPostController_Error_Invalid_Value(mixed $value): void
    {
        $this->logInAsUser();
        $this->postJson('/account/settings/passkey-verification.json', ['value' => $value]);

        $this->assertError(400, 'The passkey verification should be one of the following: strict, non_strict.');
    }

    public function testPasskeyVerificationSettingsPostController_Error_Policy_Strict(): void
    {
        Configure::write(PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICY_CONFIG_KEY, 'strict');
        $this->logInAsUser();
        $this->postJson('/account/settings/passkey-verification.json', ['value' => 'non_strict']);

        $this->assertForbiddenError('The organization policy does not let users choose the passkey verification.');
        $this->assertSame(0, AccountSettingFactory::count());
    }

    public function testPasskeyVerificationSettingsPostController_Error_Plugin_Disabled(): void
    {
        $this->disableFeaturePlugin('PasskeyResourceTypes');
        $this->logInAsUser();
        $this->postJson('/account/settings/passkey-verification.json', ['value' => 'strict']);

        $this->assertResponseCode(404);
    }

    public function testPasskeyVerificationSettingsPostController_Error_Not_Authenticated(): void
    {
        $this->postJson('/account/settings/passkey-verification.json', ['value' => 'strict']);

        $this->assertAuthenticationError();
    }
}
