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
 * @since         3.0.0
 */
namespace Passbolt\ResourceTypes\Service;

use App\Utility\Application\FeaturePluginAwareTrait;
use Cake\Database\Expression\IdentifierExpression;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use Passbolt\ResourceTypes\Model\Entity\ResourceType;
use Passbolt\ResourceTypes\Model\Table\ResourceTypesTable;

class ResourceTypesFinderService implements ResourceTypesFinderInterface
{
    use FeaturePluginAwareTrait;

    protected ResourceTypesTable $resourceTypesTable;

    /**
     * Instantiate the service.
     */
    public function __construct()
    {
        $this->resourceTypesTable = TableRegistry::getTableLocator()->get('Passbolt/ResourceTypes.ResourceTypes');
    }

    /**
     * Returns resource types without the excluded ones.
     *
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function find(): SelectQuery
    {
        $query = $this->resourceTypesTable
            ->find()
            ->formatResults(ResourceTypesTable::resultFormatter());

        $excludedSlugs = $this->getExcludedSlugs();
        if (!empty($excludedSlugs)) {
            $query->where(['slug NOT IN' => $excludedSlugs]);
        }

        return $query;
    }

    /**
     * Returns the slugs of the resource types to leave out: the TOTP resource types, and the passkey resource type
     * when the passkey resource types are disabled.
     *
     * @return array<string>
     */
    protected function getExcludedSlugs(): array
    {
        $excludedSlugs = [
            ResourceType::SLUG_STANDALONE_TOTP,
            ResourceType::SLUG_PASSWORD_DESCRIPTION_TOTP,
        ];
        if (!$this->isFeaturePluginEnabled('PasskeyResourceTypes', true)) {
            $excludedSlugs[] = ResourceType::SLUG_V5_PASSKEY;
        }

        return $excludedSlugs;
    }

    /**
     * Get a resource type by Id
     *
     * @param string $id uuid
     * @throws \Cake\Datasource\Exception\RecordNotFoundException if resource type is not present
     * @return \Cake\Datasource\EntityInterface|array
     */
    public function get(string $id): array|EntityInterface
    {
        return $this->find()
            ->where(['id' => $id])
            ->firstOrFail();
    }

    /**
     * @inheritDoc
     */
    public function filter(SelectQuery $query, array $options): void
    {
        $isDeleted = (bool)($options['filter']['is-deleted'] ?? false);
        if ($isDeleted) {
            $query->find('deleted');
        } else {
            $query->find('notDeleted');
        }
    }

    /**
     * @inheritDoc
     */
    public function contain(SelectQuery $query, array $options): void
    {
        if (isset($options['contain']['resources_count'])) {
            $containResourcesCount = (bool)$options['contain']['resources_count'];
            if ($containResourcesCount) {
                $query
                    ->leftJoinWith('Resources', function (SelectQuery $q) {
                        return $q->where(['Resources.deleted' => false]);
                    })
                    ->selectAlso([
                        'resources_count' => new IdentifierExpression('COUNT(Resources.id)'),
                    ])
                    ->groupBy($query->getRepository()->aliasField('id'));
                $query->getSelectTypeMap()->addDefaults(['resources_count' => 'integer']);
            }
        }
    }
}
