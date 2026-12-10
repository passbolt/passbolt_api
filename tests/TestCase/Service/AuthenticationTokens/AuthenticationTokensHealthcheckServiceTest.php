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
namespace App\Test\TestCase\Service\AuthenticationTokens;

use App\Model\Entity\AuthenticationToken;
use App\Service\AuthenticationTokens\AuthenticationTokensHealthcheckService;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Lib\AppTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AuthenticationTokensHealthcheckService::class)]
class AuthenticationTokensHealthcheckServiceTest extends AppTestCase
{
    public function testAuthenticationTokensHealthcheckService_Check_SkipsNotAllowedTypesAcrossBatches(): void
    {
        $allowedTokens = AuthenticationTokenFactory::make(3)->type(AuthenticationToken::TYPE_LOGIN)->persist();
        $notAllowedTokens = AuthenticationTokenFactory::make(3)->type('not_allowed')->persist();

        $result = (new AuthenticationTokensHealthcheckService())->setBatchSize(2)->check();

        $checks = $result[AuthenticationTokensHealthcheckService::CATEGORY];
        $details = $checks[AuthenticationTokensHealthcheckService::CHECK_VALIDATES]->getDetails();
        $messages = implode("\n", array_column($details, 'message'));
        $this->assertCount(3, $details);
        foreach ($allowedTokens as $token) {
            /** @var \App\Model\Entity\AuthenticationToken $token */
            $this->assertSame(1, substr_count($messages, $token->id));
        }
        foreach ($notAllowedTokens as $token) {
            /** @var \App\Model\Entity\AuthenticationToken $token */
            $this->assertStringNotContainsString($token->id, $messages);
        }
    }
}
