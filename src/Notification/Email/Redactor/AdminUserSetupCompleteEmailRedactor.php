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
 * @since         2.13.0
 */

namespace App\Notification\Email\Redactor;

use App\Controller\Setup\SetupCompleteController;
use App\Model\Dto\RegistrationOriginDto;
use App\Model\Entity\User;
use App\Notification\Email\Email;
use App\Notification\Email\EmailCollection;
use App\Notification\Email\SubscribedEmailRedactorInterface;
use App\Notification\Email\SubscribedEmailRedactorTrait;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Passbolt\Locale\Service\LocaleService;
use Passbolt\Metadata\Service\MetadataKeysSettingsGetService;

/**
 * Send an email to the admins when a user completes the setup
 */
class AdminUserSetupCompleteEmailRedactor implements SubscribedEmailRedactorInterface
{
    use SubscribedEmailRedactorTrait;

    public const TEMPLATE = 'AD/user_setup_complete';

    /**
     * @return array
     */
    public function getSubscribedEvents(): array
    {
        return [
            SetupCompleteController::COMPLETE_SUCCESS_EVENT_NAME,
        ];
    }

    /**
     * @inheritDoc
     */
    public function getNotificationSettingPath(): ?string
    {
        return 'send.admin.user.setup.completed';
    }

    /**
     * @param \Cake\Event\Event $event Event Instance
     * @return \App\Notification\Email\EmailCollection
     */
    public function onSubscribedEvent(Event $event): EmailCollection
    {
        return $this->createEmailCollection($event->getData()['user'], $event->getData()['registrationOrigin']);
    }

    /**
     * @param \App\Model\Entity\User $userWhoCompletedSetup User who completed the setup
     * @param \App\Model\Dto\RegistrationOriginDto $registrationOrigin How the user was registered
     * @return \App\Notification\Email\EmailCollection
     */
    private function createEmailCollection(
        User $userWhoCompletedSetup,
        RegistrationOriginDto $registrationOrigin,
    ): EmailCollection {
        $emailCollection = new EmailCollection();

        /** @var \App\Model\Table\UsersTable $UsersTable */
        $UsersTable = TableRegistry::getTableLocator()->get('Users');
        /** @var \App\Model\Entity\User $userWhoCompletedSetup */
        $userWhoCompletedSetup = $UsersTable->loadInto($userWhoCompletedSetup, ['Profiles']);

        $invitedBy = null;
        $invitedWhen = null;
        if ($registrationOrigin->source === RegistrationOriginDto::SOURCE_MANUAL) {
            $invitedBy = $this->findInvitingAdmin($registrationOrigin->invitedBy);
            if (isset($invitedBy)) {
                $invitedWhen = $registrationOrigin->invitedAt;
            }
        }

        /** @var array<\App\Model\Entity\User> $admins */
        $admins = $UsersTable->findAdmins()
            ->find('locale')
            ->find('notDisabled')
            ->where(['Users.id !=' => $userWhoCompletedSetup->id]);

        // Create an email for every admin
        foreach ($admins as $admin) {
            $emailCollection->addEmail(
                $this->createEmail(
                    $admin,
                    $userWhoCompletedSetup,
                    $invitedBy,
                    $invitedWhen,
                    $registrationOrigin->source,
                ),
            );
        }

        return $emailCollection;
    }

    /**
     * @param string|null $adminId uuid of the admin who invited the user or re-sent the invite
     * @return \App\Model\Entity\User|null the admin with their profile, null if they no longer exist
     */
    private function findInvitingAdmin(?string $adminId): ?User
    {
        if (!isset($adminId)) {
            return null;
        }

        /** @var \App\Model\Entity\User|null $invitingAdmin */
        $invitingAdmin = TableRegistry::getTableLocator()->get('Users')->find()
            ->contain(['Profiles'])
            ->where(['Users.id' => $adminId, 'Users.deleted' => false])
            ->first();

        return $invitingAdmin;
    }

    /**
     * @param \App\Model\Entity\User $admin An admin user to notify
     * @param \App\Model\Entity\User $userCompletedSetup User who completed setup
     * @param \App\Model\Entity\User|null $invitedBy Admin who invited the user, null if not invited by an admin
     * @param \Cake\I18n\DateTime|null $invitedWhen When user was invited, null if not invited by an admin
     * @param string|null $registrationSource How the user was created, RegistrationOriginDto::SOURCE_*
     * @return \App\Notification\Email\Email
     */
    private function createEmail(
        User $admin,
        User $userCompletedSetup,
        ?User $invitedBy,
        ?DateTime $invitedWhen,
        ?string $registrationSource,
    ): Email {
        /** @var \App\Model\Entity\Profile $profile */
        $profile = $userCompletedSetup->profile;

        $subject = (new LocaleService())->translateString(
            $admin->locale,
            function () use ($profile) {
                return __('{0} just activated their account on passbolt', $profile->first_name);
            },
        );
        if (isset($invitedWhen)) {
            $invitedWhen = (new LocaleService())->translateString(
                $admin->locale,
                function () use ($invitedWhen) {
                    return $invitedWhen->timeAgoInWords(['accuracy' => 'day']);
                },
            );
        }

        $body = [
            'user' => $userCompletedSetup,
            'admin' => $admin,
            'invitedBy' => $invitedBy,
            'invitedWhen' => $invitedWhen,
            'invitedByYou' => isset($invitedBy) && $invitedBy->id === $admin->id,
            'registrationSource' => $registrationSource,
        ];
        if (Configure::read('passbolt.v5.enabled')) {
            // Notify administrator that this newly joined user can't share. This is applicable only when zero knowledge key share is enabled.
            $settings = MetadataKeysSettingsGetService::getSettings();
            $body['missingMetadataKey'] = $settings->isKeyShareZeroKnowledge();
        }

        return new Email(
            $admin,
            $subject,
            ['title' => $subject, 'body' => $body],
            self::TEMPLATE,
        );
    }
}
