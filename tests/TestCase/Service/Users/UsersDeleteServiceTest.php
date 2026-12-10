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

use App\Error\Exception\CustomValidationException;
use App\Model\Entity\Permission;
use App\Model\Table\UsersTable;
use App\Service\Users\UsersDeleteService;
use App\Test\Factory\GroupFactory;
use App\Test\Factory\ResourceFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\Core\Configure;
use Cake\ORM\TableRegistry;
use Passbolt\Folders\Test\Factory\FolderFactory;

class UsersDeleteServiceTest extends AppTestCase
{
    private UsersTable $Users;
    private UsersDeleteService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new UsersDeleteService(new ResourcesExpireResourcesMock());
        $this->Users = TableRegistry::getTableLocator()->get(UsersTable::class);
    }

    public function testUsersDeleteService_Success_DryRun(): void
    {
        $user = UserFactory::make()->user()->persist();
        $this->service->dryRun($user);

        $this->assertFalse($this->Users->get($user->id)->deleted);
    }

    public function testUsersDeleteService_Error_SoleManagerOfNonEmptyGroup(): void
    {
        [$userA, $userB, $userC] = UserFactory::make(3)->user()->persist();
        $group = GroupFactory::make()
            ->withGroupsManagersFor([$userA])
            ->withGroupsUsersFor([$userB, $userC])
            ->persist();
        try {
            $this->service->dryRun($userA);
            $this->fail('Expected exception was not thrown.');
        } catch (CustomValidationException $e) {
            $body = $e->getErrors();
            $this->assertCount(1, $body['errors']['groups']['sole_manager']);
            $this->assertSame($group->id, $body['errors']['groups']['sole_manager'][0]->id);
        }
    }

    public function testUsersDeleteService_Error_SoleOwnerOfSharedContentResources(): void
    {
        [$userA, $userB] = UserFactory::make(2)->user()->persist();
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$userA])
            ->withPermissionsFor([$userB], Permission::READ)
            ->persist();
        try {
            $this->service->dryRun($userA);
            $this->fail('Expected exception was not thrown.');
        } catch (CustomValidationException $e) {
            $body = $e->getErrors();
            $this->assertCount(1, $body['errors']['resources']['sole_owner']);
            $this->assertSame($resource->id, $body['errors']['resources']['sole_owner'][0]['id']);
        }
    }

    public function testUsersDeleteService_Error_SoleOwnerOfSharedContentFolders(): void
    {
        Configure::write('passbolt.plugins.folders', ['enabled' => true]);
        [$userA, $userB] = UserFactory::make(2)->user()->persist();
        $folder = FolderFactory::make()
            ->withPermissionsFor([$userA])
            ->withPermissionsFor([$userB], Permission::READ)
            ->persist();
        try {
            $this->service->dryRun($userA);
            $this->fail('Expected exception was not thrown.');
        } catch (CustomValidationException $e) {
            $body = $e->getErrors();
            $this->assertCount(1, $body['errors']['folders']['sole_owner']);
            $this->assertSame($folder->id, $body['errors']['folders']['sole_owner'][0]['id']);
        }
    }
}
