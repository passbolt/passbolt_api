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
namespace App\Service\Healthcheck\EmailQueue;

use App\Service\Healthcheck\HealthcheckCliInterface;
use App\Service\Healthcheck\HealthcheckServiceCollector;
use App\Service\Healthcheck\HealthcheckServiceInterface;
use Cake\Chronos\Chronos;
use Cake\ORM\TableRegistry;

class EmailQueueCronStatusHealthcheck implements HealthcheckServiceInterface, HealthcheckCliInterface
{
    private bool $status = false;
    private const MAX_UNSENT_EMAIL_AGE_MINUTES = 5;

    /**
     * @inheritDoc
     */
    public function check(): HealthcheckServiceInterface
    {
        $emailQueueTable = TableRegistry::getTableLocator()->get('EmailQueue.EmailQueue');
        $unlockedHealthyEmails = $emailQueueTable->find()
            ->select(['id'])
            ->where([
                'sent' => false,
                'created <' => Chronos::now()->subMinutes(self::MAX_UNSENT_EMAIL_AGE_MINUTES),
                'locked' => false,
                'send_tries =' => 0,
            ])
            ->count();

        if ($unlockedHealthyEmails === 0) {
            $this->status = true;
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function domain(): string
    {
        return HealthcheckServiceCollector::DOMAIN_EMAIL_QUEUE;
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return 'email-queue-cron-status';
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
        return HealthcheckServiceCollector::LEVEL_WARNING;
    }

    /**
     * @inheritDoc
     */
    public function getSuccessMessage(): string
    {
        return __('The email queue cron is healthy.');
    }

    /**
     * @inheritDoc
     */
    public function getFailureMessage(): string
    {
        return __('There are unsent emails in the queue.');
    }

    /**
     * @inheritDoc
     */
    public function getHelpMessage(): string|array|null
    {
        return __(
            'Some emails are queued but not being sent. Check the passbolt cron job is running "{0}" every minute.',
            'bin/cake passbolt email_digest send',
        );
    }

    /**
     * @inheritDoc
     */
    public function getLegacyArrayKey(): string
    {
        return 'emailQueueCronStatus';
    }

    /**
     * @inheritDoc
     */
    public function cliOption(): string
    {
        return HealthcheckServiceCollector::DOMAIN_EMAIL_QUEUE;
    }
}
