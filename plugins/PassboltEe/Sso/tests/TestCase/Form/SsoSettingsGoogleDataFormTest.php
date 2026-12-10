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

namespace Passbolt\Sso\Test\TestCase\Form;

use App\Test\Lib\Model\FormatValidationTrait;
use App\Utility\UuidFactory;
use Cake\Event\EventDispatcherTrait;
use Passbolt\Sso\Form\SsoSettingsGoogleDataForm;
use Passbolt\Sso\Test\Lib\SsoTestCase;

class SsoSettingsGoogleDataFormTest extends SsoTestCase
{
    use EventDispatcherTrait;
    use FormatValidationTrait;

    protected function getDummy(): array
    {
        $data = [
            'client_id' => UuidFactory::uuid(),
            'client_secret' => UuidFactory::uuid(),
        ];

        return [
            'provider' => 'google',
            'data' => $data,
        ];
    }

    public function testSsoSettingsGoogleDataForm_ValidateClientId(): void
    {
        $testCases = [
            'requirePresence' => self::getRequirePresenceTestCases(),
            'notEmpty' => self::getNotEmptyTestCases(),
            'maxLength' => self::getMaxLengthTestCases(256),
        ];
        $this->assertFormFieldFormatValidation(SsoSettingsGoogleDataForm::class, 'data.client_id', $this->getDummy(), $testCases);
    }

    public function testSsoSettingsGoogleDataForm_ValidateClientSecret(): void
    {
        $testCases = [
            'requirePresence' => self::getRequirePresenceTestCases(),
            'notEmpty' => self::getNotEmptyTestCases(),
            'ascii' => self::getAsciiTestCases(),
            'maxLength' => self::getMaxLengthTestCases(256),
        ];

        $this->assertFormFieldFormatValidation(SsoSettingsGoogleDataForm::class, 'data.client_secret', $this->getDummy(), $testCases);
    }
}
