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
 * @since         4.10.0
 */

namespace App\Test\TestCase\Service\Setup;

use App\Error\Exception\CustomValidationException;
use App\Model\Entity\AuthenticationToken;
use App\Service\AuthenticationTokens\AuthenticationTokenGetService;
use App\Service\Setup\RecoverCompleteService;
use App\Service\Setup\RecoverCompleteServiceInterface;
use App\Test\Factory\AuthenticationTokenFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\Event\EventInterface;
use Cake\Event\EventList;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\ServerRequest;
use RuntimeException;

class RecoverCompleteServiceTest extends AppTestCase
{
    public function testRecoverCompleteService_Success(): void
    {
        $authToken = AuthenticationTokenFactory::make()->active()
            ->with('Users', UserFactory::make()->user()->active()->withValidGpgKey())
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->persist();
        $user = $authToken->user;

        $request = new ServerRequest([
            'post' => [
                'authentication_token' => $authToken->toArray(),
                'gpgkey' => [
                    'armored_key' => $user->gpgkey->armored_key,
                ],
            ],
            'environment' => [
                'REQUEST_METHOD' => 'POST',
            ],
        ]);

        (new RecoverCompleteService($request))->complete($user->id);

        $updatedAuthToken = AuthenticationTokenFactory::get($authToken->id);
        $this->assertFalse($updatedAuthToken->active);
    }

    public function testRecoverCompleteService_FailOnExpiredToken(): void
    {
        $authToken = AuthenticationTokenFactory::make()
            ->active()
            ->expired()
            ->with('Users', UserFactory::make()->user()->active()->withValidGpgKey())
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->persist();
        $user = $authToken->user;

        $request = new ServerRequest([
            'post' => [
                'authentication_token' => $authToken->toArray(),
                'gpgkey' => [
                    'armored_key' => $user->gpgkey->armored_key,
                ],
            ],
            'environment' => [
                'REQUEST_METHOD' => 'POST',
            ],
        ]);

        $this->expectException(CustomValidationException::class);
        $this->expectExceptionMessage('The authentication token is not valid.');

        (new RecoverCompleteService($request))->complete($user->id);
    }

    public function testRecoverCompleteService_FailOnTokenConsumedByConcurrentRequest(): void
    {
        $authToken = AuthenticationTokenFactory::make()->active()
            ->with('Users', UserFactory::make()->user()->active()->withValidGpgKey())
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->persist();
        $user = $authToken->user;

        $request = new ServerRequest([
            'post' => [
                'authentication_token' => $authToken->toArray(),
                'gpgkey' => ['armored_key' => $user->gpgkey->armored_key],
            ],
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $service = $this->getMockBuilder(RecoverCompleteService::class)
            ->setConstructorArgs([$request])
            ->onlyMethods(['buildAuthenticationTokenEntity'])
            ->getMock();
        $service->method('buildAuthenticationTokenEntity')->willReturnCallback(
            function (string $userId) use ($authToken): AuthenticationToken {
                $token = (new AuthenticationTokenGetService())
                    ->getActiveNotExpiredOrFail($authToken->token, $userId, AuthenticationToken::TYPE_RECOVER);
                $this->fetchTable('AuthenticationTokens')->setInactive($authToken->token);

                return $token;
            },
        );
        $service->getEventManager()->setEventList(new EventList());

        try {
            $service->complete($user->id);
            $this->fail('Expected CustomValidationException was not thrown.');
        } catch (CustomValidationException $exception) {
            $this->assertSame('The authentication token is not valid.', $exception->getMessage());
            $this->assertSame(['token' => ['isActive' => 'The token is already consumed.']], $exception->getErrors());
        }

        $this->assertFalse(
            $service->getEventManager()->getEventList()->hasEvent(RecoverCompleteServiceInterface::COMPLETE_SUCCESS_EVENT_NAME),
        );
    }

    public function testRecoverCompleteService_TokenRemainsActiveWhenDownstreamStepThrows(): void
    {
        $authToken = AuthenticationTokenFactory::make()->active()
            ->with('Users', UserFactory::make()->user()->active()->withValidGpgKey())
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->persist();
        $user = $authToken->user;

        $request = new ServerRequest([
            'post' => [
                'authentication_token' => $authToken->toArray(),
                'gpgkey' => ['armored_key' => $user->gpgkey->armored_key],
            ],
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $service = new class ($request) extends RecoverCompleteService {
            public function dispatchEvent(string $name, array $data = [], ?object $subject = null): EventInterface
            {
                throw new RuntimeException('simulated post-consume failure');
            }
        };

        try {
            $service->complete($user->id);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
        }

        $tokenAfterFailure = AuthenticationTokenFactory::get($authToken->id);
        $this->assertTrue($tokenAfterFailure->active);

        (new RecoverCompleteService($request))->complete($user->id);
        $tokenAfterRetry = AuthenticationTokenFactory::get($authToken->id);
        $this->assertFalse($tokenAfterRetry->active);
    }

    public function testRecoverCompleteService_FailOnNotMatchingKey(): void
    {
        $authToken = AuthenticationTokenFactory::make()
            ->active()
            ->with('Users', UserFactory::make()->user()->active()->withValidGpgKey())
            ->type(AuthenticationToken::TYPE_RECOVER)
            ->persist();
        $user = $authToken->user;

        $key = file_get_contents(FIXTURES . DS . 'Gpgkeys' . DS . 'ruth_public.key');
        $request = new ServerRequest([
            'post' => [
                'authentication_token' => $authToken->toArray(),
                'gpgkey' => [
                    'armored_key' => $key,
                ],
            ],
            'environment' => [
                'REQUEST_METHOD' => 'POST',
            ],
        ]);

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('The key provided does not belong to given user.');

        (new RecoverCompleteService($request))->complete($user->id);
    }
}
