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
namespace Passbolt\PasskeyResourceTypes\Controller;

use App\Controller\AppController;
use Passbolt\PasskeyResourceTypes\Service\PasskeyVerificationSettingsPostService;

class PasskeyVerificationSettingsPostController extends AppController
{
    /**
     * @return void
     */
    public function post(): void
    {
        $this->assertJson();

        $setting = (new PasskeyVerificationSettingsPostService())->save(
            $this->User->id(),
            $this->getRequest()->getData('value'),
        );
        $this->success(__('The operation was successful.'), $setting);
    }
}
