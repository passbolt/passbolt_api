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
namespace EmailQueue\Command;

use App\Command\PassboltCommand;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use EmailQueue\Model\Dto\EmailQueuePurgePreviewDto;
use EmailQueue\Model\Dto\EmailQueuePurgeResultDto;
use EmailQueue\Service\PurgeEmailQueueService;

class PurgeEmailQueueCommand extends PassboltCommand
{
    public const CONFIG_KEY_LIMIT = 'passbolt.plugins.emailQueue.purge.limit';
    public const CONFIG_KEY_CHUNK_SIZE = 'passbolt.plugins.emailQueue.purge.chunkSize';
    public const CONFIG_KEY_DRY_RUN = 'passbolt.plugins.emailQueue.purge.dryRun';

    /**
     * @inheritDoc
     */
    public static function getCommandDescription(): string
    {
        return __('Purge email queue content. Remove sent emails and unsent emails with exhausted send tries.');
    }

    /**
     * @inheritDoc
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->setDescription(static::getCommandDescription())
            ->addOption('limit', [
                'short' => 'l',
                'help' => __('Maximum number of emails to delete per run.'),
                'default' => Configure::read(self::CONFIG_KEY_LIMIT),
            ])
            ->addOption('chunk-size', [
                'short' => 'c',
                'help' => __('Maximum number of emails to delete per database statement.'),
                'default' => Configure::read(self::CONFIG_KEY_CHUNK_SIZE),
            ])
            ->addOption('dry-run', [
                'short' => 'd',
                'boolean' => true,
                'help' => __('Report what would be deleted without deleting.'),
            ]);

        return $parser;
    }

    /**
     * @inheritDoc
     */
    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        parent::execute($args, $io);

        $this->assertOptions($args, $io);

        $limit = (int)$args->getOption('limit');
        $chunkSize = (int)$args->getOption('chunk-size');
        $isDryRun = $args->getOption('dry-run') || Configure::read(self::CONFIG_KEY_DRY_RUN) !== false;

        if ($isDryRun) {
            $result = (new PurgeEmailQueueService())->preview($limit);
            $this->displayDryRun($result, $limit, $io);
        } else {
            $result = (new PurgeEmailQueueService())->purge($limit, $chunkSize);
            $this->displayPurge($result, $io);
        }

        return $this->successCode();
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments.
     * @param \Cake\Console\ConsoleIo $io Console IO
     * @return void
     */
    private function assertOptions(Arguments $args, ConsoleIo $io): void
    {
        if ((int)$args->getOption('limit') < 1) {
            $this->error(__('The limit must be an integer greater than zero.'), $io);
            $this->abort();
        }

        $chunkSize = (int)$args->getOption('chunk-size');
        if ($chunkSize < 1 || $chunkSize > PurgeEmailQueueService::MAX_CHUNK_SIZE) {
            $this->error(
                __('The chunk size must be an integer between 1 and {0}.', PurgeEmailQueueService::MAX_CHUNK_SIZE),
                $io,
            );
            $this->abort();
        }
    }

    /**
     * @param \EmailQueue\Model\Dto\EmailQueuePurgeResultDto $result purge result
     * @param \Cake\Console\ConsoleIo $io Console IO
     * @return void
     */
    private function displayPurge(EmailQueuePurgeResultDto $result, ConsoleIo $io): void
    {
        if ($result->deletedCount === 0) {
            $io->out(__('Nothing to delete.'));
        } else {
            $io->out(__('{0} emails were deleted from the queue.', $result->deletedCount));
        }

        if ($result->hasRemaining) {
            $io->out(__('Some emails are still eligible for deletion, run the command again to delete them.'));
        }
    }

    /**
     * @param \EmailQueue\Model\Dto\EmailQueuePurgePreviewDto $result dry run result
     * @param int $limit maximum number of emails deleted per run
     * @param \Cake\Console\ConsoleIo $io Console IO
     * @return void
     */
    private function displayDryRun(EmailQueuePurgePreviewDto $result, int $limit, ConsoleIo $io): void
    {
        $io->out('<warning>' . __('Dry run mode.') . '</warning>');

        $io->out(__('Emails that would be deleted: {0} (limit {1}).', $result->deletedCount, $limit));
        $io->out(__('Emails that would remain eligible for deletion: {0}.', $result->remainingCount));
        $io->out(__('Emails not eligible for deletion: {0}.', $result->notPurgeableCount));
    }
}
