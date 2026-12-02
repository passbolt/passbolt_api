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
 * @since         4.0.0
 */
namespace Passbolt\ResourceTypes\Model\Definition;

class SlugDefinition
{
    private const BASE64URL_PATTERN = '^(?:[A-Za-z0-9_-]{4})*(?:[A-Za-z0-9_-]{2,3})?$';

    // Lowercase domain name: labels of 1 to 63 characters from a-z, 0-9, "-" and "_", without a hyphen at
    // either end; "_" is allowed except in the last label, which starts with a letter (excludes IP addresses).
    private const RP_ID_HOST_PATTERN = '(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?\\.)*'
        . '[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?';

    private const RP_ID_MAX_LENGTH = 253;

    private static array $nameMetadataPropertySchemaV5 = [
        'type' => 'string',
        'maxLength' => 255,
    ];

    private static array $usernameMetadataPropertySchemaV5 = [
        'anyOf' => [
            [
                'type' => 'string',
                'maxLength' => 255,
            ],
            [
                'type' => 'null',
            ],
        ],
    ];

    private static array $urisMetadataPropertySchemaV5 = [
        'type' => 'array',
        'items' => [
            'anyOf' => [
                ['type' => 'string', 'maxLength' => 1024],
                ['type' => 'null'],
            ],
        ],
        'maxItems' => 32,
    ];

    private static array $descriptionMetadataPropertySchemaV5 = [
        'anyOf' => [
            ['type' => 'string', 'maxLength' => 10000],
            ['type' => 'null'],
        ],
    ];

    private static array $iconMetadataPropertySchemaV5 = [
        'type' => 'object',
        'required' => [],
        'properties' => [
            'type' => [
                'type' => 'string',
                'enum' => ['keepass-icon-set', 'passbolt-icon-set'],
            ],
            'value' => [
                'type' => 'integer',
                'minimum' => 0,
            ],
            'background_color' => [
                'anyOf' => [
                    [
                        'type' => 'string',
                        'pattern' => '^#(?:[0-9A-Fa-f]{6}|[0-9A-Fa-f]{8})$',
                    ],
                    ['type' => 'null'],
                ],
            ],
        ],
    ];

    private static array $objectTypeSecretPropertySchemaV5 = [
        'type' => 'string',
        'enum' => ['PASSBOLT_SECRET_DATA'],
    ];

    private static array $passwordSecretPropertySchemaV5 = [
        'type' => 'string',
        'maxLength' => 4096,
    ];

    private static array $descriptionSecretPropertySchemaV5 = [
        'anyOf' => [
            ['type' => 'string', 'maxLength' => 50000],
            ['type' => 'null'],
        ],
    ];

    private static array $totpSecretPropertySchemaV5 = [
        'type' => 'object',
        'required' => ['secret_key', 'digits', 'algorithm'],
        'properties' => [
            'algorithm' => [
                'type' => 'string',
                'minLength' => 4,
                'maxLength' => 6,
            ],
            'secret_key' => [
                'type' => 'string',
                'maxLength' => 1024,
            ],
            'digits' => [
                'type' => 'number',
                'minimum' => 6,
                'exclusiveMaximum' => 9,
            ],
            'period' => [
                'type' => 'number',
            ],
        ],
    ];

    private static array $customFieldMetadataPropertySchemaV5 = [
        'type' => 'array',
        'maxItems' => 128,
        'items' => [
            'type' => 'object',
            'required' => ['id', 'type'],
            'properties' => [
                'id' => [
                    'type' => 'string',
                    'format' => 'uuid',
                ],
                'type' => [
                    'type' => 'string',
                    'enum' => ['text', 'password', 'boolean', 'number', 'uri'],
                ],
                'metadata_key' => [
                    'anyOf' => [
                        ['type' => 'string', 'maxLength' => 255],
                        ['type' => 'null'],
                    ],
                ],
                'metadata_value' => [
                    'anyOf' => [
                        ['type' => 'string', 'maxLength' => 20000],
                        ['type' => 'number'],
                        ['type' => 'boolean'],
                        ['type' => 'null'],
                    ],
                ],
            ],
        ],
    ];

    private static array $customFieldSecretPropertySchemaV5 = [
        'type' => 'array',
        'maxItems' => 128,
        'items' => [
            'type' => 'object',
            'required' => ['id', 'type'],
            'properties' => [
                'id' => [
                    'type' => 'string',
                    'format' => 'uuid',
                ],
                'type' => [
                    'type' => 'string',
                    'enum' => ['text', 'password', 'boolean', 'number', 'uri'],
                ],
                'secret_key' => [
                    'anyOf' => [
                        ['type' => 'string', 'maxLength' => 255],
                        ['type' => 'null'],
                    ],
                ],
                'secret_value' => [
                    'anyOf' => [
                        ['type' => 'string', 'maxLength' => 20000],
                        ['type' => 'number'],
                        ['type' => 'boolean'],
                        ['type' => 'null'],
                    ],
                ],
            ],
        ],
    ];

    private static array $pinCodeSecretPropertySchemaV5 = [
        'type' => 'string',
        'minLength' => 4,
        'maxLength' => 12,
        'pattern' => '^\d+$',
    ];

    private static array $passkeyUsernameMetadataPropertySchemaV5 = [
        'type' => 'string',
        'maxLength' => 255,
    ];

    private static array $passkeyMetadataPropertySchemaV5 = [
        'type' => 'object',
        'required' => ['rp_id', 'credential_id', 'user_handle', 'prf_support'],
        'properties' => [
            'rp_id' => [
                'type' => 'string',
                'minLength' => 1,
                'maxLength' => self::RP_ID_MAX_LENGTH,
                'pattern' => '^' . self::RP_ID_HOST_PATTERN . '$',
            ],
            'credential_id' => [
                'type' => 'string',
                'minLength' => 22,
                'maxLength' => 1364,
                'pattern' => self::BASE64URL_PATTERN,
            ],
            'user_handle' => [
                'type' => 'string',
                'minLength' => 2,
                'maxLength' => 86,
                'pattern' => self::BASE64URL_PATTERN,
            ],
            'prf_support' => [
                'type' => 'boolean',
            ],
        ],
    ];

    private static array $passkeyResourceTypeSlugSecretPropertySchemaV5 = [
        'type' => 'string',
        'enum' => ['v5-passkey'],
    ];

    private static array $usernameSecretPropertySchemaV5 = [
        'type' => 'string',
        'maxLength' => 255,
    ];

    private static array $passkeySecretPropertySchemaV5 = [
        'type' => 'object',
        'required' => ['rp_id', 'credential_id', 'algorithm', 'private_key'],
        'properties' => [
            'rp_id' => [
                'type' => 'string',
                'minLength' => 1,
                'maxLength' => self::RP_ID_MAX_LENGTH,
                'pattern' => '^' . self::RP_ID_HOST_PATTERN . '$',
            ],
            'credential_id' => [
                'type' => 'string',
                'minLength' => 22,
                'maxLength' => 1364,
                'pattern' => self::BASE64URL_PATTERN,
            ],
            'algorithm' => [
                'type' => 'integer',
                'enum' => [-7],
            ],
            'private_key' => [
                'type' => 'string',
                'minLength' => 90,
                'maxLength' => 256,
                'pattern' => self::BASE64URL_PATTERN,
            ],
            'user_display_name' => [
                'anyOf' => [
                    ['type' => 'string', 'maxLength' => 255],
                    ['type' => 'null'],
                ],
            ],
            'hmac_credentials' => [
                'type' => 'object',
                'required' => ['algorithm', 'cred_with_uv', 'cred_without_uv'],
                'properties' => [
                    'algorithm' => [
                        'type' => 'string',
                        'enum' => ['hmac-sha256'],
                    ],
                    'cred_with_uv' => [
                        'type' => 'string',
                        'minLength' => 43,
                        'maxLength' => 43,
                        'pattern' => self::BASE64URL_PATTERN,
                    ],
                    'cred_without_uv' => [
                        'type' => 'string',
                        'minLength' => 43,
                        'maxLength' => 43,
                        'pattern' => self::BASE64URL_PATTERN,
                    ],
                ],
            ],
        ],
    ];

    /**
     * @return string|false
     */
    public static function passwordString(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'username' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 255,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                    'uri' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 1024,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                    'description' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 10000,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                ],
            ],
            'secret' => [
                'type' => 'string',
                'maxLength' => 4096,
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function passwordAndDescription(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                ],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'username' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 255,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                    'uri' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 1024,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'password',
                ],
                'properties' => [
                    'password' => [
                        'type' => 'string',
                        'maxLength' => 4096,
                    ],
                    'description' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 10000,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function totp(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                ],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'uri' => [
                        'anyOf' => [
                            [
                                'type' => 'string',
                                'maxLength' => 1024,
                            ],
                            [
                                'type' => 'null',
                            ],
                        ],
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'totp',
                ],
                'properties' => [
                    'totp' => [
                        'type' => 'object',
                        'required' => ['secret_key', 'digits', 'algorithm'],
                        'properties' => [
                            'algorithm' => [
                                'type' => 'string',
                                'minLength' => 4,
                                'maxLength' => 6,
                            ],
                            'secret_key' => [
                                'type' => 'string',
                                'maxLength' => 1024,
                            ],
                            'digits' => [
                                'type' => 'number',
                                'minimum' => 6,
                                'exclusiveMaximum' => 9,
                            ],
                            'period' => [
                                'type' => 'number',
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function passwordDescriptionTotp(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'username' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 255],
                            ['type' => 'null'],
                        ],
                    ],
                    'uri' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 1024],
                            ['type' => 'null'],
                        ],
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['password', 'totp'],
                'properties' => [
                    'password' => [
                        'type' => 'string',
                        'maxLength' => 4096,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'totp' => [
                        'type' => 'object',
                        'required' => ['secret_key', 'digits', 'algorithm'],
                        'properties' => [
                            'algorithm' => [
                                'type' => 'string',
                                'minLength' => 4,
                                'maxLength' => 6,
                            ],
                            'secret_key' => [
                                'type' => 'string',
                                'maxLength' => 1024,
                            ],
                            'digits' => [
                                'type' => 'number',
                                'minimum' => 6,
                                'exclusiveMaximum' => 9,
                            ],
                            'period' => [
                                'type' => 'number',
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5PasswordString(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'username' => self::$usernameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'string',
                'maxLength' => 4096,
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5Default(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                ],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'username' => self::$usernameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                    'custom_fields' => self::$customFieldMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'password',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'password' => self::$passwordSecretPropertySchemaV5,
                    'description' => self::$descriptionSecretPropertySchemaV5,
                    'custom_fields' => self::$customFieldSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5DefaultTotp(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                ],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'username' => self::$usernameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                    'custom_fields' => self::$customFieldMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'password',
                    'totp',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'password' => self::$passwordSecretPropertySchemaV5,
                    'description' => self::$descriptionSecretPropertySchemaV5,
                    'totp' => self::$totpSecretPropertySchemaV5,
                    'custom_fields' => self::$customFieldSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5Totp(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                ],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'totp',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'totp' => self::$totpSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5CustomFields(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => [
                    'name',
                    'custom_fields',
                ],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                    'custom_fields' => self::$customFieldMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'object_type',
                    'custom_fields',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'custom_fields' => self::$customFieldSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5Note(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'description',
                    'object_type',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'description' => self::$descriptionSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5PinCode(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'pin_code',
                    'object_type',
                ],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'pin_code' => self::$pinCodeSecretPropertySchemaV5,
                    'description' => self::$descriptionSecretPropertySchemaV5,
                ],
            ],
        ]);
    }

    /**
     * @return string|false
     */
    public static function v5Passkey(): string|false
    {
        return json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name', 'username', 'passkey'],
                'properties' => [
                    'name' => self::$nameMetadataPropertySchemaV5,
                    'username' => self::$passkeyUsernameMetadataPropertySchemaV5,
                    'passkey' => self::$passkeyMetadataPropertySchemaV5,
                    'uris' => self::$urisMetadataPropertySchemaV5,
                    'description' => self::$descriptionMetadataPropertySchemaV5,
                    'icon' => self::$iconMetadataPropertySchemaV5,
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['object_type', 'resource_type_slug', 'username', 'passkey'],
                'properties' => [
                    'object_type' => self::$objectTypeSecretPropertySchemaV5,
                    'resource_type_slug' => self::$passkeyResourceTypeSlugSecretPropertySchemaV5,
                    'username' => self::$usernameSecretPropertySchemaV5,
                    'passkey' => self::$passkeySecretPropertySchemaV5,
                ],
            ],
        ]);
    }
}
