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
namespace App\Test\TestCase\Service\Healthcheck\Application;

use App\Middleware\HttpProxyMiddleware;
use App\Service\Healthcheck\Application\TrustedProxiesDefinedApplicationHealthcheck;
use App\Service\Healthcheck\HealthcheckServiceCollector;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;

/**
 * @covers \App\Service\Healthcheck\Application\TrustedProxiesDefinedApplicationHealthcheck
 */
class TrustedProxiesDefinedApplicationHealthcheckTest extends TestCase
{
    private TrustedProxiesDefinedApplicationHealthcheck $sut;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->sut = new TrustedProxiesDefinedApplicationHealthcheck();
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        unset($this->sut);

        parent::tearDown();
    }

    public static function trustedProxiesConfigurationProvider(): array
    {
        return [
            'proxies inactive, no list' => [false, '', true],
            'proxies inactive, valid list' => [false, '10.0.0.1', true],
            'proxies active, valid string list' => [true, '10.0.0.1, 10.0.0.2', true],
            'proxies active, valid array list' => [true, ['10.0.0.1'], true],
            'proxies active, empty list' => [true, '', false],
            'proxies active, null list' => [true, null, false],
            'proxies active, invalid list' => [true, 'foo-bar,bar-baz', false],
            'proxies active, invalid array content' => [true, [null], false],
        ];
    }

    /**
     * @dataProvider trustedProxiesConfigurationProvider
     * @param bool $active Proxies active configuration.
     * @param mixed $trustedProxies Trusted proxies configuration.
     * @param bool $expected Expected healthcheck status.
     * @return void
     */
    public function testTrustedProxiesDefinedApplicationHealthcheck(bool $active, mixed $trustedProxies, bool $expected): void
    {
        Configure::write(HttpProxyMiddleware::PASSBOLT_SECURITY_PROXIES_ACTIVE_CONFIG_NAME, $active);
        Configure::write(HttpProxyMiddleware::PASSBOLT_SECURITY_PROXIES_TRUSTED_PROXIES_CONFIG_NAME, $trustedProxies);

        $this->sut->check();

        $this->assertSame($expected, $this->sut->isPassed());
        $this->assertSame(HealthcheckServiceCollector::DOMAIN_APPLICATION, $this->sut->domain());
        $this->assertSame(HealthcheckServiceCollector::LEVEL_WARNING, $this->sut->level());
        $this->assertSame('trusted-proxies-defined', $this->sut->getKey());
        $this->assertSame('trustedProxiesDefined', $this->sut->getLegacyArrayKey());
    }
}
