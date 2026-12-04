<?php
declare(strict_types=1);

/**
 * Derived from lorenzo/cakephp-email-queue.
 * Copyright (c) 2019 José Lorenzo Rodríguez
 * Copyright (c) 2026 Passbolt SA (Passbolt contributions)
 *
 * SPDX-License-Identifier: MIT OR AGPL-3.0-or-later
 */

namespace EmailQueue\Test\TestCase\Model\Table;

use App\Test\Lib\AppTestCase;
use Cake\Collection\Collection;
use Cake\I18n\DateTime;
use EmailQueue\EmailQueue;
use LengthException;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

/**
 * @covers \EmailQueue\Model\Table\EmailQueueTable
 */
class EmailQueueTableTest extends AppTestCase
{
    /**
     * @var \EmailQueue\Model\Table\EmailQueueTable
     */
    protected $EmailQueue;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->EmailQueue = $this->fetchTable('EmailQueue.EmailQueue');
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        unset($this->EmailQueue);
        parent::tearDown();
    }

    public function testEmailQueueTable_Enqueue_WithDefaults(): void
    {
        $email = 'someone@domain.com';

        $result = $this->EmailQueue->enqueue(
            $email,
            ['a' => 'variable', 'some' => 'thing'],
            ['subject' => 'Hey!', 'headers' => ['X-FOO' => 'bar', 'X-BAZ' => 'thing']],
        );

        $this->assertTrue($result);
        $this->assertSame(1, $this->EmailQueue->find()->count());
        $result = $this->EmailQueue->find()->where(compact('email'))->firstOrFail()->toArray();
        $sendAt = $result['send_at'];
        unset($result['id'], $result['created'], $result['modified'], $result['send_at']);
        $expected = [
            'email' => $email,
            'subject' => 'Hey!',
            'template' => 'default',
            'layout' => 'default',
            'theme' => '',
            'attachments' => [],
            'format' => 'both',
            'template_vars' => ['a' => 'variable', 'some' => 'thing'],
            'sent' => false,
            'locked' => false,
            'send_tries' => 0,
            'config' => 'default',
            'headers' => ['X-FOO' => 'bar', 'X-BAZ' => 'thing'],
            'error' => null,
            'from_name' => null,
            'from_email' => null,
        ];
        $this->assertEquals($expected, $result);
        $this->assertSame(gmdate('Y-m-d H'), $sendAt->format('Y-m-d H'));
    }

    public function testEmailQueueTable_Enqueue_MultipleRecipients(): void
    {
        $date = new DateTime('2019-01-11 11:14:15');

        $result = $this->EmailQueue->enqueue(
            ['a@example.com', 'b@example.com'],
            ['a' => 'b'],
            ['send_at' => $date, 'subject' => 'Hey!'],
        );

        $this->assertTrue($result);
        $this->assertSame(2, $this->EmailQueue->find()->count());
        foreach (['a@example.com', 'b@example.com'] as $recipient) {
            $email = $this->EmailQueue->find()->where(['email' => $recipient])->firstOrFail();
            $this->assertSame(['a' => 'b'], $email->get('template_vars'));
            $this->assertEquals($date, $email->get('send_at'));
        }
    }

    public function testEmailQueueTable_Enqueue_WithOptions(): void
    {
        $date = new DateTime('2019-01-11 11:14:15');

        $result = $this->EmailQueue->enqueue(
            'c@example.com',
            ['a' => 'c'],
            ['subject' => 'Hey', 'send_at' => $date, 'config' => 'other', 'template' => 'custom', 'layout' => 'email'],
        );

        $this->assertTrue($result);
        $email = $this->EmailQueue->find()->where(['email' => 'c@example.com'])->firstOrFail();
        $this->assertSame(['a' => 'c'], $email->get('template_vars'));
        $this->assertEquals($date, $email->get('send_at'));
        $this->assertSame('other', $email->get('config'));
        $this->assertSame('custom', $email->get('template'));
        $this->assertSame('email', $email->get('layout'));
    }

    public function testEmailQueueTable_Enqueue_StoresJson(): void
    {
        $this->EmailQueue->enqueue('a@example.com', ['a' => 'b'], ['headers' => ['X-FOO' => 'bar']]);

        $row = $this->EmailQueue->getConnection()
            ->selectQuery(['template_vars', 'headers', 'attachments'], $this->EmailQueue->getTable())
            ->execute()
            ->fetch('assoc');

        $this->assertSame('{"a":"b"}', $row['template_vars']);
        $this->assertSame('{"X-FOO":"bar"}', $row['headers']);
        $this->assertSame('[]', $row['attachments']);
    }

    public function testEmailQueueTable_Get_LegacySerializedDataIsNull(): void
    {
        $email = EmailQueueFactory::make()->persist();
        $this->EmailQueue->getConnection()->update(
            $this->EmailQueue->getTable(),
            ['template_vars' => serialize(['a' => 'b']), 'headers' => serialize(['X-FOO' => 'bar'])],
            ['id' => $email->get('id')],
        );

        $email = $this->EmailQueue->get($email->get('id'));

        $this->assertNull($email->get('template_vars'));
        $this->assertNull($email->get('headers'));
    }

    public function testEmailQueueTable_Enqueue_TemplateTooLong(): void
    {
        $this->expectException(LengthException::class);

        $this->EmailQueue->enqueue('c@example.com', [], ['template' => str_repeat('a', 101)]);
    }

    public function testEmailQueueTable_EnqueueFacade(): void
    {
        $date = new DateTime('2019-01-11 11:14:15');

        $result = EmailQueue::enqueue(
            'c@example.com',
            ['a' => 'c'],
            ['subject' => 'Hey', 'send_at' => $date, 'config' => 'other', 'template' => 'custom', 'layout' => 'email'],
        );

        $this->assertTrue($result);
        $email = $this->EmailQueue->find()->where(['email' => 'c@example.com'])->firstOrFail();
        $this->assertSame(['a' => 'c'], $email->get('template_vars'));
        $this->assertEquals($date, $email->get('send_at'));
        $this->assertSame('other', $email->get('config'));
        $this->assertSame('custom', $email->get('template'));
        $this->assertSame('email', $email->get('layout'));
    }

    public function testEmailQueueTable_GetBatch(): void
    {
        $emails = EmailQueueFactory::make(3)->persist();
        EmailQueueFactory::make()->sent()->persist();
        EmailQueueFactory::make()->locked()->persist();
        EmailQueueFactory::make(['send_tries' => 4])->persist();
        $future = EmailQueueFactory::make(['send_at' => DateTime::now()->addDays(1)])->persist();

        $batch = $this->EmailQueue->getBatch();

        $expectedIds = (new Collection($emails))->extract('id')->toList();
        $batchIds = (new Collection($batch))->extract('id')->toList();
        sort($expectedIds);
        sort($batchIds);
        $this->assertSame($expectedIds, $batchIds);
        $this->assertSame([], $this->EmailQueue->getBatch());
        $this->EmailQueue->updateAll(['send_at' => DateTime::now()->subMinutes(1)], ['id' => $future->get('id')]);
        $batch = $this->EmailQueue->getBatch();
        $this->assertSame([$future->get('id')], (new Collection($batch))->extract('id')->toList());
    }

    public function testEmailQueueTable_GetBatch_Size(): void
    {
        EmailQueueFactory::make(3)->persist();

        $this->assertCount(2, $this->EmailQueue->getBatch(2));
        $this->assertCount(1, $this->EmailQueue->getBatch(2));
        $this->assertSame([], $this->EmailQueue->getBatch(2));
    }

    public function testEmailQueueTable_ReleaseLocks(): void
    {
        EmailQueueFactory::make(2)->persist();
        $batch = $this->EmailQueue->getBatch();
        $this->assertCount(2, $batch);
        $this->assertSame([], $this->EmailQueue->getBatch());

        $this->EmailQueue->releaseLocks((new Collection($batch))->extract('id')->toList());

        $this->assertCount(2, $this->EmailQueue->getBatch());
    }

    public function testEmailQueueTable_ClearLocks(): void
    {
        EmailQueueFactory::make(2)->persist();
        EmailQueueFactory::make()->locked()->persist();
        $this->assertCount(2, $this->EmailQueue->getBatch());
        $this->assertSame([], $this->EmailQueue->getBatch());

        $this->EmailQueue->clearLocks();

        $this->assertCount(3, $this->EmailQueue->getBatch());
    }

    public function testEmailQueueTable_Success(): void
    {
        $email = EmailQueueFactory::make()->persist();

        $this->EmailQueue->success($email->get('id'));

        $this->assertTrue($this->EmailQueue->get($email->get('id'))->get('sent'));
    }

    public function testEmailQueueTable_Fail(): void
    {
        $email = EmailQueueFactory::make()->persist();

        $this->EmailQueue->fail($email->get('id'));
        $this->assertSame(1, $this->EmailQueue->get($email->get('id'))->get('send_tries'));

        $this->EmailQueue->fail($email->get('id'), 'Connection refused');
        $email = $this->EmailQueue->get($email->get('id'));
        $this->assertSame(2, $email->get('send_tries'));
        $this->assertSame('Connection refused', $email->get('error'));
    }
}
