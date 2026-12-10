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
namespace EmailQueue\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use EmailQueue\Model\Dto\EmailQueuePurgePreviewDto;
use EmailQueue\Model\Dto\EmailQueuePurgeResultDto;
use InvalidArgumentException;

class PurgeEmailQueueService
{
    use LocatorAwareTrait;

    public const MAX_SEND_TRIES = 3;
    public const MAX_CHUNK_SIZE = 1000;

    /**
     * @param int $maxRows maximum number of emails deleted by this run
     * @param int $chunkSize maximum number of emails deleted per statement
     * @return \EmailQueue\Model\Dto\EmailQueuePurgeResultDto
     * @throws \InvalidArgumentException if $maxRows is lower than 1 or $chunkSize is not between 1 and MAX_CHUNK_SIZE
     */
    public function purge(int $maxRows, int $chunkSize): EmailQueuePurgeResultDto
    {
        $this->assertMaxRows($maxRows);
        $this->assertChunkSize($chunkSize);

        $emailQueueTable = $this->fetchTable('EmailQueue.EmailQueue');

        $deletedCount = 0;
        $lastId = 0;
        while ($deletedCount < $maxRows) {
            $idsToPurge = $this->findPurgeableAfter($emailQueueTable, $lastId)
                ->limit(min($chunkSize, $maxRows - $deletedCount))
                ->all()
                ->extract('id')
                ->toList();
            if (empty($idsToPurge)) {
                break;
            }

            $deletedCount += $emailQueueTable->deleteAll(['id IN' => $idsToPurge]);
            $lastId = (int)end($idsToPurge);
        }

        $hasRemaining = $deletedCount >= $maxRows
            && !$this->findPurgeableAfter($emailQueueTable, $lastId)->limit(1)->all()->isEmpty();

        return new EmailQueuePurgeResultDto($deletedCount, $hasRemaining);
    }

    /**
     * Report what purge() would delete with the same limit, without deleting anything.
     *
     * @param int $maxRows maximum number of emails deleted by this run
     * @return \EmailQueue\Model\Dto\EmailQueuePurgePreviewDto
     * @throws \InvalidArgumentException if $maxRows is lower than 1
     */
    public function preview(int $maxRows): EmailQueuePurgePreviewDto
    {
        $this->assertMaxRows($maxRows);

        [$totalCount, $purgeableCount] = $this->countEmails($this->fetchTable('EmailQueue.EmailQueue'));
        $deletedCount = min($purgeableCount, $maxRows);

        return new EmailQueuePurgePreviewDto(
            deletedCount: $deletedCount,
            remainingCount: $purgeableCount - $deletedCount,
            notPurgeableCount: $totalCount - $purgeableCount,
        );
    }

    /**
     * @param int $maxRows maximum number of emails deleted by this run
     * @return void
     * @throws \InvalidArgumentException if $maxRows is lower than 1
     */
    private function assertMaxRows(int $maxRows): void
    {
        if ($maxRows < 1) {
            throw new InvalidArgumentException(__('The maximum number of emails to delete must be greater than zero.'));
        }
    }

    /**
     * @param int $chunkSize maximum number of emails deleted per statement
     * @return void
     * @throws \InvalidArgumentException if $chunkSize is not between 1 and MAX_CHUNK_SIZE
     */
    private function assertChunkSize(int $chunkSize): void
    {
        if ($chunkSize < 1 || $chunkSize > self::MAX_CHUNK_SIZE) {
            throw new InvalidArgumentException(__('The chunk size must be between 1 and {0}.', self::MAX_CHUNK_SIZE));
        }
    }

    /**
     * @param \Cake\ORM\Table $emailQueueTable email queue table
     * @return array
     */
    private function getPurgeableConditions(Table $emailQueueTable): array
    {
        return ['OR' => [
            $emailQueueTable->aliasField('sent') => true,
            $emailQueueTable->aliasField('send_tries') . ' >' => self::MAX_SEND_TRIES,
        ]];
    }

    /**
     * @param \Cake\ORM\Table $emailQueueTable email queue table
     * @param int $lastId id of the last email deleted by the previous chunk
     * @return \Cake\ORM\Query\SelectQuery
     */
    private function findPurgeableAfter(Table $emailQueueTable, int $lastId): SelectQuery
    {
        return $emailQueueTable->find()
            ->select(['id'])
            ->where($this->getPurgeableConditions($emailQueueTable))
            ->where([$emailQueueTable->aliasField('id') . ' >' => $lastId])
            ->orderByAsc($emailQueueTable->aliasField('id'));
    }

    /**
     * @param \Cake\ORM\Table $emailQueueTable email queue table
     * @return array{0: int, 1: int} total number of emails, number of emails eligible for deletion
     */
    private function countEmails(Table $emailQueueTable): array
    {
        $query = $emailQueueTable->find();
        $counts = $query
            ->select([
                'total_count' => $query->func()->count('*'),
                'purgeable_count' => $query->func()->count(
                    $query->expr()->case()
                        ->when($this->getPurgeableConditions($emailQueueTable))
                        ->then($query->expr('TRUE'), 'boolean'),
                ),
            ])
            ->firstOrFail();

        return [(int)$counts['total_count'], (int)$counts['purgeable_count']];
    }
}
