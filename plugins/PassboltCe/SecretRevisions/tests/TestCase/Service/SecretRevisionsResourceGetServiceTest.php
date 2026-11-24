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

namespace Passbolt\SecretRevisions\Test\TestCase\Service;

use App\Test\Factory\GroupFactory;
use App\Test\Factory\ResourceFactory;
use App\Test\Factory\SecretFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use App\Utility\UuidFactory;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Passbolt\ResourceTypes\Test\Factory\ResourceTypeFactory;
use Passbolt\SecretRevisions\SecretRevisionsPlugin;
use Passbolt\SecretRevisions\Service\SecretRevisionsResourceGetService;
use Passbolt\SecretRevisions\Service\SecretRevisionsSettingsGetService;
use Passbolt\SecretRevisions\Test\Factory\SecretRevisionFactory;
use Passbolt\SecretRevisions\Test\Factory\SecretRevisionsSettingsFactory;

/**
 * @covers \Passbolt\SecretRevisions\Service\SecretRevisionsResourceGetService
 */
class SecretRevisionsResourceGetServiceTest extends AppTestCase
{
    private SecretRevisionsResourceGetService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->loadPlugins([SecretRevisionsPlugin::class => []]);
        SecretRevisionsSettingsGetService::clear();
        $this->service = new SecretRevisionsResourceGetService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        SecretRevisionsSettingsGetService::clear();
        parent::tearDown();
    }

    public function testSecretRevisionsResourceGetService_Success_Active_And_Deleted_Revisions(): void
    {
        SecretRevisionsSettingsFactory::make()->setMaxRevisions(2)->persist();
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make([
                [],
                ['deleted' => DateTime::yesterday()],
                ['deleted' => DateTime::today()->subDays(1)],
                ['deleted' => DateTime::today()->subDays(2)],
            ]))
            ->persist();
        $secretFactory = SecretFactory::make()->with('Resources', $resource)->with('Users', $user);
        $secretFactory->with('SecretRevisions', $resource->secret_revisions[0])->persist();
        $secretFactory->with('SecretRevisions', $resource->secret_revisions[2])->persist();
        $secretFactory->with('SecretRevisions', $resource->secret_revisions[3])->persist();

        $result = $this->service->get($uac, $resource->id);

        $this->assertCount(2, $result);
        $this->assertSame($resource->secret_revisions[0]->id, $result[0]->id);
        $this->assertSame($resource->secret_revisions[2]->id, $result[1]->id);
        $this->assertNull($result[0]->secrets);
    }

    public function testSecretRevisionsResourceGetService_Success_Without_Setting_Only_Active_Revision(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make([
                [],
                ['deleted' => DateTime::today()->subDays(1)],
            ]))
            ->persist();
        $secretFactory = SecretFactory::make()->with('Resources', $resource)->with('Users', $user);
        $secretFactory->with('SecretRevisions', $resource->secret_revisions[0])->persist();
        $secretFactory->with('SecretRevisions', $resource->secret_revisions[1])->persist();

        $result = $this->service->get($uac, $resource->id);

        $this->assertCount(1, $result);
        $this->assertSame($resource->secret_revisions[0]->id, $result[0]->id);
    }

    public function testSecretRevisionsResourceGetService_Success_Contain_Secret(): void
    {
        SecretRevisionsSettingsFactory::make()->setMaxRevisions(2)->persist();
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();
        $secretRevision = $resource->secret_revisions[0];
        /** @var \Passbolt\SecretRevisions\Model\Entity\SecretRevision $deletedSecretRevision */
        $deletedSecretRevision = SecretRevisionFactory::make()
            ->with('Resources', $resource)
            ->with('Secrets', SecretFactory::make()->deleted())
            ->deleted()
            ->persist();
        $secretFactory = SecretFactory::make()->with('Resources', $resource)->with('Users', $user);
        /** @var \App\Model\Entity\Secret $secret */
        $secret = $secretFactory->with('SecretRevisions', $secretRevision)->persist();
        /** @var \App\Model\Entity\Secret $pastSecret */
        $pastSecret = $secretFactory->with('SecretRevisions', $deletedSecretRevision)->deleted()->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users')
            ->with('SecretRevisions', $secretRevision)
            ->persist();

        $result = $this->service->get($uac, $resource->id, ['contain' => ['secret' => true]]);

        $this->assertCount(2, $result);
        /** @var \Passbolt\SecretRevisions\Model\Entity\SecretRevision $activeRevision */
        $activeRevision = $result[0];
        $this->assertSame($secretRevision->id, $activeRevision->id);
        $this->assertCount(1, $activeRevision->secrets);
        $this->assertSame($secret->id, $activeRevision->secrets[0]->id);
        /** @var \Passbolt\SecretRevisions\Model\Entity\SecretRevision $pastRevision */
        $pastRevision = $result[1];
        $this->assertSame($deletedSecretRevision->id, $pastRevision->id);
        $this->assertCount(1, $pastRevision->secrets);
        $this->assertSame($pastSecret->id, $pastRevision->secrets[0]->id);
    }

    public function testSecretRevisionsResourceGetService_Success_Contain_Secret_Of_Requested_Resource_Only(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();
        $secretRevision = $resource->secret_revisions[0];
        /** @var \App\Model\Entity\Secret $secret */
        $secret = SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $secretRevision)
            ->persist();
        SecretFactory::make()
            ->with('Resources', ResourceFactory::make()->withPermissionsFor([$user]))
            ->with('Users', $user)
            ->with('SecretRevisions', $secretRevision)
            ->persist();

        $result = $this->service->get($uac, $resource->id, ['contain' => ['secret' => true]]);

        $this->assertCount(1, $result);
        /** @var \Passbolt\SecretRevisions\Model\Entity\SecretRevision $activeRevision */
        $activeRevision = $result[0];
        $this->assertCount(1, $activeRevision->secrets);
        $this->assertSame($secret->id, $activeRevision->secrets[0]->id);
    }

    public function testSecretRevisionsResourceGetService_Success_Contain_Creator(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\User $creator */
        $creator = UserFactory::make()->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make(['created_by' => $creator->id]))
            ->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $resource->secret_revisions[0])
            ->persist();

        $result = $this->service->get($uac, $resource->id, ['contain' => ['creator' => true]]);

        $this->assertCount(1, $result);
        $this->assertSame($creator->id, $result[0]->creator->id);
        $this->assertNull($result[0]->creator->profile);
    }

    public function testSecretRevisionsResourceGetService_Success_Contain_Creator_Profile(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\User $creator */
        $creator = UserFactory::make()->withAvatar()->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make(['created_by' => $creator->id]))
            ->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $resource->secret_revisions[0])
            ->persist();

        $result = $this->service->get($uac, $resource->id, ['contain' => ['creator.profile' => true]]);

        $this->assertCount(1, $result);
        $this->assertSame($creator->id, $result[0]->creator->id);
        $this->assertSame($creator->profile->id, $result[0]->creator->profile->id);
        $this->assertSame($creator->profile->avatar->id, $result[0]->creator->profile->avatar->id);
    }

    public function testSecretRevisionsResourceGetService_Success_Group_Permission(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        $group = GroupFactory::make()->withGroupsUsersFor([$user])->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$group])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $resource->secret_revisions[0])
            ->persist();

        $result = $this->service->get($uac, $resource->id);

        $this->assertCount(1, $result);
        $this->assertSame($resource->secret_revisions[0]->id, $result[0]->id);
    }

    public function testSecretRevisionsResourceGetService_Error_Resource_Does_Not_Exist(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, UuidFactory::uuid());
    }

    public function testSecretRevisionsResourceGetService_Error_No_Permission(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()->persist();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, $resource->id);
    }

    public function testSecretRevisionsResourceGetService_Error_Secret_Without_Permission(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([UserFactory::make()->persist()])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $resource->secret_revisions[0])
            ->persist();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, $resource->id);
    }

    public function testSecretRevisionsResourceGetService_Error_Secret_Without_Group_Permission(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        $group = GroupFactory::make()->withGroupsUsersFor([UserFactory::make()->persist()])->persist();
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$group])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();
        SecretFactory::make()
            ->with('Resources', $resource)
            ->with('Users', $user)
            ->with('SecretRevisions', $resource->secret_revisions[0])
            ->persist();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, $resource->id);
    }

    public function testSecretRevisionsResourceGetService_Error_Resource_Soft_Deleted(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->withPermissionsFor([$user])
            ->deleted()
            ->persist();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, $resource->id);
    }

    public function testSecretRevisionsResourceGetService_Error_Resource_Type_Soft_Deleted(): void
    {
        $uac = UserFactory::make()->user()->persistedUAC();
        $user = UserFactory::get($uac->getId());
        /** @var \App\Model\Entity\Resource $resource */
        $resource = ResourceFactory::make()
            ->with('ResourceTypes', ResourceTypeFactory::make()->deleted())
            ->withPermissionsFor([$user])
            ->withSecretRevisions(SecretRevisionFactory::make())
            ->persist();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('The resource does not exist.');
        $this->service->get($uac, $resource->id);
    }
}
