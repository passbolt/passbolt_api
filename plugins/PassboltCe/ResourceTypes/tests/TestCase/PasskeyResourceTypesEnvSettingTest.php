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
 * @since         5.18.0
 */
namespace Passbolt\ResourceTypes\Test\TestCase;

use App\Utility\Application\FeaturePluginAwareTrait;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;

class PasskeyResourceTypesEnvSettingTest extends TestCase
{
    use FeaturePluginAwareTrait;

    private const ENV_VARIABLE = 'PASSBOLT_PLUGINS_PASSKEY_RESOURCE_TYPES_ENABLED';

    public function setUp(): void
    {
        parent::setUp();
        Configure::clear();
    }

    public function tearDown(): void
    {
        putenv(self::ENV_VARIABLE);
        parent::tearDown();
    }

    public function testPasskeyResourceTypesEnvSetting_EnabledByDefault()
    {
        putenv(self::ENV_VARIABLE);
        Configure::load('default');
        $this->assertTrue(Configure::read('passbolt.plugins.passkeyResourceTypes.enabled'));
    }

    /**
     * @dataProvider data
     */
    public function testPasskeyResourceTypesEnvSetting($envValue, $expectedResult)
    {
        putenv(self::ENV_VARIABLE . "=$envValue");
        Configure::load('default');
        $this->assertSame($expectedResult, $this->isFeaturePluginEnabled('PasskeyResourceTypes'));
    }

    public static function data(): array
    {
        return [
            ['1', true],
            ['true', true],
            ['0', false],
            ['false', false],
        ];
    }
}
