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

namespace Passbolt\TestData\Command;

use App\Command\PassboltCommand;
use App\Model\Entity\Role;
use App\Model\Validation\EmailValidationRule;
use App\Utility\UserAccessControl;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Routing\Router;
use Passbolt\Edition\Model\Dto\EditionDto;
use Passbolt\Sso\Model\Dto\SsoSettingsOAuth2DataDto;
use Passbolt\Sso\Model\Entity\SsoSetting;
use Passbolt\Sso\Service\SsoSettings\SsoSettingsDeleteService;
use Passbolt\Sso\Service\SsoSettings\SsoSettingsGetService;
use Passbolt\Sso\Service\SsoSettings\SsoSettingsSetService;

/**
 * DEV ONLY. Create and activate the SSO settings pointing to the local Keycloak (.ddev/docker-compose.keycloak.yaml).
 * The activation skips the dry-run proof required by the UI, never use it outside of a local environment.
 */
class KeycloakSsoSettingsCommand extends PassboltCommand
{
    public const KEYCLOAK_PORT = 8443;
    public const KEYCLOAK_REALM = 'passbolt';
    public const KEYCLOAK_CLIENT_ID = 'passbolt-client';
    public const KEYCLOAK_CLIENT_SECRET = 'passbolt-dev-only-client-secret';

    /**
     * @inheritDoc
     */
    public static function getCommandDescription(): string
    {
        return __('DEV ONLY. Create and activate the SSO settings for the local Keycloak.');
    }

    /**
     * @inheritDoc
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->addOption('username', [
                'short' => 'u',
                'default' => 'admin@passbolt.com',
                'help' => __('Email of the admin user creating the SSO settings.'),
            ])
            ->addOption('force', [
                'short' => 'f',
                'boolean' => true,
                'default' => false,
                'help' => __('Replace the active SSO settings when they are not the local Keycloak ones.'),
            ]);
    }

    /**
     * @inheritDoc
     */
    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        parent::execute($args, $io);

        if (Configure::read('passbolt.edition') !== EditionDto::EDITION_PRO) {
            $io->error(__('SSO is a PRO feature, the instance runs the CE edition.'));
            $this->abort();
        }
        if (!Configure::read('passbolt.plugins.sso.enabled')) {
            $io->error(__('The SSO plugin is disabled.'));
            $this->abort();
        }

        $uac = $this->resolveAdminAccessControl($args, $io);
        $data = [
            'url' => $this->getKeycloakRealmUrl(),
            'openid_configuration_path' => '/.well-known/openid-configuration',
            'scope' => 'openid email profile',
            'client_id' => self::KEYCLOAK_CLIENT_ID,
            'client_secret' => self::KEYCLOAK_CLIENT_SECRET,
        ];

        $activeSettingsStatus = $this->getActiveSettingsStatus($data);
        if ($activeSettingsStatus === 'keycloak') {
            $io->success(__('The SSO settings for the local Keycloak are already active.'));

            return $this->successCode();
        }
        if ($activeSettingsStatus === 'other' && !$args->getOption('force')) {
            $io->warning(__('Other SSO settings are active, they were kept. Use --force to replace them.'));

            return $this->successCode();
        }

        $ssoSettingsDto = (new SsoSettingsSetService())->create($uac, [
            'provider' => SsoSetting::PROVIDER_OAUTH2,
            'data' => $data,
        ]);

        /** @var \Passbolt\Sso\Model\Table\SsoSettingsTable $ssoSettingsTable */
        $ssoSettingsTable = $this->fetchTable('Passbolt/Sso.SsoSettings');
        /** @var \Passbolt\Sso\Model\Entity\SsoSetting $ssoSetting */
        $ssoSetting = $ssoSettingsTable->get($ssoSettingsDto->id);
        $ssoSetting->status = SsoSetting::STATUS_ACTIVE;
        $ssoSetting->modified_by = $uac->getId();
        $ssoSettingsTable->saveOrFail($ssoSetting);
        (new SsoSettingsDeleteService())->deleteAllBut($ssoSetting->id);

        $io->success(__('The SSO settings for the local Keycloak ({0}) are active.', $data['url']));

        return $this->successCode();
    }

    /**
     * Resolve --username to an active admin user access control. Aborts if no active admin matches.
     *
     * @param \Cake\Console\Arguments $args CLI args.
     * @param \Cake\Console\ConsoleIo $io Console IO.
     * @return \App\Utility\UserAccessControl
     */
    private function resolveAdminAccessControl(Arguments $args, ConsoleIo $io): UserAccessControl
    {
        $username = (string)$args->getOption('username');
        if (!EmailValidationRule::check($username)) {
            $io->error(__('The username should be a valid email.'));
            $this->abort();
        }

        /** @var \App\Model\Table\UsersTable $usersTable */
        $usersTable = $this->fetchTable('Users');
        /** @var \App\Model\Entity\User|null $user */
        $user = $usersTable->findByUsernameCaseAware($username)
            ->find('activeNotDeletedContainRole')
            ->find('notDisabled')
            ->where(['Roles.name' => Role::ADMIN])
            ->first();

        if ($user === null) {
            $io->error(__('No active admin found with the username {0}. Is the seed data loaded?', $username));
            $this->abort();
        }

        return new UserAccessControl($user->role->name, $user->id, $user->username);
    }

    /**
     * Keycloak realm URL, on the same host as passbolt.
     *
     * @return string
     */
    private function getKeycloakRealmUrl(): string
    {
        $host = parse_url(Router::fullBaseUrl(), PHP_URL_HOST);

        return sprintf('https://%s:%d/realms/%s', $host, self::KEYCLOAK_PORT, self::KEYCLOAK_REALM);
    }

    /**
     * Compare the active SSO settings, if any, with the local Keycloak ones.
     *
     * @param array $data Local Keycloak SSO settings data.
     * @return string `none` when no settings are active, `keycloak` when the local Keycloak ones are, `other` otherwise.
     */
    private function getActiveSettingsStatus(array $data): string
    {
        try {
            $activeSettings = (new SsoSettingsGetService())->getActiveOrFail(true);
        } catch (RecordNotFoundException $exception) {
            return 'none';
        } catch (InternalErrorException $exception) {
            // Active settings that can't be decrypted are not the local Keycloak ones
            return 'other';
        }

        $activeData = $activeSettings->getData();
        if (
            $activeSettings->getProvider() === SsoSetting::PROVIDER_OAUTH2
            && $activeData instanceof SsoSettingsOAuth2DataDto
            && $activeData->url === $data['url']
            && $activeData->client_id === $data['client_id']
        ) {
            return 'keycloak';
        }

        return 'other';
    }
}
