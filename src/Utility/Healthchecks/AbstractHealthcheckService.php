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
 * @since         2.13.0
 */
namespace App\Utility\Healthchecks;

use Cake\ORM\Query\SelectQuery;
use Closure;
use InvalidArgumentException;

abstract class AbstractHealthcheckService
{
    /**
     * @var string $serviceName
     */
    protected string $serviceName;

    /**
     * @var string|null $serviceCategory
     */
    protected ?string $serviceCategory = null;

    /**
     * @var int $batchSize number of records loaded per query by processInBatches()
     */
    protected int $batchSize = 500;

    /**
    /**
     *
     * @var array of Healthchecks
     */
    protected array $checks;

    /**
     * Health check service constructor
     *
     * @param string $serviceName name
     * @param string|null $serviceCategory serviceCategory
     */
    public function __construct(string $serviceName, ?string $serviceCategory = null)
    {
        $this->serviceName = $serviceName;
        if ($serviceCategory !== null) {
            $this->serviceCategory = $serviceCategory;
        }
        $this->checks = [];
    }

    /**
     * @param string $checkName health check name
     * @param bool|null $success optional
     * @return \App\Utility\Healthchecks\Healthcheck
     */
    protected function healthcheckFactory(string $checkName, ?bool $success = null): Healthcheck
    {
        return new Healthcheck($checkName, $this->serviceName, $success);
    }

    /**
     * @return array of Healthchecks
     */
    abstract public function check(): array;

    // =======================================================
    // GETTERS
    // =======================================================

    /**
     * @return array<array>
     */
    protected function getHealthchecks(): array
    {
        if ($this->serviceCategory !== null) {
            return [$this->serviceCategory => $this->checks];
        }

        return $this->checks;
    }

    /**
     * @return string name
     */
    public function getServiceName(): string
    {
        return $this->serviceName;
    }

    /**
     * @return string|null serviceCategory
     */
    public function getServiceCategory(): ?string
    {
        return $this->serviceCategory;
    }

    // =======================================================
    // SETTERS
    // =======================================================

    /**
     * @param string $serviceName name
     * @return static
     */
    public function setServiceName(string $serviceName): AbstractHealthcheckService
    {
        $this->serviceName = $serviceName;

        return $this;
    }

    /**
     * @param string $serviceCategory serviceCategory
     * @return static
     */
    public function setCategory(string $serviceCategory): AbstractHealthcheckService
    {
        $this->serviceCategory = $serviceCategory;

        return $this;
    }

    /**
     * @param int $batchSize number of records loaded per query by processInBatches()
     * @return static
     * @throws \InvalidArgumentException if the batch size is lower than 1
     */
    public function setBatchSize(int $batchSize): AbstractHealthcheckService
    {
        if ($batchSize < 1) {
            throw new InvalidArgumentException(__('The batch size should be greater than 0.'));
        }
        $this->batchSize = $batchSize;

        return $this;
    }

    /**
     * Keyset pagination to batch health check queries, the query must return one row per record
     *
     * @param \Cake\ORM\Query\SelectQuery $query query to paginate
     * @param \Closure $callback called with each record
     * @return void
     * @throws \InvalidArgumentException if the query has an order, limit, offset or group clause
     */
    protected function processInBatches(SelectQuery $query, Closure $callback): void
    {
        foreach (['order', 'limit', 'offset', 'group'] as $clause) {
            if (!empty($query->clause($clause))) {
                throw new InvalidArgumentException(
                    __('The query to process in batches should not have an {0} clause.', $clause),
                );
            }
        }

        $lastId = null;
        $idAlias = $query->getRepository()->aliasField('id');

        do {
            $paginatedQuery = (clone $query)
                ->orderByAsc($idAlias)
                ->limit($this->batchSize);

            if ($lastId !== null) {
                $paginatedQuery->where([$idAlias . ' >' => $lastId]);
            }

            $results = $paginatedQuery->all();
            foreach ($results as $record) {
                $callback($record);
                $lastId = $record->get('id');
            }
            $count = count($results);
        } while ($count === $this->batchSize);
    }
}
