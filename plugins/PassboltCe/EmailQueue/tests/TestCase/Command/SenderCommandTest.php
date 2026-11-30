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

use App\Service\Avatars\AvatarsConfigurationService;
use App\Test\Lib\AppIntegrationTestCase;
use App\Test\Lib\Utility\EmailTestTrait;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

/**
 * @covers \EmailQueue\Command\SenderCommand
 */
class SenderCommandTest extends AppIntegrationTestCase
{
    use ConsoleIntegrationTestTrait;
    use EmailTestTrait;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->loadRoutes();
        (new AvatarsConfigurationService())->loadConfiguration();
    }

    public function testSenderCommand_SendsQueuedEmails(): void
    {
        [$email1, $email2] = EmailQueueFactory::make(2)->persist();
        $sent = EmailQueueFactory::make()->sent()->persist();
        $locked = EmailQueueFactory::make()->locked()->persist();

        $this->exec('email_queue.sender');

        $this->assertExitSuccess();
        $this->assertMailCount(2);
        $this->assertOutputContains('<success>Email ' . $email1->get('id') . ' was sent</success>');
        $this->assertOutputContains('<success>Email ' . $email2->get('id') . ' was sent</success>');
        $emailQueue = $this->fetchTable('EmailQueue.EmailQueue');
        foreach ([$email1, $email2] as $email) {
            $email = $emailQueue->get($email->get('id'));
            $this->assertTrue($email->get('sent'));
            $this->assertFalse($email->get('locked'));
            $this->assertSame(0, $email->get('send_tries'));
        }
        $this->assertTrue($emailQueue->get($sent->get('id'))->get('sent'));
        $locked = $emailQueue->get($locked->get('id'));
        $this->assertFalse($locked->get('sent'));
        $this->assertTrue($locked->get('locked'));
    }

    public function testSenderCommand_NoEmailToSend(): void
    {
        EmailQueueFactory::make()->sent()->persist();

        $this->exec('email_queue.sender');

        $this->assertExitSuccess();
        $this->assertMailCount(0);
    }
}
