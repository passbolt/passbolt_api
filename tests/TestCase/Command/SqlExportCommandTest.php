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
 * @since         3.1.0
 */
namespace App\Test\TestCase\Command;

use App\Command\SqlExportCommand;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Factory\SessionFactory;
use App\Test\Lib\AppTestCase;
use App\Test\Lib\Utility\PassboltCommandTestTrait;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Database\Driver\Mysql;
use Cake\Database\Driver\Postgres;
use Cake\Database\Exception\MissingDriverException;
use Cake\Datasource\ConnectionManager;
use CakephpTestSuiteLight\Fixture\TruncateDirtyTables;
use Passbolt\WebInstaller\Utility\DatabaseConfiguration;

/**
 * @covers \App\Command\SqlExportCommand
 */
class SqlExportCommandTest extends AppTestCase
{
    use ConsoleIntegrationTestTrait;
    use PassboltCommandTestTrait;
    use TruncateDirtyTables;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        ConnectionManager::drop('dummy_connection');

        parent::tearDown();
    }

    public function testEmptyCacheDatabaseFileExists()
    {
        $this->assertTrue(file_exists(SqlExportCommand::CACHE_DATABASE_DIRECTORY . 'empty'));
    }

    /**
     * Basic help test
     */
    public function testSqlExportCommand_Help()
    {
        $this->exec('passbolt sql_export -h');
        $this->assertExitSuccess();
        $this->assertOutputContains('Utility to export SQL database backups.');
        $this->assertOutputContains('cake passbolt sql_export');
    }

    public function testSqlExportCommand_OnNonSupportedDriver()
    {
        // Create a dummy connection with non-supported driver
        $dummyConnectionName = 'dummy_connection';
        $config = ConnectionManager::getConfig('default');
        $config['driver'] = 'SomeUnsupportedDriver';
        ConnectionManager::setConfig($dummyConnectionName, $config);

        $this->expectException(MissingDriverException::class);
        $this->exec('passbolt sql_export -d ' . $dummyConnectionName);
    }

    public function testSqlExportCommand_Story()
    {
        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);

        $testFile = 'foo';

        // The file gets created
        $this->exec("passbolt sql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();

        // Without force, exit an error.
        $this->exec("passbolt sql_export --dir {$testDir} --file {$testFile}");
        $this->assertExitError();

        // With force, exit success
        $this->exec("passbolt sql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();

        // Kind of validate the dump
        $dumpContent = file_get_contents($testDir . DS . $testFile);
        $tables = (new DatabaseConfiguration())->getTables();
        foreach ($tables as $table) {
            if (ConnectionManager::get('default')->getDriver() instanceof Mysql) {
                $this->assertStringContainsString("DROP TABLE IF EXISTS `$table`;", $dumpContent);
                $this->assertStringContainsString("CREATE TABLE `$table`", $dumpContent);
            }
            if (ConnectionManager::get('default')->getDriver() instanceof Postgres) {
                $this->assertMatchesRegularExpression("/CREATE TABLE .*\.$table/", $dumpContent);
            }
        }

        // With clear previous dump(s)
        $this->exec("passbolt sql_export --dir {$testDir} --clear-previous");
        $this->assertExitSuccess();

        // The previous dump has been deleted.
        $this->assertFalse(file_exists($testDir . DS . $testFile));
    }

    /**
     * Regression test: special characters in file name must not cause command injection.
     * The file path is handled by pure PHP I/O (not shell), so special chars are safe.
     */
    public function testSqlExportCommand_SpecialCharsInFileName()
    {
        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);

        // File name with shell-dangerous characters (backtick, $()) that would cause
        // command injection if passed to an unescaped shell command.
        $testFile = 'backup_$(id)_`whoami`.sql';

        $this->exec("passbolt sql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();

        // The file should exist with the exact literal name (no shell expansion occurred)
        $this->assertTrue(file_exists($testDir . $testFile));

        // Cleanup
        $this->emptyDirectory($testDir);
    }

    public function testSqlExportCommand_ExcludesConfiguredTablesData_KeepsSchema()
    {
        $isPostgres = ConnectionManager::get('default')->getDriver() instanceof Postgres;

        // Seed one row per excluded table with a recognisable payload. Add a
        // factory line here for every new entry in EXCLUDED_DATA_TABLES.
        $sentinels = [];
        $sentinels['sessions'] = 'sentinel-sessions-' . uniqid();
        SessionFactory::make(['data' => $sentinels['sessions']])->persist();
        $sentinels['authentication_tokens'] = 'sentinel-authentication_tokens-' . uniqid();
        AuthenticationTokenFactory::make(['data' => $sentinels['authentication_tokens']])->persist();

        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);
        $testFile = 'exclude-test.sql';

        $this->exec("passbolt sql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();
        $this->assertOutputContains(
            'Excluding data of table(s): ' . implode(', ', SqlExportCommand::EXCLUDED_DATA_TABLES),
        );

        $dump = file_get_contents($testDir . DS . $testFile);
        foreach (SqlExportCommand::EXCLUDED_DATA_TABLES as $table) {
            if ($isPostgres) {
                $this->assertMatchesRegularExpression("/CREATE TABLE .*{$table}/", $dump);
                $this->assertStringNotContainsString("COPY public.{$table}", $dump);
            } else {
                $this->assertStringContainsString("CREATE TABLE `{$table}`", $dump);
                $this->assertStringNotContainsString("INSERT INTO `{$table}`", $dump);
            }
            $this->assertStringNotContainsString($sentinels[$table], $dump);
        }
    }

    public function testSqlExportCommand_IncludesAuthTokensWhenFlagSet()
    {
        $isPostgres = ConnectionManager::get('default')->getDriver() instanceof Postgres;

        // Seed one row per excluded table with a recognisable payload. Add a
        // factory line here for every new entry in EXCLUDED_DATA_TABLES.
        $sentinels = [];
        $sentinels['sessions'] = 'sentinel-sessions-' . uniqid();
        SessionFactory::make(['data' => $sentinels['sessions']])->persist();
        $sentinels['authentication_tokens'] = 'sentinel-authentication_tokens-' . uniqid();
        AuthenticationTokenFactory::make(['data' => $sentinels['authentication_tokens']])->persist();

        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);
        $testFile = 'exclude-test.sql';
        $flag = '--include-authentication-tokens';

        $this->exec("passbolt sql_export {$flag} --dir {$testDir} --file {$testFile} --force");

        $this->assertExitSuccess();

        // As we added the flag, we need to remove authentication tokens from the excluded tables array
        $expected = array_values(array_diff(
            SqlExportCommand::EXCLUDED_DATA_TABLES,
            ['authentication_tokens'],
        ));

        $this->assertErrorContains('This dump will include authentication tokens');
        $this->assertOutputContains('Excluding data of table(s): ' . implode(', ', $expected));

        $dump = file_get_contents($testDir . DS . $testFile);

        // Assert other excluded tables are being excluded properly
        foreach ($expected as $table) {
            if ($isPostgres) {
                $this->assertMatchesRegularExpression("/CREATE TABLE .*{$table}/", $dump);
                $this->assertStringNotContainsString("COPY public.{$table}", $dump);
            } else {
                $this->assertStringContainsString("CREATE TABLE `{$table}`", $dump);
                $this->assertStringNotContainsString("INSERT INTO `{$table}`", $dump);
            }
            $this->assertStringNotContainsString($sentinels[$table], $dump);
        }

        // Assert that auth tokens are being included as flag was added to the command
        if ($isPostgres) {
            $this->assertMatchesRegularExpression('/CREATE TABLE .*authentication_tokens/', $dump);
            $this->assertStringContainsString('COPY public.authentication_tokens', $dump);
        } else {
            $this->assertStringContainsString('CREATE TABLE `authentication_tokens`', $dump);
            $this->assertStringContainsString('INSERT INTO `authentication_tokens`', $dump);
        }
        $this->assertStringContainsString($sentinels['authentication_tokens'], $dump);
    }

    /**
     * Runs the dump methods with fake clients that print their arguments, so the "dump" is the
     * list of arguments that the real client would have received.
     *
     * @return array<string, array>
     */
    public static function configuredPortProvider(): array
    {
        return [
            'mysqldump' => ['mysqlDump', 'mysqldump', ['host' => 'db', 'port' => 6446], ['-P6446', '-P6446']],
            'mysqldump without port' => ['mysqlDump', 'mysqldump', ['host' => 'db'], []],
            'mysqldump on localhost' => ['mysqlDump', 'mysqldump', ['host' => 'localhost', 'port' => 3306], []],
            'mariadb-dump' => [
                'mariaDbDump', 'mariadb-dump', ['host' => 'db', 'port' => '6446'], ['-P6446', '-P6446'],
            ],
            'mariadb-dump on localhost' => [
                'mariaDbDump', 'mariadb-dump', ['host' => 'localhost', 'port' => 3306], [],
            ],
            'pg_dump' => ['postgresDump', 'pg_dump', ['host' => 'localhost', 'port' => 6432], ['-p', '6432']],
            'pg_dump without port' => ['postgresDump', 'pg_dump', ['host' => 'db'], []],
            'pg_dump with unix_socket' => [
                'postgresDump', 'pg_dump', ['host' => 'localhost', 'port' => 3306, 'unix_socket' => '/run/pg'], [],
            ],
        ];
    }

    /**
     * @dataProvider configuredPortProvider
     */
    public function testSqlExportCommand_UsesConfiguredPort(
        string $method,
        string $binary,
        array $connection,
        array $expected,
    ) {
        $command = new class extends SqlExportCommand {
            public function callDump(string $method, array $config, string $dir, string $file): int
            {
                return $this->{$method}($config, $dir, $file, ['sessions']);
            }
        };
        $config = $connection + ['username' => 'passbolt', 'password' => 'secret', 'database' => 'passbolt'];

        $dir = sys_get_temp_dir() . DS . uniqid('sql_export_') . DS;
        mkdir($dir);
        file_put_contents($dir . $binary, "#!/bin/sh\nprintf '%s\\n' \"$@\"\n");
        chmod($dir . $binary, 0755);
        $path = getenv('PATH');
        putenv('PATH=' . $dir . PATH_SEPARATOR . $path);
        try {
            $status = $command->callDump($method, $config, $dir, 'dump.sql');
            $arguments = file($dir . 'dump.sql', FILE_IGNORE_NEW_LINES);
        } finally {
            putenv('PATH=' . $path);
            array_map('unlink', glob($dir . '*'));
            rmdir($dir);
        }

        $this->assertSame(0, $status);
        $this->assertContains($connection['host'], $arguments);
        $portArguments = array_filter($arguments, function (string $argument) use ($connection) {
            return preg_match('/^-P/', $argument) || in_array($argument, ['-p', (string)($connection['port'] ?? '-p')]);
        });
        $this->assertSame($expected, array_values($portArguments));
    }

    public function testSqlExportCommand_OnNonSupportedFlag()
    {
        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);
        $testFile = 'exclude-test.sql';

        $this->exec("passbolt sql_export --include-sessions --dir {$testDir} --file {$testFile} --force");

        $this->assertExitError();
        $this->assertErrorContains('Unknown option `include-sessions`.');
        $this->assertFileDoesNotExist($testDir . $testFile);
    }

    public function testMysqlExportCommandHelp()
    {
        $this->exec('passbolt mysql_export -h');
        $this->assertExitSuccess();
        $this->assertOutputContains('Utility to export SQL database backups.');
        $this->assertOutputContains('cake passbolt mysql_export');
    }

    /**
     * @Given A driver is not supported
     * @When I run "passbolt mysql_export"
     * @Then the command cannot be run.
     */
    public function testMysqlExportCommandOnNonSupportedDriver()
    {
        // Create a dummy connection with non-supported driver
        $dummyConnectionName = 'dummy_connection';
        $config = ConnectionManager::getConfig('default');
        $config['driver'] = 'SomeUnsupportedDriver';
        ConnectionManager::setConfig($dummyConnectionName, $config);

        $this->expectException(MissingDriverException::class);
        $this->exec('passbolt mysql_export -d ' . $dummyConnectionName);
    }

    /**
     * Various scenarios when specifying a file name or not.
     * This test covers IMO all the cases where $dir is specified.
     *
     * @group mysqldump
     */
    public function testMysqlExportCommandStory()
    {
        $testDir = SqlExportCommand::CACHE_DATABASE_DIRECTORY;
        $this->emptyDirectory($testDir);

        $testFile = 'foo';

        // The file gets created
        $this->exec("passbolt mysql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();

        // Without force, exit an error.
        $this->exec("passbolt mysql_export --dir {$testDir} --file {$testFile}");
        $this->assertExitError();

        // With force, exit success
        $this->exec("passbolt mysql_export --dir {$testDir} --file {$testFile} --force");
        $this->assertExitSuccess();

        // Kind of validate the dump
        $dumpContent = file_get_contents($testDir . DS . $testFile);
        $tables = (new DatabaseConfiguration())->getTables();
        foreach ($tables as $table) {
            if (ConnectionManager::get('default')->getDriver() instanceof Mysql) {
                $this->assertStringContainsString("DROP TABLE IF EXISTS `$table`;", $dumpContent);
                $this->assertStringContainsString("CREATE TABLE `$table`", $dumpContent);
            }
            if (ConnectionManager::get('default')->getDriver() instanceof Postgres) {
                $this->assertMatchesRegularExpression("/CREATE TABLE .*\.$table/", $dumpContent);
            }
        }

        // With clear previous dump(s)
        $this->exec("passbolt mysql_export --dir {$testDir} --clear-previous");
        $this->assertExitSuccess();

        // The previous dump has been deleted.
        $this->assertFalse(file_exists($testDir . DS . $testFile));
    }
}
