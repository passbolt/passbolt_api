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
 * @since         2.0.0
 */

namespace App\Test\TestCase\Controller\Resources;

use App\Test\Factory\ResourceFactory;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppIntegrationTestCase;
use App\Test\Lib\Utility\PaginationTestTrait;
use Cake\Utility\Hash;
use Passbolt\Folders\FoldersPlugin;
use PHPUnit\Framework\Attributes\DataProvider;

class ResourcesIndexControllerPaginationTest extends AppIntegrationTestCase
{
    use PaginationTestTrait;

    /**
     * setUp method
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->defaultSortField = 'Resources.name';
        $this->enableFeaturePlugin(FoldersPlugin::class);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    public function tearDown(): void
    {
        parent::tearDown();
        unset($this->defaultSortField);
        unset($this->defaultSortDirection);
    }

    public static function dataProviderForSortingDirection(): array
    {
        return [
            [],
            ['Resources.name', 'asc', 'name'],
            ['Resources.name', 'desc', 'name'],
            ['Resources.username', 'asc', 'username'],
            ['Resources.username', 'desc', 'username'],
            ['Resources.uri', 'asc', 'uri'],
            ['Resources.uri', 'desc', 'uri'],
            ['Resources.modified', 'asc', 'modified'],
            ['Resources.modified', 'desc', 'modified'],
        ];
    }

    /**
     * Test the expected pagination information for the component's default
     * config.
     *
     * @Given I have 19 resources
     * @When I paginate on page 2 with 10 resources by page sorting by resource name
     * @Then I should see 9 resources sorted according to $direction 'asc' resp. 'desc'.
     * @dataProvider dataProviderForSortingDirection
     * @param string|null $sortedField Sorted field.
     * @param string $direction Sorting direction.
     * @param string|null $path Path where to find the sorted field in the response data.
     * @return void
     * @throws \Exception
     */
    public function testResourcesIndexController_SuccessPagination(?string $sortedField = null, string $direction = 'asc', ?string $path = null)
    {
        $numberOfResources = 19;
        $limit = 10;
        $page = 2;
        $expectedCurrent = 9;

        $user = UserFactory::make()->user()->persist();
        $data = Hash::merge(
            $this->getArrayOfDistinctUris($numberOfResources, 'uri'),
            $this->getArrayOfDistinctRandomPastDates($numberOfResources, 'modified'),
        );
        ResourceFactory::make($data)
            ->withCreatorAndPermission($user)
            ->with('Modifier')
            ->persist();
        $this->logInAs($user);

        $paginationParameter = [
            'limit=' . $limit,
            'direction=' . $direction,
            'page=' . $page,
        ];

        // If the option sorted is defined and set to empty, no sorting will apply
        if ($sortedField) {
            $paginationParameter[] = 'sort=' . $sortedField;
        }

        $paginationParameter = implode('&', $paginationParameter);

        $this->getJson("/resources.json?$paginationParameter&api-version=2");

        $this->assertSuccess();
        $this->assertCountPaginatedEntitiesEquals($expectedCurrent);
        $this->assertBodyContentIsSorted($path ?? 'name', $direction);
        $this->assertSame($numberOfResources, $this->_responseJsonHeader->pagination->count);
    }

    public function testResourcesIndexController_SuccessPaginationWithLegacyOrder(): void
    {
        $numberOfResources = 11;
        $limit = 10;

        $user = UserFactory::make()->user()->persist();
        $data = Hash::merge(
            $this->getArrayOfDistinctUris($numberOfResources, 'uri'),
            $this->getArrayOfDistinctRandomPastDates($numberOfResources, 'modified'),
        );
        ResourceFactory::make($data)
            ->withCreatorAndPermission($user)
            ->with('Modifier')
            ->persist();
        $this->logInAs($user);

        $paginationParameter = [
            'limit=' . $limit,
            'order[]=Resource.modified DESC',
        ];

        $paginationParameter = implode('&', $paginationParameter);

        $this->getJson("/resources.json?$paginationParameter&api-version=2");

        $this->assertSuccess();
        $this->assertCountPaginatedEntitiesEquals($limit);
        $this->assertBodyContentIsSorted('modified', 'desc');
    }

    public function testResourcesIndexController_SuccessPaginationWithLegacyOrderAndApiComponent(): void
    {
        $numberOfResources = 11;
        $limit = 10;

        $user = UserFactory::make()->user()->persist();
        $data = Hash::merge(
            $this->getArrayOfDistinctUris($numberOfResources, 'uri'),
            $this->getArrayOfDistinctRandomPastDates($numberOfResources, 'modified'),
        );
        ResourceFactory::make($data)
            ->withCreatorAndPermission($user)
            ->with('Modifier')
            ->persist();
        $this->logInAs($user);

        $paginationParameter = [
            'limit=' . $limit,
            'order[]=Resource.modified DESC',
            'direction=asc',
            'sort=Resources.modified',
        ];

        $paginationParameter = implode('&', $paginationParameter);

        $this->getJson("/resources.json?$paginationParameter&api-version=2");

        $this->assertSuccess();
        $this->assertCountPaginatedEntitiesEquals($limit);
        $this->assertBodyContentIsSorted('modified');
    }

    public static function resourcesIndexSuccessPaginationValuesProvider(): array
    {
        return [
            'no params' => ['', 10, ['limit' => null, 'page' => 1, 'count' => 10]],
            'limit' => ['limit=3', 3, ['limit' => 3, 'page' => 1, 'count' => 10]],
            'limit and page' => ['limit=3&page=2', 3, ['limit' => 3, 'page' => 2, 'count' => 10]],
            'limit above items count' => ['limit=50', 10, ['limit' => 50, 'page' => 1, 'count' => 10]],
            'limit equal to max' => ['limit=1000000', 10, ['limit' => null, 'page' => 1, 'count' => 10]],
            'limit zero' => ['limit=0', 1, ['limit' => 1, 'page' => 1, 'count' => 10]],
            'limit not numeric' => ['limit=abc', 1, ['limit' => 1, 'page' => 1, 'count' => 10]],
            'sort' => ['sort=%1$s.name&direction=desc', 10, ['limit' => null, 'page' => 1, 'count' => 10]],
            'legacy order' => ['order[]=%1$s.name DESC', 10, ['limit' => null, 'page' => 1, 'count' => 10]],
        ];
    }

    #[DataProvider('resourcesIndexSuccessPaginationValuesProvider')]
    public function testResourcesIndexController_Success_Pagination(
        string $query,
        int $expectedItems,
        array $expectedPagination,
    ): void {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->persist();
        ResourceFactory::make(10)->withCreatorAndPermission($user)->persist();

        $this->logInAs($user);
        $this->getJson('/resources.json?' . sprintf($query, 'Resources'));

        $this->assertSuccess();
        $this->assertCount($expectedItems, $this->getResponseBodyAsArray());
        $this->assertSame($expectedPagination, $this->getHeadersAsArray()['pagination']);
    }

    public static function resourcesIndexErrorPaginationValuesProvider(): array
    {
        return [
            'page without limit' => ['page=2'],
            'page past the end' => ['limit=3&page=9'],
        ];
    }

    #[DataProvider('resourcesIndexErrorPaginationValuesProvider')]
    public function testResourcesIndexController_Error_Pagination(string $query): void
    {
        /** @var \App\Model\Entity\User $user */
        $user = UserFactory::make()->user()->persist();
        ResourceFactory::make(10)->withCreatorAndPermission($user)->persist();
        $this->logInAs($user);

        $this->getJson('/resources.json?' . $query);

        $this->assertResponseCode(404);
    }
}
