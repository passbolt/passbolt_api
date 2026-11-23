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
namespace App\Test\TestCase\Model\Table\AuthenticationTokens;

use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\AuthenticationToken;
use App\Model\Table\AuthenticationTokensTable;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\Utility\Text;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(AuthenticationTokensTable::class, 'findRegistrationOrigin')]
class FindRegistrationOriginTest extends AppTestCase
{
    private AuthenticationTokensTable $AuthenticationTokens;

    public function setUp(): void
    {
        parent::setUp();
        /** @var \App\Model\Table\AuthenticationTokensTable $AuthenticationTokens */
        $AuthenticationTokens = TableRegistry::getTableLocator()->get('AuthenticationTokens');
        $this->AuthenticationTokens = $AuthenticationTokens;
    }

    public function tearDown(): void
    {
        unset($this->AuthenticationTokens);
        parent::tearDown();
    }

    public function testFindRegistrationOrigin_NewestRegisterTokenWins(): void
    {
        $user = UserFactory::make()->user()->inactive()->persist();
        $this->persistRegisterToken(
            $user->id,
            RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_MANUAL, Text::uuid()),
            DateTime::now()->subDays(2),
        );
        $this->persistRegisterToken(
            $user->id,
            RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_CLI),
            DateTime::now()->subDays(1),
        );

        $result = $this->AuthenticationTokens->findRegistrationOrigin($user->id);

        $this->assertSame(RegistrationOriginDto::SOURCE_CLI, $result->source);
        $this->assertNull($result->invitedBy);
    }

    public function testFindRegistrationOrigin_NewestRegisterTokenWithoutSource_DoesNotFallBack(): void
    {
        $user = UserFactory::make()->user()->inactive()->persist();
        $this->persistRegisterToken(
            $user->id,
            RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_SCIM),
            DateTime::now()->subDays(2),
        );
        $this->persistRegisterToken($user->id, [], DateTime::now()->subDays(1));

        $result = $this->AuthenticationTokens->findRegistrationOrigin($user->id);

        $this->assertNull($result->source);
        $this->assertSame([], $result->toTokenData());
    }

    public function testFindRegistrationOrigin_IgnoresOtherTokenTypes(): void
    {
        $user = UserFactory::make()->user()->inactive()->persist();
        $this->persistRegisterToken(
            $user->id,
            RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_DIRECTORY_SYNC),
            DateTime::now()->subDays(2),
        );
        AuthenticationTokenFactory::make()
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->userId($user->id)
            ->data(RegistrationOriginDto::buildTokenData(RegistrationOriginDto::SOURCE_MANUAL, Text::uuid()))
            ->created(DateTime::now()->subDays(1))
            ->persist();

        $result = $this->AuthenticationTokens->findRegistrationOrigin($user->id);

        $this->assertSame(RegistrationOriginDto::SOURCE_DIRECTORY_SYNC, $result->source);
    }

    public function testFindRegistrationOrigin_NoRegisterToken(): void
    {
        $user = UserFactory::make()->user()->inactive()->persist();

        $result = $this->AuthenticationTokens->findRegistrationOrigin($user->id);

        $this->assertNull($result);
    }

    /**
     * @param string $userId user uuid
     * @param array $data token data
     * @param \Cake\I18n\DateTime $created token creation date
     * @return void
     */
    private function persistRegisterToken(string $userId, array $data, DateTime $created): void
    {
        AuthenticationTokenFactory::make()
            ->type(AuthenticationToken::TYPE_REGISTER)
            ->userId($userId)
            ->data($data)
            ->created($created)
            ->persist();
    }
}
