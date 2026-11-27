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
 * @since         4.0.0
 */
namespace Passbolt\TotpResourceTypes\Service;

use Passbolt\ResourceTypes\Model\Entity\ResourceType;
use Passbolt\ResourceTypes\Service\ResourceTypesFinderService;

class TotpResourceTypesFinderService extends ResourceTypesFinderService
{
    /**
     * Returns the slugs of the resource types to leave out, the TOTP resource types being available.
     *
     * @return array<string>
     */
    protected function getExcludedSlugs(): array
    {
        return array_values(array_diff(parent::getExcludedSlugs(), [
            ResourceType::SLUG_STANDALONE_TOTP,
            ResourceType::SLUG_PASSWORD_DESCRIPTION_TOTP,
        ]));
    }
}
