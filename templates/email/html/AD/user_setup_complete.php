<?php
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
 * @since         2.13.0
 * @see           AdminUserSetupCompleteEmailRedactor
 */

use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\User;
use App\Utility\Purifier;
use App\View\Helper\AvatarHelper;
use Cake\Routing\Router;

if (PHP_SAPI === 'cli') {
    Router::fullBaseUrl($body['fullBaseUrl']);
}
/** @var User $user */
$user = $body['user'];
/** @var User $user */
$admin = $body['admin'];
/** @var User|null $invitedBy */
$invitedBy = $body['invitedBy'] ?? null;
/** @var string|null $invitedWhen */
$invitedWhen = $body['invitedWhen'] ?? null;
/** @var bool $invitedByYou */
$invitedByYou = $body['invitedByYou'];
/** @var string|null $registrationSource */
$registrationSource = $body['registrationSource'] ?? null;
/** @var bool $missingMetadataKey */
$missingMetadataKey = $body['missingMetadataKey'];

echo $this->element('Email/module/avatar', [
    'url' => AvatarHelper::getAvatarUrl(),
    'text' => $this->element('Email/module/avatar_text', [
        'user' => $user,
        'datetime' => $user['modified'],
        'text' => __(
            '{0} just activated their account on passbolt!',
            Purifier::clean($user['profile']['first_name']),
        )
    ])
]);

$text = ' ' . __('The user is now active on passbolt and you can share passwords with them.');
$text .= ' ';
if ($registrationSource === RegistrationOriginDto::SOURCE_DIRECTORY_SYNC) {
    $text .= __('This user was invited by the users directory synchronization (LDAP).');
} else if ($registrationSource === RegistrationOriginDto::SOURCE_SCIM) {
    $text .= __('This user was invited by SCIM provisioning.');
} else if ($registrationSource === RegistrationOriginDto::SOURCE_CLI) {
    $text .= __('This user was invited from the command line.');
} else if ($registrationSource === RegistrationOriginDto::SOURCE_SELF_REGISTRATION) {
    $text .= __('This user signed up themselves, since the public registration is enabled.');
} else if ($invitedByYou) {
    $text .= __('This user was invited by you {0}.', $invitedWhen);
} else if (isset($invitedBy) && $user['username'] !== $invitedBy['username']) {
    $text .= __('This user was invited by {0} {1}.', Purifier::clean($invitedBy['profile']['first_name']), $invitedWhen);
}
$text .= '<br/>';

if (isset($missingMetadataKey) && $missingMetadataKey) {
    $text .= __('This user is missing the encryption key for the shared resource metadata. Please log in and go the user workspace and share the key with them manually.');
}

echo $this->element('Email/module/text', [
    'text' => $text
]);

echo $this->element('Email/module/button', [
    'url' => Router::url("/app/users", true),
    'text' => __('View users'),
]);
