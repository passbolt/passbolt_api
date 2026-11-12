<?php
declare(strict_types=1);

namespace App\Service\Healthcheck\EmailQueue;

use App\Service\Healthcheck\HealthcheckCliInterface;
use App\Service\Healthcheck\HealthcheckServiceCollector;
use App\Service\Healthcheck\HealthcheckServiceInterface;
use Cake\Chronos\Chronos;
use Cake\ORM\TableRegistry;

class EmailQueueCronHealthcheck implements HealthcheckServiceInterface, HealthcheckCliInterface
{
    private bool $status = false;
    private const MAX_UNSENT_EMAIL_AGE_MINUTES = 5;
    private const MAX_RETRIES = 3;

    /**
     * @inheritDoc
     */
    public function check(): HealthcheckServiceInterface
    {
        $emailQueueTable = TableRegistry::getTableLocator()->get('EmailQueue.EmailQueue');
        $queueEmails = $emailQueueTable->find()
            ->select(['id'])
            ->where([
                'sent' => false,
                'created <' => Chronos::now()->subMinutes(self::MAX_UNSENT_EMAIL_AGE_MINUTES),
                'locked' => false,
                'send_tries <=' => self::MAX_RETRIES,
            ])
            ->count();

        if ($queueEmails > 0) {
            $this->status = false;

            return $this;
        }
        $this->status = true;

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
        return __('Email queue cron is healthy.');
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
            'Emails are queued but not being sent. Check the passbolt cron job is running "{0}" every minute.',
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
