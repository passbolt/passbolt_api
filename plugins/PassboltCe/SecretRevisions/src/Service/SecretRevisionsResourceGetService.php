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
namespace Passbolt\SecretRevisions\Service;

use App\Model\Table\AvatarsTable;
use App\Model\Table\ResourcesTable;
use App\Utility\UserAccessControl;
use Cake\Http\Exception\NotFoundException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;

class SecretRevisionsResourceGetService
{
    use LocatorAwareTrait;

    private ResourcesTable $Resources;

    /**
     * Construct
     */
    public function __construct()
    {
        $this->Resources = $this->fetchTable('Resources');
    }

    /**
     * @param \App\Utility\UserAccessControl $uac user access control
     * @param string $resourceId resource uuid
     * @param array $options query options
     * @return array
     * @throws \Cake\Http\Exception\NotFoundException if the resource does not exist or the user cannot access it
     */
    public function get(UserAccessControl $uac, string $resourceId, array $options = []): array
    {
        $userId = $uac->getId();
        $resource = $this->Resources->findView($userId, $resourceId)->first();
        if (empty($resource)) {
            throw new NotFoundException(__('The resource does not exist.'));
        }

        $secretsConditions = [
            'Secrets.user_id' => $userId,
            'Secrets.resource_id' => $resourceId,
        ];
        $secretRevisionsBaseQuery = $this->Resources->SecretRevisions
            ->find()
            ->innerJoinWith('Secrets', function (SelectQuery $q) use ($secretsConditions) {
                return $q->where($secretsConditions);
            })
            ->where(['SecretRevisions.resource_id' => $resourceId]);

        if ($options['contain']['secret'] ?? false) {
            $secretRevisionsBaseQuery->contain('Secrets', function (SelectQuery $q) use ($secretsConditions) {
                return $q->where($secretsConditions);
            });
        }
        if ($options['contain']['creator'] ?? false) {
            $secretRevisionsBaseQuery->contain('Creator');
        }
        if ($options['contain']['creator.profile'] ?? false) {
            $secretRevisionsBaseQuery->contain([
                'Creator' => [
                    'Profiles' => AvatarsTable::addContainAvatar(),
                ],
            ]);
        }

        $deletedSecretRevisions = clone $secretRevisionsBaseQuery;

        $secretRevisions = $secretRevisionsBaseQuery->find('notDeleted')->toArray();

        $maxNumberOfDeletedRevisionsToServe = SecretRevisionsSettingsGetService::getSettings()->getMaxRevisions() - 1;
        if ($maxNumberOfDeletedRevisionsToServe > 0) {
            $deletedSecretRevisions
                ->whereNotNull('SecretRevisions.deleted')
                ->limit($maxNumberOfDeletedRevisionsToServe)
                ->orderByDesc('SecretRevisions.deleted');

            $secretRevisions = array_merge($secretRevisions, $deletedSecretRevisions->toArray());
        }

        return $secretRevisions;
    }
}
