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
 * @covers \EmailQueue\Command\PreviewCommand
 */
class PreviewCommandTest extends AppIntegrationTestCase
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

    public function testPreviewCommand_PreviewOne(): void
    {
        $email = EmailQueueFactory::make(['headers' => ['foo' => 'bar']])->persist();
        EmailQueueFactory::make()->persist();

        $this->exec('email_queue.preview ' . $email->get('id'));

        $this->assertExitSuccess();
        $this->assertMailCount(0);
        $this->assertOutputContains('Email :' . $email->get('id'));
        $this->assertOutputContains('To: ' . $email->get('email'));
        $this->assertOutputContains('Subject: ' . $email->get('subject'));
        $this->assertOutputContains('foo: bar');
        $email = $this->fetchTable('EmailQueue.EmailQueue')->get($email->get('id'));
        $this->assertSame(0, $email->get('send_tries'));
        $this->assertFalse($email->get('locked'));
        $this->assertFalse($email->get('sent'));
    }

    public function testPreviewCommand_NoEmailFound(): void
    {
        $this->exec('email_queue.preview 999');

        $this->assertExitSuccess();
        $this->assertOutputContains('No emails found');
    }
}
