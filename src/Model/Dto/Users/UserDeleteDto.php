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
namespace App\Model\Dto\Users;

use App\Model\Entity\User;

readonly class UserDeleteDto
{
    /**
     * @param \App\Model\Entity\User $user
     * @param array|null $owners
     * @param array|null $managers
     */
    public function __construct(
        private User $user,
        private ?array $owners,
        private ?array $managers,
    ) {
    }

    /**
     * @return \App\Model\Entity\User
     */
    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * @return array|null
     */
    public function getOwners(): ?array
    {
        return $this->owners;
    }

    /**
     * @return array|null
     */
    public function getManagers(): ?array
    {
        return $this->managers;
    }
}
