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

namespace Passbolt\Folders\Test\TestCase\Form;

use App\Test\Lib\Model\FormatValidationTrait;
use App\Utility\UuidFactory;
use Cake\Event\EventDispatcherTrait;
use Cake\TestSuite\TestCase;
use Passbolt\Folders\Form\FoldersRelationsMoveForm;

class FoldersRelationsMoveFormTest extends TestCase
{
    use EventDispatcherTrait;
    use FormatValidationTrait;

    protected function getDummy(): array
    {
        return ['folder_parent_id' => UuidFactory::uuid()];
    }

    public function testFoldersRelationsMoveForm_ValidateFolderParentId()
    {
        $testCases = [
            'requirePresence' => self::getRequirePresenceTestCases(),
            'uuid' => self::getUuidTestCases(),
        ];
        $this->assertFormFieldFormatValidation(FoldersRelationsMoveForm::class, 'folder_parent_id', $this->getDummy(), $testCases);
    }

    public function testFoldersRelationsMoveForm_FolderParentIdCanBeNull(): void
    {
        $form = new FoldersRelationsMoveForm();
        $this->assertTrue($form->validate(['folder_parent_id' => null]));
    }
}
