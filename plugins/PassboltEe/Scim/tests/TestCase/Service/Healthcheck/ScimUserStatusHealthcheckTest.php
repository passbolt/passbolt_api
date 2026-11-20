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
namespace Passbolt\Scim\Test\TestCase\Service\Healthcheck;

use App\Service\Healthcheck\HealthcheckServiceCollector;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use App\Utility\UuidFactory;
use Passbolt\Ee\Service\Healthcheck\EeHealthcheckServiceCollector;
use Passbolt\Scim\Service\Healthcheck\ScimUserStatusHealthcheck;
use Passbolt\Scim\Test\Factory\ScimSettingFactory;

/**
 * @covers \Passbolt\Scim\Service\Healthcheck\ScimUserStatusHealthcheck
 */
class ScimUserStatusHealthcheckTest extends AppTestCase
{
    public function testScimUserStatusHealthcheck_Skipped_NoSettings(): void
    {
        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertTrue($result->isSkipped());
    }

    public function testScimUserStatusHealthcheck_Skipped_SettingsCannotBeDecrypted(): void
    {
        ScimSettingFactory::make(['value' => 'not-an-encrypted-message'])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertTrue($result->isSkipped());
    }

    public function testScimUserStatusHealthcheck_Pass_ActiveAdmin(): void
    {
        ScimSettingFactory::make()->default()->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isSkipped());
        $this->assertTrue($result->isPassed());
    }

    public function testScimUserStatusHealthcheck_Pass_AdminSuspendedInTheFuture(): void
    {
        $user = UserFactory::make()->admin()->willDisable()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertTrue($result->isPassed());
    }

    public function testScimUserStatusHealthcheck_Error_EmptyScimUserId(): void
    {
        ScimSettingFactory::make()->default(['scim_user_id' => null])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_ERROR, $result->level());
        $this->assertSame(
            __('The SCIM user is not defined, SCIM provisioning no longer works.'),
            $result->getFailureMessage(),
        );
    }

    public function testScimUserStatusHealthcheck_Error_MissingUser(): void
    {
        ScimSettingFactory::make()->default(['scim_user_id' => UuidFactory::uuid()])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_ERROR, $result->level());
        $this->assertSame(
            __('The SCIM user is not defined, SCIM provisioning no longer works.'),
            $result->getFailureMessage(),
        );
    }

    public function testScimUserStatusHealthcheck_Error_InactiveUser(): void
    {
        $user = UserFactory::make()->admin()->inactive()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_ERROR, $result->level());
        $this->assertSame(
            __('The SCIM user is not active, SCIM provisioning no longer works.'),
            $result->getFailureMessage(),
        );
    }

    public function testScimUserStatusHealthcheck_Error_DeletedUser(): void
    {
        $user = UserFactory::make(['deleted' => true])->admin()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_ERROR, $result->level());
        $this->assertSame(
            __('The SCIM user is deleted, SCIM provisioning no longer works.'),
            $result->getFailureMessage(),
        );
    }

    public function testScimUserStatusHealthcheck_Error_DeletedUserWithUserRole(): void
    {
        $user = UserFactory::make(['deleted' => true])->user()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_ERROR, $result->level());
        $this->assertSame(
            __('The SCIM user is deleted, SCIM provisioning no longer works.'),
            $result->getFailureMessage(),
        );
    }

    public function testScimUserStatusHealthcheck_Warning_UserRole(): void
    {
        $user = UserFactory::make()->user()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_WARNING, $result->level());
        $this->assertSame(__('The SCIM user is not an administrator.'), $result->getFailureMessage());
    }

    public function testScimUserStatusHealthcheck_Warning_SuspendedAdmin(): void
    {
        $user = UserFactory::make()->admin()->disabled()->persist();
        ScimSettingFactory::make()->default(['scim_user_id' => $user->get('id')])->persist();

        $result = (new ScimUserStatusHealthcheck())->check();

        $this->assertFalse($result->isPassed());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_WARNING, $result->level());
        $this->assertSame(__('The SCIM user is suspended.'), $result->getFailureMessage());
    }

    public function testScimUserStatusHealthcheck_Metadata(): void
    {
        $healthcheck = new ScimUserStatusHealthcheck();

        $this->assertSame(EeHealthcheckServiceCollector::DOMAIN_SCIM, $healthcheck->domain());
        $this->assertSame(EeHealthcheckServiceCollector::DOMAIN_SCIM, $healthcheck->cliOption());
        $this->assertSame('isScimUserValid', $healthcheck->getLegacyArrayKey());
        $this->assertSame('scim-user-status', $healthcheck->getKey());
        $this->assertSame(
            __('The SCIM user is an active administrator, not deleted and not suspended.'),
            $healthcheck->getSuccessMessage(),
        );
        $this->assertSame(
            __('Select another administrator as SCIM user in the administration settings.'),
            $healthcheck->getHelpMessage(),
        );
    }
}
