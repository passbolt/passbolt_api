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

namespace App\Service\Healthcheck\Application;

use App\Middleware\HttpProxyMiddleware;
use App\Service\Healthcheck\HealthcheckCliInterface;
use App\Service\Healthcheck\HealthcheckServiceCollector;
use App\Service\Healthcheck\HealthcheckServiceInterface;
use Cake\Core\Configure;

class TrustedProxiesDefinedApplicationHealthcheck implements HealthcheckServiceInterface, HealthcheckCliInterface
{
    /**
     * Status of this health check if it is passed or failed.
     *
     * @var bool
     */
    private bool $status = false;

    /**
     * @inheritDoc
     */
    public function check(): HealthcheckServiceInterface
    {
        $configSecurityProxiesActive = Configure::read(HttpProxyMiddleware::PASSBOLT_SECURITY_PROXIES_ACTIVE_CONFIG_NAME); // phpcs:ignore
        if (!$configSecurityProxiesActive) {
            $this->status = true;

            return $this;
        }

        $trustedProxiesSet = (new HttpProxyMiddleware())->getTrustedProxies();
        if (!empty($trustedProxiesSet)) {
            $this->status = true;

            return $this;
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function domain(): string
    {
        return HealthcheckServiceCollector::DOMAIN_APPLICATION;
    }

    /**
     * @inheritDoc
     */
    public function isPassed(): bool
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function level(): string
    {
        return HealthcheckServiceCollector::LEVEL_WARNING;
    }

    /**
     * @inheritDoc
     */
    public function getSuccessMessage(): string
    {
        return __('Proxy support is disabled or trusted proxies are set.');
    }

    /**
     * @inheritDoc
     */
    public function getFailureMessage(): string
    {
        return __(
            'Proxy support is enabled but no valid trusted proxies are set. '
            . 'The client IP is REMOTE_ADDR (load balancer IP) '
            . 'instead of the X-Forwarded-For header IP (user real IP).',
        );
    }

    /**
     * @inheritDoc
     */
    public function getHelpMessage(): array|string|null
    {
        return __(
            'Set the IP addresses of your proxies in passbolt.security.proxies.trustedProxies in {0} '
            . 'or in the PASSBOLT_SECURITY_PROXIES_TRUSTED_PROXIES environment variable.',
            CONFIG . 'passbolt.php',
        );
    }

    /**
     * CLI Option for this check.
     *
     * @return string
     */
    public function cliOption(): string
    {
        return HealthcheckServiceCollector::DOMAIN_APPLICATION;
    }

    /**
     * @inheritDoc
     */
    public function getLegacyArrayKey(): string
    {
        return 'trustedProxiesDefined';
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return 'trusted-proxies-defined';
    }
}
