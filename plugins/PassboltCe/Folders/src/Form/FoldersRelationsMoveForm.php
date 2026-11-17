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

namespace Passbolt\Folders\Form;

use Cake\Form\Form;
use Cake\Validation\Validator;

class FoldersRelationsMoveForm extends Form
{
    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('folder_parent_id', true, __('A folder parent identifier is required.'))
            ->allowEmptyFor('folder_parent_id', Validator::EMPTY_NULL)
            ->uuid('folder_parent_id', __('The folder parent identifier should be a valid UUID.'));

        return $validator;
    }

    /**
     * Form post validation treatment
     *
     * @param array $data user submited data
     * @return bool
     */
    protected function process(array $data): bool
    {
        $this->set('folder_parent_id', $data['folder_parent_id']);

        return true;
    }
}
