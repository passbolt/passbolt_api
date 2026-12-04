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
namespace Passbolt\PasskeyResourceTypes;

use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Core\PluginApplicationInterface;
use Passbolt\PasskeyResourceTypes\Service\PasskeyVerificationSettingsPostService;
use Passbolt\ResourceTypes\Model\Entity\ResourceType;
use Passbolt\ResourceTypes\Service\ResourceTypesFinderInterface;

class PasskeyResourceTypesPlugin extends BasePlugin
{
    public const PASSKEY_VERIFICATION_PROPERTY = 'passkey_verification';
    public const PASSKEY_VERIFICATION_STRICT = 'strict';
    public const PASSKEY_VERIFICATION_NON_STRICT = 'non_strict';
    public const PASSKEY_VERIFICATION_PREFERENCES = [
        self::PASSKEY_VERIFICATION_STRICT,
        self::PASSKEY_VERIFICATION_NON_STRICT,
    ];

    /**
     * @inheritDoc
     */
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        $policy = Configure::read(PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICY_CONFIG_KEY);
        if (!in_array($policy, PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICIES, true)) {
            Configure::write(
                PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICY_CONFIG_KEY,
                PasskeyVerificationSettingsPostService::USER_VERIFICATION_POLICY_STRICT,
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function services(ContainerInterface $container): void
    {
        if ($container->has(ResourceTypesFinderInterface::class)) {
            $container
                ->extend(ResourceTypesFinderInterface::class)
                ->addMethodCall('includeSlug', [ResourceType::SLUG_V5_PASSKEY]);
        }
    }
}
