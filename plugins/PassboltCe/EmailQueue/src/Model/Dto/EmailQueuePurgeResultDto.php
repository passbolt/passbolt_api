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

class EmailQueuePurgeResultDto
{
    /**
     * @param int $deletedCount emails deleted
     * @param bool $hasRemaining true if the limit was reached and emails are still eligible for deletion
     */
    public function __construct(
        public readonly int $deletedCount,
        public readonly bool $hasRemaining,
    ) {
    }
}
