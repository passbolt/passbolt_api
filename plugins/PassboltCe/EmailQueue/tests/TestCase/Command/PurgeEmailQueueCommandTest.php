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
namespace EmailQueue\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use CakephpTestSuiteLight\Fixture\TruncateDirtyTables;
use EmailQueue\Command\PurgeEmailQueueCommand;
use EmailQueue\Service\PurgeEmailQueueService;
use Passbolt\EmailDigest\Test\Factory\EmailQueueFactory;

/**
 * @covers \EmailQueue\Command\PurgeEmailQueueCommand
 */
class PurgeEmailQueueCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use TruncateDirtyTables;

    public static function invalidOptionsProvider(): array
    {
        return [
            'zero limit' => ['--limit 0', 'The limit must be an integer greater than zero.'],
            'zero chunk size' => ['--chunk-size 0', 'The chunk size must be an integer between 1 and 1000.'],
            'chunk size above maximum' => ['--chunk-size 1001', 'The chunk size must be an integer between 1 and 1000.'],
        ];
    }

    public function testPurgeEmailQueueCommand_Help(): void
    {
        $this->exec('passbolt purge_email_queue -h');

        $this->assertExitSuccess();
        $this->assertOutputContains('cake passbolt purge_email_queue');
        $this->assertOutputContains('--limit, -l');
        $this->assertOutputContains('--chunk-size, -c');
        $this->assertOutputContains('--dry-run, -d');
        $this->assertOutputContains('Report what would be deleted without deleting.');
    }

    public function testPurgeEmailQueueCommand_Success_NothingToDelete(): void
    {
        $this->exec('passbolt purge_email_queue');

        $this->assertExitSuccess();
        $this->assertOutputContains('Nothing to delete.');
    }

    public function testPurgeEmailQueueCommand_Success_DeletesSentAndExhausted(): void
    {
        EmailQueueFactory::make(['sent' => true], 2)->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1])->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES])->persist();

        $this->exec('passbolt purge_email_queue');

        $this->assertExitSuccess();
        $this->assertOutputContains('3 emails were deleted from the queue.');
        $this->assertOutputNotContains('still eligible for deletion');
        $this->assertSame(1, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueCommand_Success_LimitReachedReportsRemaining(): void
    {
        EmailQueueFactory::make(['sent' => true], 3)->persist();

        $this->exec('passbolt purge_email_queue --limit 1 --chunk-size 1');

        $this->assertExitSuccess();
        $this->assertOutputContains('1 emails were deleted from the queue.');
        $this->assertOutputContains('Some emails are still eligible for deletion, run the command again to delete them.');
        $this->assertSame(2, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueCommand_Success_LimitDefaultsToConfiguration(): void
    {
        Configure::write(PurgeEmailQueueCommand::CONFIG_KEY_LIMIT, 2);
        EmailQueueFactory::make(['sent' => true], 3)->persist();

        $this->exec('passbolt purge_email_queue');

        $this->assertExitSuccess();
        $this->assertOutputContains('2 emails were deleted from the queue.');
        $this->assertSame(1, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueCommand_Success_OptionOverridesConfiguredLimit(): void
    {
        Configure::write(PurgeEmailQueueCommand::CONFIG_KEY_LIMIT, 1);
        EmailQueueFactory::make(['sent' => true], 3)->persist();

        $this->exec('passbolt purge_email_queue --limit 3');

        $this->assertExitSuccess();
        $this->assertOutputContains('3 emails were deleted from the queue.');
        $this->assertSame(0, EmailQueueFactory::count());
    }

    public function testPurgeEmailQueueCommand_Success_DryRunOption(): void
    {
        EmailQueueFactory::make(['sent' => true], 2)->persist();
        EmailQueueFactory::make(['send_tries' => PurgeEmailQueueService::MAX_SEND_TRIES + 1])->persist();
        EmailQueueFactory::make(['send_tries' => 0])->persist();

        $this->exec('passbolt purge_email_queue --dry-run --limit 2');

        $this->assertExitSuccess();
        $this->assertOutputContains('Dry run mode.');
        $this->assertOutputContains('Emails that would be deleted: 2 (limit 2).');
        $this->assertOutputContains('Emails that would remain eligible for deletion: 1.');
        $this->assertOutputContains('Emails not eligible for deletion: 1.');
        $this->assertSame(4, EmailQueueFactory::count());
    }

    /**
     * @dataProvider invalidOptionsProvider
     */
    public function testPurgeEmailQueueCommand_Error_InvalidOptions(string $options, string $error): void
    {
        EmailQueueFactory::make(['sent' => true])->persist();

        $this->exec('passbolt purge_email_queue ' . $options);

        $this->assertExitError();
        $this->assertOutputContains($error);
        $this->assertSame(1, EmailQueueFactory::count());
    }
}
