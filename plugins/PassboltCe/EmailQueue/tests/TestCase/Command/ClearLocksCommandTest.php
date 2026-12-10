<?php
declare(strict_types=1);

/**
 * Derived from lorenzo/cakephp-email-queue.
 * Copyright (c) 2019 José Lorenzo Rodríguez
 * Copyright (c) 2026 Passbolt SA (Passbolt contributions)
 *
 * SPDX-License-Identifier: MIT OR AGPL-3.0-or-later
 */

namespace EmailQueue\Test\TestCase\Command;

use App\Test\Lib\AppIntegrationTestCase;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

/**
 * @covers \EmailQueue\Command\ClearLocksCommand
 */
class ClearLocksCommandTest extends AppIntegrationTestCase
{
    use ConsoleIntegrationTestTrait;

    public function testClearLocksCommand_ClearsAllLocks(): void
    {
        EmailQueueFactory::make(2)->locked()->persist();
        EmailQueueFactory::make()->persist();
        $emailQueue = $this->fetchTable('EmailQueue.EmailQueue');
        $this->assertSame(2, $emailQueue->find()->where(['locked' => true])->count());

        $this->exec('email_queue.clear_locks');

        $this->assertExitSuccess();
        $this->assertSame(0, $emailQueue->find()->where(['locked' => true])->count());
    }
}
