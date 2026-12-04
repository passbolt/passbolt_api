<?php
return [
    'passbolt' => [
        'plugins' => [
            'log' => [
                'enabled' => true,
                'version' => '1.0.1',
                'config' => [
                    // The actions listed in the blacklist will not be logged.
                    'blackList' => [
                        'AuthIsAuthenticated.isAuthenticated',
                        'AuthLogin.loginGet',
                        'HealthcheckStatus.status',
                        'TransfersView.view',
                    ],
                    // Comma separated string of action(s) matching Passbolt actions, ex. "ResourcesAdd.add,ResourcesUpdate.update"
                    'blackListExtension' => env('PASSBOLT_PLUGINS_LOG_CONFIG_BLACKLIST_EXTENSION', ''),
                ],
            ],
        ],
    ],
];
