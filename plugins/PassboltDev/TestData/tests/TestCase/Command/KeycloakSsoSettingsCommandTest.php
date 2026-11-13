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

namespace Passbolt\TestData\Test\TestCase\Command;

use App\Test\Factory\UserFactory;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use CakephpTestSuiteLight\Fixture\TruncateDirtyTables;
use Passbolt\Edition\Model\Dto\EditionDto;
use Passbolt\Sso\Model\Entity\SsoSetting;
use Passbolt\Sso\Service\SsoSettings\SsoSettingsGetService;
use Passbolt\Sso\Test\Factory\SsoSettingsFactory;
use Passbolt\TestData\Command\KeycloakSsoSettingsCommand;

/**
 * @covers \Passbolt\TestData\Command\KeycloakSsoSettingsCommand
 */
class KeycloakSsoSettingsCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use TruncateDirtyTables;

    public function testKeycloakSsoSettingsCommand_Help(): void
    {
        $this->exec('passbolt keycloak_sso_settings -h');

        $this->assertExitSuccess();
        $this->assertOutputContains('cake passbolt keycloak_sso_settings');
    }

    public function testKeycloakSsoSettingsCommand_Error_CeEdition(): void
    {
        Configure::write('passbolt.edition', EditionDto::EDITION_CE);
        UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitError();
        $this->assertErrorContains('SSO is a PRO feature, the instance runs the CE edition.');
        $this->assertSame(0, SsoSettingsFactory::count());
    }

    public function testKeycloakSsoSettingsCommand_Error_SsoPluginDisabled(): void
    {
        Configure::write('passbolt.plugins.sso.enabled', false);
        UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitError();
        $this->assertErrorContains('The SSO plugin is disabled.');
        $this->assertSame(0, SsoSettingsFactory::count());
    }

    public function testKeycloakSsoSettingsCommand_Error_NoActiveAdmin(): void
    {
        UserFactory::make(['username' => 'admin@passbolt.com'])->user()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitError();
        $this->assertErrorContains('No active admin found with the username admin@passbolt.com');
        $this->assertSame(0, SsoSettingsFactory::count());
    }

    public function testKeycloakSsoSettingsCommand_Success_Create(): void
    {
        /** @var \App\Model\Entity\User $admin */
        $admin = UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitSuccess();
        $this->assertOutputContains('The SSO settings for the local Keycloak');
        $activeSettings = (new SsoSettingsGetService())->getActiveOrFail(true);
        $this->assertSame(SsoSetting::PROVIDER_OAUTH2, $activeSettings->getProvider());
        $this->assertSame($admin->id, $activeSettings->created_by);
        $this->assertSame($admin->id, $activeSettings->modified_by);
        /** @var \Passbolt\Sso\Model\Dto\SsoSettingsOAuth2DataDto $data */
        $data = $activeSettings->getData();
        $this->assertStringStartsWith('https://', $data->url);
        $this->assertStringEndsWith(':8443/realms/passbolt', $data->url);
        $this->assertSame('/.well-known/openid-configuration', $data->openid_configuration_path);
        $this->assertSame('openid email profile', $data->scope);
        $this->assertSame(KeycloakSsoSettingsCommand::KEYCLOAK_CLIENT_ID, $data->client_id);
        $this->assertSame(KeycloakSsoSettingsCommand::KEYCLOAK_CLIENT_SECRET, $data->client_secret);
        $this->assertSame(1, SsoSettingsFactory::count());
    }

    public function testKeycloakSsoSettingsCommand_Success_CustomUsername(): void
    {
        /** @var \App\Model\Entity\User $admin */
        $admin = UserFactory::make()->admin()->active()->persist();

        $this->exec("passbolt keycloak_sso_settings --username {$admin->username}");

        $this->assertExitSuccess();
        $activeSettings = (new SsoSettingsGetService())->getActiveOrFail();
        $this->assertSame($admin->id, $activeSettings->created_by);
    }

    public function testKeycloakSsoSettingsCommand_Success_AlreadyActiveIsKept(): void
    {
        UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();
        $this->exec('passbolt keycloak_sso_settings');
        $firstActiveSettingsId = (new SsoSettingsGetService())->getActiveOrFail()->id;

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitSuccess();
        $this->assertOutputContains('The SSO settings for the local Keycloak are already active.');
        $this->assertSame($firstActiveSettingsId, (new SsoSettingsGetService())->getActiveOrFail()->id);
        $this->assertSame(1, SsoSettingsFactory::count());
    }

    public function testKeycloakSsoSettingsCommand_Success_OtherActiveSettingsAreKeptWithoutForce(): void
    {
        UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();
        /** @var \Passbolt\Sso\Model\Entity\SsoSetting $otherSettings */
        $otherSettings = SsoSettingsFactory::make()->azure()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings');

        $this->assertExitSuccess();
        $this->assertErrorContains('Other SSO settings are active, they were kept. Use --force to replace them.');
        $this->assertSame(1, SsoSettingsFactory::count());
        $this->assertSame($otherSettings->id, SsoSettingsFactory::find()->firstOrFail()->get('id'));
    }

    public function testKeycloakSsoSettingsCommand_Success_OtherActiveSettingsAreReplacedWithForce(): void
    {
        UserFactory::make(['username' => 'admin@passbolt.com'])->admin()->active()->persist();
        /** @var \Passbolt\Sso\Model\Entity\SsoSetting $otherSettings */
        $otherSettings = SsoSettingsFactory::make()->azure()->active()->persist();

        $this->exec('passbolt keycloak_sso_settings --force');

        $this->assertExitSuccess();
        $activeSettings = (new SsoSettingsGetService())->getActiveOrFail();
        $this->assertSame(SsoSetting::PROVIDER_OAUTH2, $activeSettings->getProvider());
        $this->assertNotSame($otherSettings->id, $activeSettings->id);
        $this->assertSame(1, SsoSettingsFactory::count());
    }
}
