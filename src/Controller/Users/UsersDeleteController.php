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
 * @since         2.0.0
 */
namespace App\Controller\Users;

use App\Controller\AppController;
use App\Model\Dto\Users\UserDeleteDto;
use App\Model\Entity\Role;
use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\RecordsStrategy\UsersDeleteRecordsStrategyInterface;
use App\Service\Users\UsersDeleteService;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Validation\Validation;

/**
 * UsersDeleteController Class
 */
class UsersDeleteController extends AppController
{
    public const DELETE_SUCCESS_EVENT_NAME = 'UsersDeleteController.delete.success';

    /**
     * @var \App\Model\Table\UsersTable
     */
    protected UsersTable $Users;

    /**
     * @inheritDoc
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->Users = $this->fetchTable(UsersTable::class);
    }

    /**
     * User delete dry run action
     *
     * @param string $id user uuid
     * @param \App\Service\Users\UsersDeleteService $service
     * @return void
     */
    public function dryrun(string $id, UsersDeleteService $service): void
    {
        $this->assertJson();

        $user = $this->validateRequestData($id);
        $service->dryRun($user);
        $this->success(__('The user can be deleted.'));
    }

    /**
     * User delete action
     *
     * @param string $id user uuid
     * @param \App\Service\Users\UsersDeleteService $service Service to perform user delete checks and delete the user
     * @param \App\Service\RecordsStrategy\UsersDeleteRecordsStrategyInterface $recordsStrategy Decides if the user is allowed to perform the operation
     * @return void
     * @throws \Cake\Http\Exception\HttpException if the user is not allowed to delete users
     * @throws \Exception if user cannot be deleted
     */
    public function delete(
        string $id,
        UsersDeleteService $service,
        UsersDeleteRecordsStrategyInterface $recordsStrategy,
    ): void {
        $this->assertJson();

        $uac = $this->User->getAccessControl();
        $recordsStrategy->assertAllowed($uac);

        $deleteUserDto = new UserDeleteDto(
            user: $this->validateRequestData($id),
            owners: $this->request->getData('transfer.owners'),
            managers: $this->request->getData('transfer.managers'),
        );
        $service->deleteUser($uac, $deleteUserDto);

        $this->success(__('The user has been deleted successfully.'));
    }

    /**
     * Assert request sanity and return the sanitized data
     *
     * @param string $id user uuid
     * @throws \Cake\Http\Exception\ForbiddenException if current user is not an admin
     * @throws \Cake\Http\Exception\BadRequestException if the user uuid id invalid
     * @throws \Cake\Http\Exception\BadRequestException if the user tries to delete themselves
     * @throws \Cake\Http\Exception\NotFoundException if the user does not exist or is already deleted
     * @return \App\Model\Entity\User $user entity
     */
    protected function validateRequestData(string $id): User
    {
        // Admin can delete all users
        if ($this->User->role() !== Role::ADMIN) {
            throw new ForbiddenException(__('You are not authorized to access that location.'));
        }
        if (!Validation::uuid($id)) {
            throw new BadRequestException(__('The user identifier should be a valid UUID.'));
        }
        // An admin cannot delete themselves
        if ($id === $this->User->id()) {
            throw new BadRequestException(__('You are not allowed to delete yourself.'));
        }

        /** @var \App\Model\Entity\User $user */
        $user = $this->Users->findDelete($id, $this->User->role())->first();
        if (empty($user)) {
            throw new NotFoundException(__('The user does not exist or has been already deleted.'));
        }

        return $user;
    }
}
