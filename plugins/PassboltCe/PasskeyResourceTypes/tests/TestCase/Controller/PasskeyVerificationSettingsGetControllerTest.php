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
use Passbolt\AccountSettings\Test\Factory\AccountSettingFactory;

/**
 * @covers \Passbolt\PasskeyResourceTypes\Controller\PasskeyVerificationSettingsGetController
 */
class PasskeyVerificationSettingsGetControllerTest extends AppIntegrationTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('PasskeyResourceTypes');
    }

    public function testPasskeyVerificationSettingsGetController_Success(): void
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()
            ->user()
            ->with('AccountSettings', AccountSettingFactory::make()->setPropertyValue('passkey_verification', 'non_strict'))
            ->persist();
        UserFactory::make()
            ->user()
            ->with('AccountSettings', AccountSettingFactory::make()->setPropertyValue('passkey_verification', 'strict'))
            ->persist();

        $this->logInAs($user);
        $this->getJson('/account/settings/passkey-verification.json');

        $this->assertSuccess();
        $this->assertSame('non_strict', $this->_responseJsonBody->value);
        $this->assertSame($user->id, $this->_responseJsonBody->user_id);
    }

    public function testPasskeyVerificationSettingsGetController_Success_Not_Chosen(): void
    {
        $this->logInAsUser();
        $this->getJson('/account/settings/passkey-verification.json');

        $this->assertSuccess();
        $this->assertNull($this->_responseJsonBody);
    }

    public function testPasskeyVerificationSettingsGetController_Error_Plugin_Disabled(): void
    {
        $this->disableFeaturePlugin('PasskeyResourceTypes');
        $this->logInAsUser();
        $this->getJson('/account/settings/passkey-verification.json');

        $this->assertResponseCode(404);
    }

    public function testPasskeyVerificationSettingsGetController_Error_Not_Authenticated(): void
    {
        $this->getJson('/account/settings/passkey-verification.json');

        $this->assertAuthenticationError();
    }

    public function testPasskeyVerificationSettingsGetController_Error_Not_Json(): void
    {
        $this->logInAsUser();
        $this->get('/account/settings/passkey-verification');

        $this->assertNotJsonError();
    }
}
