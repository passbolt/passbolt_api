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
namespace App\Service\Users;

use App\Controller\Users\UsersDeleteController;
use App\Error\Exception\CustomValidationException;
use App\Model\Dto\Users\UserDeleteDto;
use App\Model\Entity\Permission;
use App\Model\Entity\Secret;
use App\Model\Entity\User;
use App\Model\Table\GroupsTable;
use App\Model\Table\GroupsUsersTable;
use App\Model\Table\PermissionsTable;
use App\Model\Table\ResourcesTable;
use App\Model\Table\UsersTable;
use App\Service\Resources\ResourcesExpireResourcesServiceInterface;
use App\Utility\UserAccessControl;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Event\EventDispatcherTrait;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\InternalErrorException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\RulesChecker;
use Cake\ORM\TableRegistry;
use Cake\Utility\Hash;
use Cake\Validation\Validation;
use Passbolt\Metadata\Model\Dto\MetadataResourceDto;
use Passbolt\Metadata\Service\MetadataResourcesRenderService;

class UsersDeleteService
{
    use LocatorAwareTrait;
    use EventDispatcherTrait;

    /**
     * @var \App\Model\Table\UsersTable
     */
    protected UsersTable $Users;

    /**
     * @var \App\Model\Table\GroupsTable
     */
    protected GroupsTable $Groups;

    /**
     * @var \App\Model\Table\GroupsUsersTable
     */
    protected GroupsUsersTable $GroupsUsers;

    /**
     * @var \App\Model\Table\PermissionsTable
     */
    protected PermissionsTable $Permissions;

    /**
     * @var \App\Model\Table\ResourcesTable
     */
    protected ResourcesTable $Resources;

    /**
     * @param \App\Service\Resources\ResourcesExpireResourcesServiceInterface $resourcesExpireResourcesService Service to expire resources that were consumed by users who lost access to them.
     */
    public function __construct(
        private readonly ResourcesExpireResourcesServiceInterface $resourcesExpireResourcesService,
    ) {
        $this->Users = $this->fetchTable(UsersTable::class);
        $this->Groups = $this->fetchTable(GroupsTable::class);
        $this->GroupsUsers = $this->fetchTable(GroupsUsersTable::class);
        $this->Permissions = $this->fetchTable(PermissionsTable::class);
        $this->Resources = $this->fetchTable(ResourcesTable::class);
    }

    /**
     * User delete dry run action
     *
     * @param \App\Model\Entity\User $user user
     * @return void
     */
    public function dryRun(User $user): void
    {
        $this->validateDelete($user);
    }

    /**
     * User delete action
     *
     * @param \App\Utility\UserAccessControl $uac
     * @param \App\Model\Dto\Users\UserDeleteDto $deleteDto
     * @throws \Cake\Http\Exception\InternalErrorException if user could not be deleted
     * @throws \Exception if user cannot be deleted
     * @return void
     */
    public function deleteUser(UserAccessControl $uac, UserDeleteDto $deleteDto): void
    {
        $groupIdsNotOnlyMember = $this->GroupsUsers
            ->findGroupsWhereUserNotOnlyMember($deleteDto->getUser()->id)
            ->all()
            ->extract('group_id')
            ->toArray();

        $this->GroupsUsers->getConnection()->transactional(function () use ($deleteDto): void {
            $this->transferGroupsManagers($deleteDto->getUser(), $deleteDto->getManagers());
            $this->transferContentOwners($deleteDto->getUser(), $deleteDto->getOwners());
            $this->validateDelete($deleteDto->getUser());
            $entitiesChanges = $this->Users->softDelete($deleteDto->getUser(), ['checkRules' => false]);
            if (!$entitiesChanges) {
                throw new InternalErrorException('Could not delete the user, please try again later.');
            }
            $deletedSecrets = $entitiesChanges->getDeletedEntities(Secret::class);
            $this->resourcesExpireResourcesService->expireResourcesForSecrets($deletedSecrets);
        });

        $this->notifyUsers($uac->getId(), $deleteDto->getUser(), $groupIdsNotOnlyMember);
    }

    /**
     * Validate the delete operation.
     *
     * @param \App\Model\Entity\User $user The target user
     * @throws \App\Error\Exception\CustomValidationException if the user is sole manager of a group
     * @throws \App\Error\Exception\CustomValidationException if the user is sole owner of a shared resource
     * @throws \App\Error\Exception\CustomValidationException if the user is sole manager of a group that is the
     *  sole owner of a shared resource
     * @return void
     */
    protected function validateDelete(User $user): void
    {
        // Check business rules
        // Returning the validation error is not meaningful enough so we may need to
        // build the proper answer with list of incriminated groups / resources
        if ($this->Users->checkRules($user, RulesChecker::DELETE)) {
            return;
        }

        $errors = $user->getErrors();
        $body = [];
        $msg = __('The user cannot be deleted.');

        if (isset($errors['id']['soleManagerOfNonEmptyGroup'])) {
            $body['errors']['groups']['sole_manager'] = $this->getNonEmptyGroupsWithSoleOwnership($user);
            $msg .= ' ' . $errors['id']['soleManagerOfNonEmptyGroup'];
        }

        if (isset($errors['id']['soleOwnerOfSharedContent'])) {
            $resources = $this->getSharedResources($user);
            if (!empty($resources)) {
                $body['errors']['resources']['sole_owner'] = $resources;
                $msg .= ' ' . $errors['id']['soleOwnerOfSharedContent'];
            }

            $folders = $this->getSharedFolders($user);
            if (!empty($folders)) {
                $body['errors']['folders']['sole_owner'] = $folders;
                $msg .= ' ' . $errors['id']['soleOwnerOfSharedContent'];
            }
        }

        $groupsToDeleteIds = $this->GroupsUsers
            ->findGroupsWhereUserOnlyMember($user->id)
            ->all()
            ->extract('group_id')
            ->toArray();

        if ($groupsToDeleteIds) {
            $groupsToDelete = $this->Groups->findAllByIds($groupsToDeleteIds);
            $body['groups_to_delete'] = $groupsToDelete;
        }

        throw new CustomValidationException($msg, $body);
    }

    /**
     * Transfer the group managers which blocked the user delete
     *
     * @param \App\Model\Entity\User $user entity
     * @param array|null $managers
     * @throws \Cake\Http\Exception\BadRequestException When groups users identifiers
     * @throws \Cake\Http\Exception\BadRequestException When transfer is not authorized
     * @return void
     */
    protected function transferGroupsManagers(User $user, ?array $managers): void
    {
        if (empty($managers)) {
            return;
        }

        $groupsUsersIdsToUpdate = Hash::extract($managers, '{n}.id');
        foreach ($groupsUsersIdsToUpdate as $id) {
            if (!Validation::uuid($id)) {
                throw new BadRequestException(__('The groups users identifiers must be valid UUID.'));
            }
        }

        $groupsIdsToUpdate = Hash::extract($managers, '{n}.group_id');
        sort($groupsIdsToUpdate);

        $groupsIdsBlockingDelete = $this->GroupsUsers
            ->findNonEmptyGroupsWhereUserIsSoleManager($user->id)
            ->all()
            ->extract('group_id')
            ->toArray();
        sort($groupsIdsBlockingDelete);

        // If all the groups that are requiring a change are not satisfied, throw an exception.
        if ($groupsIdsToUpdate != $groupsIdsBlockingDelete) {
            throw new BadRequestException('The transfer is not authorized.');
        }

        // Update all the groups users given as parameter as long as they are relative
        // to a group which blocked the delete process.
        $this->GroupsUsers->updateAll([
            'is_admin' => true,
        ], [
            'id IN' => $groupsUsersIdsToUpdate,
            'group_id IN' => $groupsIdsBlockingDelete,
        ]);
    }

    /**
     * Transfer the content permissions which blocked the user delete
     *
     * @param \App\Model\Entity\User $user entity
     * @param array|null $owners
     * @throws \Cake\Http\Exception\BadRequestException When permissions identifiers are invalid
     * @throws \Cake\Http\Exception\BadRequestException When transfer is not authorized
     * @throws \InvalidArgumentException When argument passed to methods are invalid
     * @return void
     */
    protected function transferContentOwners(User $user, ?array $owners): void
    {
        if (empty($owners)) {
            return;
        }

        $permissionsIdsToUpdate = Hash::extract($owners, '{n}.id');
        foreach ($permissionsIdsToUpdate as $id) {
            if (!Validation::uuid($id)) {
                throw new BadRequestException(__('The permissions identifiers must be valid UUID.'));
            }
        }

        $contentIdsToUpdate = Hash::extract($owners, '{n}.aco_foreign_key');
        sort($contentIdsToUpdate);

        $contentIdBlockingDelete = $this->Permissions
            ->findSharedAcosByAroIsSoleOwner(PermissionsTable::RESOURCE_ACO, $user->id, ['checkGroupsUsers' => true])
            ->all()
            ->extract('aco_foreign_key')
            ->toArray();

        if (Configure::read('passbolt.plugins.folders.enabled')) {
            $foldersIdsBlockingDelete = $this->Permissions
                ->findSharedAcosByAroIsSoleOwner(PermissionsTable::FOLDER_ACO, $user->id, ['checkGroupsUsers' => true])
                ->all()
                ->extract('aco_foreign_key')
                ->toArray();
            $contentIdBlockingDelete = array_merge($contentIdBlockingDelete, $foldersIdsBlockingDelete);
        }
        sort($contentIdBlockingDelete);

        // If all the resources that are requiring a change are not satisfied, throw an exception.
        if ($contentIdsToUpdate != $contentIdBlockingDelete) {
            throw new BadRequestException('The transfer is not authorized');
        }

        // Update all the permissions given as parameter as long as they are
        // relative to a content which blocked the delete process.
        $this->Permissions->updateAll([
            'type' => Permission::OWNER,
        ], [
            'id IN' => $permissionsIdsToUpdate,
            'aco_foreign_key IN' => $contentIdBlockingDelete,
        ]);
    }

    /**
     * Send email notification
     *
     * @param string $currentUserId
     * @param \App\Model\Entity\User $deletedUser entity
     * @param array $groupIds list of Group entity user was member of
     * @return void
     */
    protected function notifyUsers(string $currentUserId, User $deletedUser, array $groupIds): void
    {
        $event = new Event(UsersDeleteController::DELETE_SUCCESS_EVENT_NAME, $this, [
            'user' => $deletedUser,
            'groupsIds' => $groupIds,
            'deletedBy' => $currentUserId,
        ]);
        $this->getEventManager()->dispatch($event);
    }

    /**
     * Formats resource array fields according to V4/V5.
     *
     * @param array<\App\Model\Entity\Resource> $resources Resources array to format.
     * @return array
     */
    private function formatResources(array $resources): array
    {
        $metadataResourcesRenderService = new MetadataResourcesRenderService();
        $result = [];

        foreach ($resources as $resource) {
            $resource = $resource->toArray();
            $dto = MetadataResourceDto::createFromArray($resource);
            $result[] = $metadataResourcesRenderService->renderResource($resource, $dto->isV5());
        }

        return $result;
    }

    /**
     * @param \App\Model\Entity\User $user
     * @return array
     */
    private function getNonEmptyGroupsWithSoleOwnership(User $user): array
    {
        $groupIds = $this->GroupsUsers
            ->findNonEmptyGroupsWhereUserIsSoleManager($user->id)
            ->all()
            ->extract('group_id')
            ->toArray();
        $findGroupsOptions = [];
        $findGroupsOptions['contain']['groups_users.user.profile'] = true;
        $groups = $this->Groups->findAllByIds($groupIds, $findGroupsOptions);

        return $groups->all()->toArray();
    }

    /**
     * @param \App\Model\Entity\User $user
     * @return array
     */
    private function getSharedResources(User $user): array
    {
        $acoType = PermissionsTable::RESOURCE_ACO;
        $resourcesIds = $this->Permissions
            ->findSharedAcosByAroIsSoleOwner($acoType, $user->id, ['checkGroupsUsers' => true])
            ->all()
            ->extract('aco_foreign_key')->toArray();

        if (!$resourcesIds) {
            return [];
        }

        $findResourcesOptions = [];
        $findResourcesOptions['contain']['permissions.user.profile'] = true;
        $findResourcesOptions['contain']['permissions.group'] = true;
        $resources = $this->Resources->findAllByIds($user->id, $resourcesIds, $findResourcesOptions);
        /** @var array<\App\Model\Entity\Resource> $resourcesList */
        $resourcesList = $resources->toArray();

        return $this->formatResources($resourcesList);
    }

    /**
     * @param \App\Model\Entity\User $user
     * @return array
     */
    private function getSharedFolders(User $user): array
    {
        if (!Configure::read('passbolt.plugins.folders.enabled')) {
            return [];
        }

        $foldersIds = $this->Permissions
            ->findSharedAcosByAroIsSoleOwner(PermissionsTable::FOLDER_ACO, $user->id, [
                'checkGroupsUsers' => true,
            ])
            ->all()
            ->extract('aco_foreign_key')
            ->toArray();

        if (!$foldersIds) {
            return [];
        }

        $findFoldersOptions = [];
        $findFoldersOptions['contain']['permissions.user.profile'] = true;
        $findFoldersOptions['contain']['permissions.group'] = true;
        $findFoldersOptions['filter']['has-id'] = $foldersIds;
        /** @var \Passbolt\Folders\Model\Table\FoldersTable $foldersTable */
        $foldersTable = TableRegistry::getTableLocator()->get('Passbolt/Folders.Folders');

        return $foldersTable->findIndex($user->id, $findFoldersOptions)->all()->toArray();
    }
}
