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
namespace EmailQueue\Model\Dto;

class EmailQueuePurgePreviewDto
{
    /**
     * @param int $deletedCount emails that would be deleted
     * @param int $remainingCount emails that would remain eligible for deletion
     * @param int $notPurgeableCount emails not eligible for deletion
     */
    public function __construct(
        public readonly int $deletedCount,
        public readonly int $remainingCount,
        public readonly int $notPurgeableCount,
    ) {
    }
}
