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
namespace Passbolt\Tags\Test\TestCase\Model\Rule;

use App\Test\Lib\AppTestCase;
use Passbolt\Metadata\Model\Entity\MetadataKey;
use Passbolt\Tags\Model\Entity\Tag;
use Passbolt\Tags\Model\Rule\IsSharedTagMetadataKeyTypeSharedRule;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(IsSharedTagMetadataKeyTypeSharedRule::class)]
class IsSharedTagMetadataKeyTypeSharedRuleTest extends AppTestCase
{
    public function testIsSharedTagMetadataKeyTypeSharedRule_SharedV5TagCanBeAddedWithSharedKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => MetadataKey::TYPE_SHARED_KEY, 'is_shared' => true]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertTrue($result);
    }

    public function testIsSharedTagMetadataKeyTypeSharedRule_SharedV5TagCannotBeAddedWithEmptyKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => '', 'is_shared' => true]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertFalse($result);
    }

    public function testIsSharedTagMetadataKeyTypeSharedRule_SharedV5TagCannotBeAddedWithRandomKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => 'aaaaa', 'is_shared' => true]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertFalse($result);
    }

    public function testIsSharedTagMetadataKeyTypeSharedRule_SharedV5TagCannotBeAddedWithUserKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => MetadataKey::TYPE_USER_KEY, 'is_shared' => true]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertFalse($result);
    }

    public function testIsSharedTagMetadataKeyTypeSharedRule_SharedV5TagCannotBeAddedWithNullKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => null, 'is_shared' => true]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertFalse($result);
    }

    public function testIsSharedTagMetadataKeyTypeSharedRule_PersonalV5TagCanBeAddedWithUserKeyType(): void
    {
        $tag = new Tag(['metadata_key_type' => MetadataKey::TYPE_USER_KEY, 'is_shared' => false]);

        $result = (new IsSharedTagMetadataKeyTypeSharedRule())($tag, []);

        $this->assertTrue($result);
    }
}
