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
namespace App\Test\TestCase\Model\Dto;

use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\AuthenticationToken;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Lib\AppTestCase;
use Cake\I18n\DateTime;
use Cake\Utility\Text;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(RegistrationOriginDto::class)]
class RegistrationOriginDtoTest extends AppTestCase
{
    public function testRegistrationOriginDto_CreateFromRegisterToken_ReadsTokenData(): void
    {
        $adminId = Text::uuid();
        $created = DateTime::parse('2026-11-01 10:00:00');
        $token = AuthenticationTokenFactory::make([
            'type' => AuthenticationToken::TYPE_REGISTER,
            'created' => $created,
            'data' => json_encode([
                RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_MANUAL,
                RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY => $adminId,
            ]),
        ])->getEntity();

        $registrationOrigin = RegistrationOriginDto::createFromRegisterToken($token);

        $this->assertSame(RegistrationOriginDto::SOURCE_MANUAL, $registrationOrigin->source);
        $this->assertSame($adminId, $registrationOrigin->invitedBy);
        $this->assertEquals($created, $registrationOrigin->invitedAt);
    }

    public function testRegistrationOriginDto_CreateFromRegisterToken_TokenWithoutData(): void
    {
        $token = AuthenticationTokenFactory::make([
            'type' => AuthenticationToken::TYPE_REGISTER,
            'data' => null,
        ])->getEntity();

        $registrationOrigin = RegistrationOriginDto::createFromRegisterToken($token);

        $this->assertNull($registrationOrigin->source);
        $this->assertNull($registrationOrigin->invitedBy);
    }

    public function testRegistrationOriginDto_CreateFromRegisterToken_UnexpectedSourceIsNull(): void
    {
        $token = AuthenticationTokenFactory::make([
            'type' => AuthenticationToken::TYPE_REGISTER,
            'data' => json_encode([
                RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => ['not-a-string'],
                RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY => 42,
            ]),
        ])->getEntity();

        $registrationOrigin = RegistrationOriginDto::createFromRegisterToken($token);

        $this->assertNull($registrationOrigin->source);
        $this->assertNull($registrationOrigin->invitedBy);
    }

    public function testRegistrationOriginDto_CreateFromRegisterToken_Error_NotARegisterToken(): void
    {
        $token = AuthenticationTokenFactory::make([
            'type' => AuthenticationToken::TYPE_RECOVER,
            'data' => json_encode([
                RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_MANUAL,
            ]),
        ])->getEntity();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A register token is expected.');

        RegistrationOriginDto::createFromRegisterToken($token);
    }

    public function testRegistrationOriginDto_BuildTokenData_WithInvitedBy(): void
    {
        $adminId = Text::uuid();

        $tokenData = RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_MANUAL, $adminId);

        $this->assertSame([
            RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_MANUAL,
            RegistrationOriginDto::TOKEN_DATA_INVITED_BY_KEY => $adminId,
        ], $tokenData);
    }

    public function testRegistrationOriginDto_BuildTokenData_WithoutInvitedBy(): void
    {
        $tokenData = RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_SCIM);

        $this->assertSame([RegistrationOriginDto::TOKEN_DATA_SOURCE_KEY => RegistrationOriginDto::SOURCE_SCIM], $tokenData);
    }

    public function testRegistrationOriginDto_BuildTokenData_Error_InvalidSource(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The registration source is not valid.');

        RegistrationOriginDto::buildTokenData('not-a-source');
    }

    public function testRegistrationOriginDto_ToTokenData_WithSource(): void
    {
        $adminId = Text::uuid();
        $registrationOrigin = new RegistrationOriginDto(RegistrationOriginDto::SOURCE_MANUAL, $adminId, DateTime::now());

        $this->assertSame(
            RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_MANUAL, $adminId),
            $registrationOrigin->toTokenData(),
        );
    }

    public function testRegistrationOriginDto_ToTokenData_WithoutSource(): void
    {
        $registrationOrigin = new RegistrationOriginDto(null, Text::uuid(), DateTime::now());

        $this->assertSame([], $registrationOrigin->toTokenData());
    }
}
