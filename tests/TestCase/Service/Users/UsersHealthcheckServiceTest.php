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
namespace App\Test\TestCase\Service\Users;

use App\Service\Users\UsersHealthcheckService;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UsersHealthcheckService::class)]
class UsersHealthcheckServiceTest extends AppTestCase
{
    private UsersHealthcheckService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = (new UsersHealthcheckService())->setBatchSize(2);
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testUsersHealthcheckService_Check_ValidatesEveryUserOnceAcrossBatches(): void
    {
        $users = UserFactory::make(5)->user()->persist();

        $details = $this->getValidationDetails();

        $this->assertDetailsCoverUsersOnce($users, $details);
    }

    public function testUsersHealthcheckService_Check_UserCountMultipleOfBatchSize(): void
    {
        $users = UserFactory::make(4)->user()->persist();

        $details = $this->getValidationDetails();

        $this->assertDetailsCoverUsersOnce($users, $details);
    }

    public function testUsersHealthcheckService_Check_NoUsers(): void
    {
        $this->assertSame([], $this->getValidationDetails());
    }

    public function testUsersHealthcheckService_SetBatchSize_Error_LowerThanOne(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The batch size should be greater than 0.');

        $this->service->setBatchSize(0);
    }

    /**
     * @return array<array{status: string, message: string}>
     */
    private function getValidationDetails(): array
    {
        $checks = $this->service->check()[UsersHealthcheckService::CATEGORY];

        return $checks[UsersHealthcheckService::CHECK_VALIDATES]->getDetails();
    }

    /**
     * @param array<\App\Model\Entity\User> $users users expected in the details
     * @param array<array{status: string, message: string}> $details validation details
     * @return void
     */
    private function assertDetailsCoverUsersOnce(array $users, array $details): void
    {
        $this->assertCount(count($users), $details);
        $messages = implode("\n", array_column($details, 'message'));
        foreach ($users as $user) {
            /** @var \App\Model\Entity\User $user */
            $this->assertSame(1, substr_count($messages, $user->id));
        }
    }
}
