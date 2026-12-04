<?php
declare(strict_types=1);

/**
 * Passbolt ~ Open source password manager for teams
 * Copyright (c) Passbolt SARL (https://www.passbolt.com)
 *
 * Licensed under GNU Affero General Public License version 3 of the or any later version.
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Passbolt SARL (https://www.passbolt.com)
 * @license       https://opensource.org/licenses/AGPL-3.0 AGPL License
 * @link          https://www.passbolt.com Passbolt(tm)
 * @since         2.0.0
 */

namespace Passbolt\AuditLog\Test\TestCase\Controller;

use App\Test\Factory\ResourceFactory;
use App\Test\Factory\UserFactory;
use Cake\Utility\Hash;
use Passbolt\Log\Test\Factory\ActionLogFactory;
use Passbolt\Log\Test\Factory\EntitiesHistoryFactory;
use Passbolt\Log\Test\Lib\LogIntegrationTestCase;

/**
 * @uses \Passbolt\AuditLog\Controller\ResourceLogsController
 */
class ResourceLogsControllerTest extends LogIntegrationTestCase
{
    public function testAuditLogResourceLogsControllerViewByResourceEmpty()
    {
        $user = UserFactory::make()->user()->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()->withCreatorAndPermission($user)->persist();
        $this->logInAs($user);
        $this->getJson("/actionlog/resource/{$resource->id}.json?api-version=v2");
        $this->assertSuccess();
        $this->assertEmpty($this->_responseJsonBody);
    }

    public function testAuditLogResourceLogsControllerViewByResourceUserDoesNotHavePermission()
    {
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()->withCreator(UserFactory::make()->user())->persist();
        $user = $resource->creator;
        $this->logInAs($user);
        $this->getJson("/actionlog/resource/{$resource->id}.json?api-version=v2");
        $this->assertError(404, 'The resource does not exist.');
    }

    public function testResourceLogsController_Success_PaginatedLogsWithSameCreatedDateAreAllReturned()
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()->withCreatorAndPermission($user)->persist();
        $actionLog = ActionLogFactory::make(['created' => '2026-01-01 10:00:00'])
            ->with('Actions')
            ->with('Users')
            ->success();
        /** @var \Passbolt\Log\Model\Entity\EntityHistory[] $entityHistories */
        $entityHistories = EntitiesHistoryFactory::make(24)
            ->resources()
            ->create()
            ->with('Resources', $resource)
            ->with('ActionLogs', $actionLog)
            ->persist();

        $this->logInAs($user);
        $itemsPerPage = [];
        $actionLogIds = [];
        for ($page = 1; $page <= 5; $page++) {
            $this->getJson('/actionlog/resource/' . $resource->id . '.json?limit=5&page=' . $page);
            $this->assertResponseOk();
            $actionLogs = $this->getResponseBodyAsArray();
            $itemsPerPage[$page] = count($actionLogs);
            $actionLogIds = array_merge($actionLogIds, Hash::extract($actionLogs, '{n}.action_log_id'));
        }

        $this->assertSame([1 => 5, 2 => 5, 3 => 5, 4 => 5, 5 => 4], $itemsPerPage);
        $expectedActionLogIds = Hash::extract($entityHistories, '{n}.action_log_id');
        $this->assertEqualsCanonicalizing($expectedActionLogIds, $actionLogIds);
    }
}
