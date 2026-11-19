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
namespace Passbolt\Scim\Service\Healthcheck;

use App\Model\Entity\Role;
use App\Model\Entity\User;
use App\Service\Healthcheck\HealthcheckCliInterface;
use App\Service\Healthcheck\HealthcheckServiceCollector;
use App\Service\Healthcheck\HealthcheckServiceInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Validation\Validation;
use Passbolt\Ee\Service\Healthcheck\EeHealthcheckServiceCollector;
use Passbolt\Scim\Service\ScimGetSettingsService;
use Throwable;

/**
 * Error when the SCIM user is deleted (SCIM stops working),
 * warning when it is not an administrator anymore or is suspended (SCIM still works).
 * The level is set by check(), healthcheck consumers only read it after running the check.
 */
class ScimUserHealthcheck implements HealthcheckServiceInterface, HealthcheckCliInterface
{
    use LocatorAwareTrait;

    private bool $status = true;

    private string $level = HealthcheckServiceCollector::LEVEL_ERROR;

    private string $failureMessage = '';

    /**
     * @inheritDoc
     */
    public function check(): HealthcheckServiceInterface
    {
        $this->status = true;
        $this->level = HealthcheckServiceCollector::LEVEL_ERROR;

        try {
            $settings = (new ScimGetSettingsService())->getSettingsDecryptedValue();
        } catch (Throwable $e) {
            return $this;
        }

        if (empty($settings)) {
            return $this;
        }

        $scimUser = $this->getScimUser($settings['scim_user_id'] ?? null);
        if ($scimUser === null || $scimUser->isDeleted()) {
            $this->status = false;
            $this->failureMessage = __('The SCIM user is deleted, SCIM provisioning no longer works.');

            return $this;
        }

        if ($scimUser->role->name !== Role::ADMIN || $scimUser->isDisabled()) {
            $this->status = false;
            $this->level = HealthcheckServiceCollector::LEVEL_WARNING;
            $this->failureMessage = __('The SCIM user is not an administrator anymore or is suspended.');
        }

        return $this;
    }

    /**
     * @param mixed $scimUserId SCIM user id stored in the settings.
     * @return \App\Model\Entity\User|null
     */
    private function getScimUser(mixed $scimUserId): ?User
    {
        // Avoid querying an invalid uuid, it throws on Postgres
        if (!is_string($scimUserId) || !Validation::uuid($scimUserId)) {
            return null;
        }

        /** @var \App\Model\Entity\User|null $user */
        $user = $this->fetchTable('Users')
            ->find()
            ->contain(['Roles'])
            ->where(['Users.id' => $scimUserId])
            ->first();

        return $user;
    }

    /**
     * @inheritDoc
     */
    public function domain(): string
    {
        return EeHealthcheckServiceCollector::DOMAIN_SCIM;
    }

    /**
     * @inheritDoc
     */
    public function isPassed(): bool
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function level(): string
    {
        return $this->level;
    }

    /**
     * @inheritDoc
     */
    public function getSuccessMessage(): string
    {
        return __('The SCIM user is an administrator, not deleted and not suspended.');
    }

    /**
     * @inheritDoc
     */
    public function getFailureMessage(): string
    {
        return $this->failureMessage;
    }

    /**
     * @inheritDoc
     */
    public function getHelpMessage(): array|string|null
    {
        return __('Select another administrator as SCIM user in the administration settings.');
    }

    /**
     * @inheritDoc
     */
    public function cliOption(): string
    {
        return EeHealthcheckServiceCollector::DOMAIN_SCIM;
    }

    /**
     * @inheritDoc
     */
    public function getLegacyArrayKey(): string
    {
        return 'isScimUserValid';
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return 'scim-user';
    }
}
