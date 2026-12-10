<?php
declare(strict_types=1);

/**
 * Derived from lorenzo/cakephp-email-queue.
 * Copyright (c) 2019 José Lorenzo Rodríguez
 * Copyright (c) 2026 Passbolt SA (Passbolt contributions)
 *
 * SPDX-License-Identifier: MIT OR AGPL-3.0-or-later
 */

namespace EmailQueue;

use App\Service\Healthcheck\HealthcheckServiceCollector;
use Cake\Core\BasePlugin;
use Cake\Core\ContainerInterface;
use EmailQueue\Service\Healthcheck\EmailQueueCronStatusHealthcheck;

class EmailQueuePlugin extends BasePlugin
{
    /**
     * @inheritDoc
     */
    public function services(ContainerInterface $container): void
    {
        parent::services($container);

        $container->add(EmailQueueCronStatusHealthcheck::class);
        $container
            ->extend(HealthcheckServiceCollector::class)
            ->addMethodCall('addService', [EmailQueueCronStatusHealthcheck::class]);
    }
}
