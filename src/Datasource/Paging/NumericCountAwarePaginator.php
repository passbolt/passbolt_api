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
 * @since         4.5.0
 */
namespace App\Datasource\Paging;

use Cake\Datasource\Paging\NumericPaginator;
use Cake\Datasource\QueryInterface;

/**
 * This class is used to handle automatic model data pagination.
 */
class NumericCountAwarePaginator extends NumericPaginator
{
    public const IS_COUNTING = 'isCounting';

    /**
     * @inheritDoc
     */
    protected function getCount(QueryInterface $query, array $data): ?int
    {
        $itemsCount = $this->pagingParams['count'] ?? null;
        $isFirstPageHoldingAllItems = $this->isFirstPageHoldingAllItems($data, $itemsCount);
        // Don't perform extra COUNT(*) query when first page is not full (i.e. there are no other pages, so items are the total)
        if ($isFirstPageHoldingAllItems) {
            return $itemsCount;
        }
        $query->applyOptions([self::IS_COUNTING => true]);

        return parent::getCount($query, $data);
    }

    /**
     * @param array $data Paginator data.
     * @param int $itemsCount Items on the current page.
     * @return bool
     */
    private function isFirstPageHoldingAllItems(array $data, int $itemsCount): bool
    {
        $page = $data['options']['page'] ?? null;
        $limit = $data['options']['limit'] ?? null;

        return $page === 1 && is_int($limit) && $itemsCount < $limit;
    }
}
