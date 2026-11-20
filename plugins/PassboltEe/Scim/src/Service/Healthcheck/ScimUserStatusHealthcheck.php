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
use App\Service\Healthcheck\SkipHealthcheckInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Validation\Validation;
use Passbolt\Ee\Service\Healthcheck\EeHealthcheckServiceCollector;
use Passbolt\Scim\Service\ScimGetSettingsService;
use Throwable;

/**
 * Error when the SCIM user is not defined, not active or deleted (SCIM stops working),
 * warning when it is not an administrator anymore or is suspended (SCIM still works).
 * Skipped when the SCIM settings are not found or cannot be decrypted.
 */
class ScimUserStatusHealthcheck implements
    HealthcheckServiceInterface,
    HealthcheckCliInterface,
    SkipHealthcheckInterface
{
    use LocatorAwareTrait;

    private bool $status = false;

    private bool $isSkipped = false;

    private string $level = HealthcheckServiceCollector::LEVEL_ERROR;

    private string $failureMessage = '';

    /**
     * @inheritDoc
     */
    public function check(): HealthcheckServiceInterface
    {
        try {
            $settings = (new ScimGetSettingsService())->getSettingsDecryptedValue();
        } catch (Throwable $e) {
            $this->markAsSkipped();

            return $this;
        }

        if (empty($settings)) {
            $this->markAsSkipped();

            return $this;
        }

        $scimUser = $this->getScimUser($settings['scim_user_id'] ?? null);
        if (is_null($scimUser)) {
            $this->failureMessage = __('The SCIM user is not defined, SCIM provisioning no longer works.');

            return $this;
        } elseif (!$scimUser->isActive()) {
            $this->failureMessage = __('The SCIM user is not active, SCIM provisioning no longer works.');

            return $this;
        } elseif ($scimUser->isDeleted()) {
            $this->failureMessage = __('The SCIM user is deleted, SCIM provisioning no longer works.');

            return $this;
        }

        $this->level = HealthcheckServiceCollector::LEVEL_WARNING;

        if ($scimUser->role->name !== Role::ADMIN) {
            $this->failureMessage = __('The SCIM user is not an administrator.');

            return $this;
        } elseif ($scimUser->isDisabled()) {
            $this->failureMessage = __('The SCIM user is suspended.');

            return $this;
        }

        $this->status = true;

        return $this;
    }

    /**
     * @param string|null $scimUserId SCIM user id stored in the settings.
     * @return \App\Model\Entity\User|null
     */
    private function getScimUser(?string $scimUserId): ?User
    {
        // Avoid querying an invalid uuid, it throws on Postgres
        if (is_null($scimUserId) || !Validation::uuid($scimUserId)) {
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
    public function markAsSkipped(): void
    {
        $this->isSkipped = true;
    }

    /**
     * @inheritDoc
     */
    public function isSkipped(): bool
    {
        return $this->isSkipped;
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
        return __('The SCIM user is an active administrator, not deleted and not suspended.');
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
        return 'scim-user-status';
    }
}
