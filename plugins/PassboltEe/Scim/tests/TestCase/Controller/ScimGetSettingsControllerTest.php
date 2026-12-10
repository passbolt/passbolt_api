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
 * @since         5.5.0
 */

namespace Passbolt\Scim\Test\TestCase\Controller;

use App\Service\OpenPGP\OpenPGPCommonServerOperationsTrait;
use App\Test\Factory\UserFactory;
use App\Utility\OpenPGP\OpenPGPBackendFactory;
use Cake\Core\Configure;
use Passbolt\Scim\Middleware\ScimSettingsSecurityMiddleware;
use Passbolt\Scim\ScimPlugin;
use Passbolt\Scim\Test\Factory\ScimSettingFactory;
use Passbolt\Scim\Test\Utility\ScimSettingsIntegrationTestCase;
use stdClass;
use Throwable;

/**
 * @covers \Passbolt\Scim\Controller\ScimGetSettingsController
 */
class ScimGetSettingsControllerTest extends ScimSettingsIntegrationTestCase
{
    use OpenPGPCommonServerOperationsTrait;

    /**
     * Test getSettings method: plugin disabled
     *
     * @return void
     */
    public function testScimGetSettingsController_Error_PluginDisabled(): void
    {
        $this->disableFeaturePlugin(ScimPlugin::class);

        try {
            $this->getJson('/scim/settings.json');
        } catch (Throwable $t) {
        }

        $this->assertResponseCode(404);
    }

    public function testScimGetSettingsController_Endpoint_Disabled(): void
    {
        Configure::write(ScimSettingsSecurityMiddleware::PASSBOLT_SECURITY_SCIM_SETTINGS_ENDPOINTS_DISABLED, true);
        $this->getJson('/scim/settings.json');
        $this->assertResponseCode(403);
        $this->assertResponseContains('SCIM settings endpoints are disabled.');
    }

    /**
     * Test getSettings method: guest forbidden
     *
     * @return void
     */
    public function testScimGetSettingsController_Error_GuestForbidden(): void
    {
        $this->logInAsUser();

        $this->getJson('/scim/settings.json');

        $this->assertResponseCode(403);
    }

    /**
     * Test getSettings method: unauthenticated
     *
     * @return void
     */
    public function testScimGetSettingsController_Error_Unauthenticated(): void
    {
        $this->getJson('/scim/settings.json');

        $this->assertResponseCode(401);
    }

    /**
     * Test getSettings method: not a json request
     *
     * @return void
     */
    public function testScimGetSettingsController_Error_NotJson(): void
    {
        $this->logInAsAdmin();
        $this->get('/scim/settings');
        $this->assertResponseCode(404);
    }

    /**
     * Test getSettings method: success
     *
     * @return void
     */
    public function testScimGetSettingsController_Success(): void
    {
        /** @var \Passbolt\Scim\Model\Entity\ScimSetting $setting */
        $setting = ScimSettingFactory::make()->default()->persist();
        $this->logInAsAdmin();

        $this->getJson('/scim/settings.json');

        $response = $this->_responseJsonBody;
        $gpg = OpenPGPBackendFactory::get();
        $gpg = $this->setDecryptKeyWithServerKey($gpg);
        $data = json_decode($gpg->decrypt($setting->value), associative: true);
        $this->assertSuccess();
        $this->assertSame($data['setting_id'], $response->setting_id);
        $this->assertSame($data['scim_user_id'], $response->scim_user_id);
        $this->assertEmpty($response->secret_token ?? null);
        $this->assertObjectHasAttribute('id', $response);
        $this->assertSame($data['expired'], $response->expired);
    }

    /**
     * Test getSettings method: success and no settings
     *
     * @return void
     */
    public function testScimGetSettingsController_Success_No_Settings(): void
    {
        $this->logInAsAdmin();

        $this->getJson('/scim/settings.json');
        $this->assertSuccess();
        $this->assertEquals(new stdClass(), $this->_responseJsonBody);
    }

    /**
     * Test getSettings method: success when the SCIM user is deleted,
     * so the administrator can select another user and update the settings
     *
     * @return void
     */
    public function testScimGetSettingsController_Success_DeletedScimUser(): void
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make(['deleted' => true])->admin()->persist();
        /** @var \Passbolt\Scim\Model\Entity\ScimSetting $setting */
        $setting = ScimSettingFactory::make()->default(['scim_user_id' => $user->id])->persist();
        $this->logInAsAdmin();

        $this->getJson('/scim/settings.json');

        $this->assertSuccess();
        $this->assertSame($setting->id, $this->_responseJsonBody->id);
        $this->assertSame($user->id, $this->_responseJsonBody->scim_user_id);
    }
}
