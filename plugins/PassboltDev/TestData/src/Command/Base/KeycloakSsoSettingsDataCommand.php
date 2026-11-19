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
namespace Passbolt\TestData\Command\Base;

use App\Service\OpenPGP\OpenPGPCommonServerOperationsTrait;
use App\Utility\OpenPGP\OpenPGPBackendFactory;
use App\Utility\UuidFactory;
use Cake\Routing\Router;
use Passbolt\Sso\Model\Entity\SsoSetting;
use Passbolt\TestData\Lib\DataCommand;

/**
 * DEV ONLY. The setting is seeded as active, skipping the dry-run proof required by the UI.
 */
class KeycloakSsoSettingsDataCommand extends DataCommand
{
    use OpenPGPCommonServerOperationsTrait;

    public const KEYCLOAK_PORT = 8443;
    public const KEYCLOAK_REALM = 'passbolt';
    public const KEYCLOAK_CLIENT_ID = 'passbolt-client';
    public const KEYCLOAK_CLIENT_SECRET = 'passbolt-dev-only-client-secret';

    protected bool $_truncate = false;
    public string $entityName = 'Passbolt/Sso.SsoSettings';

    /**
     * Get the active OpenID SSO setting matching the ddev Keycloak server
     *
     * @return array
     */
    public function getData(): array
    {
        $settings[] = [
            'id' => UuidFactory::uuid('sso_setting.id.keycloak'),
            'provider' => SsoSetting::PROVIDER_OAUTH2,
            'status' => SsoSetting::STATUS_ACTIVE,
            'data' => $this->encrypt(json_encode($this->getSettings(), JSON_THROW_ON_ERROR)),
            'created_by' => UuidFactory::uuid('user.id.admin'),
            'modified_by' => UuidFactory::uuid('user.id.admin'),
        ];

        return $settings;
    }

    /**
     * Remove any existing SSO setting, as there is a single active setting per organization.
     *
     * @return void
     */
    public function beforeDataExecute(): void
    {
        $this->fetchTable('Passbolt/Sso.SsoSettings')->deleteAll([]);
    }

    /**
     * @return array
     */
    private function getSettings(): array
    {
        $host = parse_url(Router::fullBaseUrl(), PHP_URL_HOST);

        return [
            'url' => sprintf('https://%s:%d/realms/%s', $host, self::KEYCLOAK_PORT, self::KEYCLOAK_REALM),
            'client_id' => self::KEYCLOAK_CLIENT_ID,
            'client_secret' => self::KEYCLOAK_CLIENT_SECRET,
            'openid_configuration_path' => '/.well-known/openid-configuration',
            'scope' => 'openid email profile',
        ];
    }

    /**
     * Sign and encrypt for the server OpenPGP key, as SsoSettingsGetService decrypts the data on read.
     *
     * @param string $data The message to encrypt
     * @return string
     */
    private function encrypt(string $data): string
    {
        $gpg = OpenPGPBackendFactory::get();
        $this->setEncryptKeyWithServerKey($gpg);
        $this->setSignKeyWithServerKey($gpg);

        return $gpg->encrypt($data, true);
    }
}
