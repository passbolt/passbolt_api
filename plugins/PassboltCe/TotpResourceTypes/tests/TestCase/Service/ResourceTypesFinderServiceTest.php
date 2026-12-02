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

namespace Passbolt\TotpResourceTypes\Test\TestCase\Service;

use App\Test\Factory\ResourceFactory;
use App\Test\Lib\AppTestCase;
use Cake\Utility\Hash;
use InvalidArgumentException;
use Passbolt\ResourceTypes\Model\Entity\ResourceType;
use Passbolt\ResourceTypes\Service\ResourceTypesFinderService;
use Passbolt\ResourceTypes\Test\Factory\ResourceTypeFactory;

/**
 * @covers \Passbolt\ResourceTypes\Service\ResourceTypesFinderService
 */
class ResourceTypesFinderServiceTest extends AppTestCase
{
    private ResourceTypesFinderService $service;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->service = new ResourceTypesFinderService();
    }

    public function testResourceTypesFinderService_Filter_Deleted()
    {
        $resourceTypeDeletedId = ResourceTypeFactory::make()->deleted()->persist()->get('id');
        ResourceTypeFactory::make()->persist();
        $resourceTypes = $this->service->find();

        $options = [
            'filter' => ['is-deleted' => 1],
        ];
        $this->service->filter($resourceTypes, $options);

        $resourceTypes = $resourceTypes->all()->toArray();

        $this->assertCount(1, $resourceTypes);
        $this->assertSame($resourceTypeDeletedId, $resourceTypes[0]['id']);
    }

    public function testResourceTypesFinderService_Filter_Not_Deleted()
    {
        ResourceTypeFactory::make()->deleted()->persist();
        $resourceTypeNotDeletedId = ResourceTypeFactory::make()->persist()->get('id');
        $resourceTypes = $this->service->find();

        $options = [
            'filter' => ['is-deleted' => 0],
        ];
        $this->service->filter($resourceTypes, $options);

        $resourceTypes = $resourceTypes->all()->toArray();

        $this->assertCount(1, $resourceTypes);
        $this->assertSame($resourceTypeNotDeletedId, $resourceTypes[0]['id']);
    }

    public function testResourceTypesFinderService_No_Filter()
    {
        ResourceTypeFactory::make()->deleted()->persist();
        $resourceTypeNotDeletedId = ResourceTypeFactory::make()->persist()->get('id');
        $resourceTypes = $this->service->find();

        $options = [];
        $this->service->filter($resourceTypes, $options);

        $resourceTypes = $resourceTypes->all()->toArray();

        $this->assertCount(1, $resourceTypes);
        $this->assertSame($resourceTypeNotDeletedId, $resourceTypes[0]['id']);
    }

    public function testResourceTypesFinderService_Find_Excludes_Optional_Resource_Types_By_Default()
    {
        ResourceTypeFactory::make()->standaloneTotp()->persist();
        ResourceTypeFactory::make()->passwordDescriptionTotp()->persist();
        ResourceTypeFactory::make()->v5Passkey()->persist();
        $otherResourceTypeId = ResourceTypeFactory::make()->persist()->get('id');

        $resourceTypes = $this->service->find()->all()->toArray();

        $this->assertCount(1, $resourceTypes);
        $this->assertSame($otherResourceTypeId, $resourceTypes[0]['id']);
    }

    public function testResourceTypesFinderService_IncludeSlugs_Passkey()
    {
        ResourceTypeFactory::make()->standaloneTotp()->persist();
        $passkeyResourceTypeId = ResourceTypeFactory::make()->v5Passkey()->persist()->get('id');
        $otherResourceTypeId = ResourceTypeFactory::make()->persist()->get('id');

        $this->service->includeSlug(ResourceType::SLUG_V5_PASSKEY);
        $resourceTypes = $this->service->find()->all()->toArray();

        $this->assertEqualsCanonicalizing(
            [$passkeyResourceTypeId, $otherResourceTypeId],
            Hash::extract($resourceTypes, '{n}.id'),
        );
    }

    public function testResourceTypesFinderService_IncludeSlugs_Totp_And_Passkey()
    {
        $standaloneTotpId = ResourceTypeFactory::make()->standaloneTotp()->persist()->get('id');
        $passwordDescriptionTotpId = ResourceTypeFactory::make()->passwordDescriptionTotp()->persist()->get('id');
        $passkeyResourceTypeId = ResourceTypeFactory::make()->v5Passkey()->persist()->get('id');

        $this->service->includeSlug(ResourceType::SLUG_STANDALONE_TOTP);
        $this->service->includeSlug(ResourceType::SLUG_PASSWORD_DESCRIPTION_TOTP);
        $this->service->includeSlug(ResourceType::SLUG_V5_PASSKEY);
        $resourceTypes = $this->service->find()->all()->toArray();

        $this->assertEqualsCanonicalizing(
            [$standaloneTotpId, $passwordDescriptionTotpId, $passkeyResourceTypeId],
            Hash::extract($resourceTypes, '{n}.id'),
        );
    }

    public function testResourceTypesFinderService_IncludeSlug_Twice()
    {
        $passkeyResourceTypeId = ResourceTypeFactory::make()->v5Passkey()->persist()->get('id');

        $this->service->includeSlug(ResourceType::SLUG_V5_PASSKEY);
        $this->service->includeSlug(ResourceType::SLUG_V5_PASSKEY);
        $resourceTypes = $this->service->find()->all()->toArray();

        $this->assertSame([$passkeyResourceTypeId], Hash::extract($resourceTypes, '{n}.id'));
    }

    public static function nonOptionalSlugs(): array
    {
        return [
            [ResourceType::SLUG_V5_DEFAULT],
            [ResourceType::SLUG_PASSWORD_AND_DESCRIPTION],
            ['foo'],
        ];
    }

    /**
     * @dataProvider nonOptionalSlugs
     */
    public function testResourceTypesFinderService_IncludeSlug_Error_Not_Optional(string $slug)
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->includeSlug($slug);
    }

    public function testResourceTypesFinderService_Contain_Resources_Count()
    {
        [$resourceType1, $resourceType2, $resourceType3] = ResourceTypeFactory::make(3)->persist();
        ResourceFactory::make(2)->with('ResourceTypes', $resourceType1)->persist();
        ResourceFactory::make(3)->with('ResourceTypes', $resourceType2)->persist();
        ResourceFactory::make()->deleted()->with('ResourceTypes', $resourceType3)->persist();

        $resourceTypes = $this->service->find();

        $options = [
            'contain' => ['resources_count' => 1],
        ];
        $this->service->contain($resourceTypes, $options);
        $resourceTypes = $resourceTypes->all()->toArray();
        $this->assertCount(3, $resourceTypes);
        foreach ($resourceTypes as $resourceType) {
            if ($resourceType['id'] === $resourceType1->get('id')) {
                $this->assertSame(2, $resourceType['resources_count']);
            } elseif ($resourceType['id'] === $resourceType2->get('id')) {
                $this->assertSame(3, $resourceType['resources_count']);
            } else {
                $this->assertSame(0, $resourceType['resources_count']);
            }
        }
    }
}
