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
namespace App\Test\TestCase\Service\Healthcheck\EmailQueue;

use App\Test\Lib\AppIntegrationTestCase;
use App\Test\Lib\Utility\PassboltCommandTestTrait;
use Cake\Chronos\Chronos;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

class EmailQueueCronStatusHealthcheckTest extends AppIntegrationTestCase
{
    use ConsoleIntegrationTestTrait;
    use PassboltCommandTestTrait;

    public function setUp(): void
    {
        parent::setUp();
        $this->mockProcessUserService('www-data');
        Chronos::setTestNow(new Chronos('2026-11-11 15:00:00'));
    }

    public function tearDown(): void
    {
        Chronos::setTestNow();
        parent::tearDown();
    }

    public function testEmailQueueCronStatusHealthcheck_PassWhenQueueEmpty(): void
    {
        $this->exec('passbolt healthcheck --filter email-queue');
        $this->assertExitSuccess();
        $this->assertOutputContains('<success>[PASS]</success> The email queue cron is healthy.');
    }

    public function testEmailQueueCronStatusHealthcheck_PassWhenNewEmailInQueue(): void
    {
        EmailqueueFactory::make(['created' => Chronos::now()->subMinutes(1), 'sent' => 0, 'locked' => 0, 'send_tries' => 0])->persist();
        $this->exec('passbolt healthcheck --filter email-queue');
        $this->assertExitSuccess();
        $this->assertOutputContains('<success>[PASS]</success> The email queue cron is healthy.');
    }

    public function testEmailQueueCronStatusHealthcheck_PassWhenOldSentEmailInQueue(): void
    {
        EmailqueueFactory::make(['created' => Chronos::now()->subMinutes(30), 'sent' => 1, 'locked' => 0, 'send_tries' => 1])->persist();
        $this->exec('passbolt healthcheck --filter email-queue');
        $this->assertExitSuccess();
        $this->assertOutputContains('<success>[PASS]</success> The email queue cron is healthy.');
    }

    public function testEmailQueueCronStatusHealthcheck_WarnWhenOldUnsentEmailInQueue(): void
    {
        EmailqueueFactory::make(['created' => Chronos::now()->subMinutes(20), 'sent' => 0, 'locked' => 0, 'send_tries' => 0])->persist();
        $this->exec('passbolt healthcheck --filter email-queue');
        $this->assertExitSuccess();
        $this->assertOutputContains('<warning>[WARN] There are unsent emails in the queue.</warning>');
        $this->assertOutputContains('<info>[HELP]</info> Some emails are queued but not being sent. Check the passbolt cron job is running "bin/cake passbolt email_digest send" every minute.');
    }
}
