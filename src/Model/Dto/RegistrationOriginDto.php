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
namespace App\Model\Dto;

use App\Model\Entity\AuthenticationToken;
use Cake\I18n\DateTime;
use InvalidArgumentException;

class RegistrationOriginDto
{
    public const TOKEN_DATA_SOURCE_KEY = 'registration_source';
    public const TOKEN_DATA_INVITED_BY_KEY = 'invited_by';
    public const SOURCE_DIRECTORY_SYNC = 'directory_sync';
    public const SOURCE_SCIM = 'scim';
    public const SOURCE_CLI = 'cli';
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_SELF_REGISTRATION = 'self_registration';
    public const SOURCES = [
        self::SOURCE_DIRECTORY_SYNC,
        self::SOURCE_SCIM,
        self::SOURCE_CLI,
        self::SOURCE_MANUAL,
        self::SOURCE_SELF_REGISTRATION,
    ];

    /**
     * @param string|null $source self::SOURCE_*, null for tokens created before it was stored
     * @param string|null $invitedBy uuid of the admin who invited the user or re-sent the invite
     * @param \Cake\I18n\DateTime $invitedAt creation date of the register token, re-sent invites included
     */
    public function __construct(
        public readonly ?string $source,
        public readonly ?string $invitedBy,
        public readonly DateTime $invitedAt,
    ) {
    }

    /**
     * @param string $source self::SOURCE_*
     * @param string|null $invitedBy uuid of the admin who invited the user or re-sent the invite
     * @return array register token data
     * @throws \InvalidArgumentException if the source is not one of self::SOURCES
     */
    public static function buildTokenData(string $source, ?string $invitedBy = null): array
    {
        if (!in_array($source, self::SOURCES, true)) {
            throw new InvalidArgumentException(__('The registration source is not valid.'));
        }

        $tokenData = [self::TOKEN_DATA_SOURCE_KEY => $source];
        if (isset($invitedBy)) {
            $tokenData[self::TOKEN_DATA_INVITED_BY_KEY] = $invitedBy;
        }

        return $tokenData;
    }

    /**
     * @return array register token data, empty array if the source is not set
     */
    public function toTokenData(): array
    {
        if (!isset($this->source)) {
            return [];
        }

        return self::buildTokenData($this->source, $this->invitedBy);
    }

    /**
     * @param \App\Model\Entity\AuthenticationToken $registerToken register token
     * @return self
     * @throws \InvalidArgumentException if the token is not a register token
     */
    public static function createFromRegisterToken(AuthenticationToken $registerToken): self
    {
        if ($registerToken->type !== AuthenticationToken::TYPE_REGISTER) {
            throw new InvalidArgumentException(__('A register token is expected.'));
        }

        $data = $registerToken->getJsonDecodedData();
        $source = $data[self::TOKEN_DATA_SOURCE_KEY] ?? null;
        if (!in_array($source, self::SOURCES, true)) {
            $source = null;
        }
        $invitedBy = $data[self::TOKEN_DATA_INVITED_BY_KEY] ?? null;

        return new self(
            $source,
            is_string($invitedBy) ? $invitedBy : null,
            $registerToken->created,
        );
    }
}
