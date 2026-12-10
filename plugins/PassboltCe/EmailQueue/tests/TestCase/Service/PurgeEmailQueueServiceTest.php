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
 * @since         4.2.0
 */

namespace EmailQueue\Test\TestCase\Service;

use App\Test\Lib\AppTestCase;
use EmailQueue\Service\PurgeEmailQueueService;
use InvalidArgumentException;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

/**
 * @covers \EmailQueue\Service\PurgeEmailQueueService
 */
class PurgeEmailQueueServiceTest extends AppTestCase
{
    private PurgeEmailQueueService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new PurgeEmailQueueService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public static function invalidMaxRowsProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
        ];
    }

    public static function invalidChunkSizeProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'above maximum' => [PurgeEmailQueueService::MAX_CHUNK_SIZE + 1],
        ];
    }

    public function testPurgeEmailQueueService_Purge_Success_EmptyQueue(): void
    {
        $result = $this->service->purge(10, 5);

        $this->assertSame(0, $result->deletedCount);
        $this->assertFalse($result->hasRemaining);
    }

    public function testPurgeEmailQueueService_Purge_Success_DeletesSentAndExhaustedOnly(): void
    {
        /** @var \Cake\ORM\Entity $sent */
        $sent = EmailQueueFactory::make(['sent' => true])->persist();
        /** @var \Cake\ORM\Entity $exhausted */
        $exhausted = EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1])->persist();
        /** @var \Cake\ORM\Entity $lastTry */
        $lastTry = EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES])->persist();
        /** @var \Cake\ORM\Entity $pending */
        $pending = EmailQueueFactory::make(['send_tries' => 0])->persist();

        $result = $this->service->purge(10, 5);

        $this->assertSame(2, $result->deletedCount);
        $this->assertFalse($result->hasRemaining);
        $this->assertSame(0, EmailQueueFactory::find()->where(['id IN' => [$sent->get('id'), $exhausted->get('id')]])->count());
        $this->assertSame(2, EmailQueueFactory::find()->where(['id IN' => [$lastTry->get('id'), $pending->get('id')]])->count());
    }

    public function testPurgeEmailQueueService_Purge_Success_DeletesOldestFirst(): void
    {
        /** @var \Cake\ORM\Entity $pending */
        $pending = EmailQueueFactory::make(['send_tries' => 0])->persist();
        EmailQueueFactory::make(['sent' => true], 2)->persist();
        /** @var \Cake\ORM\Entity $newer */
        $newer = EmailQueueFactory::make(['sent' => true])->persist();
        /** @var \Cake\ORM\Entity $newest */
        $newest = EmailQueueFactory::make(['sent' => true])->persist();

        $result = $this->service->purge(2, 1);

        $this->assertSame(2, $result->deletedCount);
        $this->assertTrue($result->hasRemaining);
        $remainingIds = EmailQueueFactory::find()->orderByAsc('id')->all()->extract('id')->toList();
        $this->assertSame([$pending->get('id'), $newer->get('id'), $newest->get('id')], $remainingIds);
    }

    public function testPurgeEmailQueueService_Purge_Success_SkipsNotPurgeableEmailsBetweenChunks(): void
    {
        /** @var \Cake\ORM\Entity $first */
        $first = EmailQueueFactory::make(['sent' => true])->persist();
        /** @var \Cake\ORM\Entity $pending */
        $pending = EmailQueueFactory::make(['send_tries' => 0])->persist();
        /** @var \Cake\ORM\Entity $second */
        $second = EmailQueueFactory::make(['sent' => true])->persist();
        /** @var \Cake\ORM\Entity $lastTry */
        $lastTry = EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES])->persist();
        /** @var \Cake\ORM\Entity $third */
        $third = EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1])->persist();

        $result = $this->service->purge(10, 1);

        $this->assertSame(3, $result->deletedCount);
        $this->assertFalse($result->hasRemaining);
        $this->assertSame(0, EmailQueueFactory::find()->where(['id IN' => [$first->get('id'), $second->get('id'), $third->get('id')]])->count());
        $remainingIds = EmailQueueFactory::find()->orderByAsc('id')->all()->extract('id')->toList();
        $this->assertSame([$pending->get('id'), $lastTry->get('id')], $remainingIds);
    }

    public function testPurgeEmailQueueService_Purge_Success_MaxChunkSizeAccepted(): void
    {
        EmailQueueFactory::make(['sent' => true], 2)->persist();

        $result = $this->service->purge(10, PurgeEmailQueueService::MAX_CHUNK_SIZE);

        $this->assertSame(2, $result->deletedCount);
        $this->assertSame(0, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueService_Purge_Success_LimitReachedWithEmailsRemaining(): void
    {
        EmailQueueFactory::make(['sent' => true], 5)->persist();
        EmailQueueFactory::make(['send_tries' => 0])->persist();

        $result = $this->service->purge(3, 2);

        $this->assertSame(3, $result->deletedCount);
        $this->assertTrue($result->hasRemaining);
        $this->assertSame(3, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueService_Purge_Success_LimitReachedWithNothingRemaining(): void
    {
        EmailQueueFactory::make(['sent' => true], 3)->persist();
        EmailQueueFactory::make(['send_tries' => 0])->persist();

        $result = $this->service->purge(3, 2);

        $this->assertSame(3, $result->deletedCount);
        $this->assertFalse($result->hasRemaining);
        $this->assertSame(1, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueService_Purge_Success_QueueEmptiedBeforeLimit(): void
    {
        EmailQueueFactory::make(['sent' => true], 3)->persist();

        $result = $this->service->purge(10, 2);

        $this->assertSame(3, $result->deletedCount);
        $this->assertFalse($result->hasRemaining);
        $this->assertSame(0, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueService_Purge_Success_ChunkSizeLargerThanLimit(): void
    {
        EmailQueueFactory::make(['sent' => true], 4)->persist();

        $result = $this->service->purge(2, 100);

        $this->assertSame(2, $result->deletedCount);
        $this->assertTrue($result->hasRemaining);
        $this->assertSame(2, EmailQueueFactory::count());
    }

    /**
     * @dataProvider invalidMaxRowsProvider
     */
    public function testPurgeEmailQueueService_Purge_Error_InvalidMaxRows(int $maxRows): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The maximum number of emails to delete must be greater than zero.');

        $this->service->purge($maxRows, 10);
    }

    /**
     * @dataProvider invalidChunkSizeProvider
     */
    public function testPurgeEmailQueueService_Purge_Error_InvalidChunkSize(int $chunkSize): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The chunk size must be between 1 and 1000.');

        $this->service->purge(10, $chunkSize);
    }

    public function testPurgeEmailQueueService_Preview_Success_EmptyQueue(): void
    {
        $result = $this->service->preview(10);

        $this->assertSame(0, $result->deletedCount);
        $this->assertSame(0, $result->remainingCount);
        $this->assertSame(0, $result->notPurgeableCount);
    }

    public function testPurgeEmailQueueService_Preview_Success_ReportsWithoutDeleting(): void
    {
        EmailQueueFactory::make(['sent' => true], 3)->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1])->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES])->persist();
        EmailQueueFactory::make(['send_tries' => 0])->persist();

        $result = $this->service->preview(3);

        $this->assertSame(3, $result->deletedCount);
        $this->assertSame(1, $result->remainingCount);
        $this->assertSame(2, $result->notPurgeableCount);
        $this->assertSame(6, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueService_Preview_Success_LimitAboveEligibleEmails(): void
    {
        EmailQueueFactory::make(['sent' => true], 2)->persist();
        EmailQueueFactory::make(['send_tries' => 0])->persist();

        $result = $this->service->preview(10);

        $this->assertSame(2, $result->deletedCount);
        $this->assertSame(0, $result->remainingCount);
        $this->assertSame(1, $result->notPurgeableCount);
    }

    public function testPurgeEmailQueueService_Preview_Success_MatchesPurgeWithSameLimit(): void
    {
        EmailQueueFactory::make(['sent' => true], 4)->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1], 3)->persist();
        EmailQueueFactory::make(['send_tries' => 0], 2)->persist();

        $preview = $this->service->preview(5);
        $purge = $this->service->purge(5, 2);

        $this->assertSame($preview->deletedCount, $purge->deletedCount);
        $this->assertSame($preview->remainingCount > 0, $purge->hasRemaining);
    }

    /**
     * @dataProvider invalidMaxRowsProvider
     */
    public function testPurgeEmailQueueService_Preview_Error_InvalidMaxRows(int $maxRows): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The maximum number of emails to delete must be greater than zero.');

        $this->service->preview($maxRows);
    }
}
