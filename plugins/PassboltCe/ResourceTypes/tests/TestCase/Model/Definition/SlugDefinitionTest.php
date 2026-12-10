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
 * @since         5.4.0
 */

namespace Passbolt\ResourceTypes\Test\TestCase\Model\Definition;

use Passbolt\ResourceTypes\Model\Definition\SlugDefinition;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Passbolt\ResourceTypes\Model\Definition\SlugDefinition
 */
class SlugDefinitionTest extends TestCase
{
    public function testPasswordString(): void
    {
        $expected = json_encode([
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

        $result = SlugDefinition::passwordString();
        $this->assertEquals($expected, $result);
    }

    public function testPasswordAndDescription(): void
    {
        $expected = json_encode([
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

        $result = SlugDefinition::passwordAndDescription();
        $this->assertEquals($expected, $result);
    }

    public function testTotp(): void
    {
        $expected = json_encode([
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

        $result = SlugDefinition::totp();
        $this->assertEquals($expected, $result);
    }

    public function testPasswordDescriptionTotp(): void
    {
        $expected = json_encode([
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

        $result = SlugDefinition::passwordDescriptionTotp();
        $this->assertEquals($expected, $result);
    }

    public function testV5PasswordString(): void
    {
        $expected = json_encode([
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
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'string',
                'maxLength' => 4096,
            ],
        ]);

        $result = SlugDefinition::v5PasswordString();
        $this->assertEquals($expected, $result);
    }

    public function testV5Default(): void
    {
        $expected = json_encode([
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
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                    'custom_fields' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['password'],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'password' => [
                        'type' => 'string',
                        'maxLength' => 4096,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 50000],
                            ['type' => 'null'],
                        ],
                    ],
                    'custom_fields' => [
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
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5Default();
        $this->assertEquals($expected, $result);
    }

    public function testV5DefaultTotp(): void
    {
        $expected = json_encode([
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
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                    'custom_fields' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['password', 'totp'],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'password' => [
                        'type' => 'string',
                        'maxLength' => 4096,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 50000],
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
                    'custom_fields' => [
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
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5DefaultTotp();
        $this->assertEquals($expected, $result);
    }

    public function testV5Totp(): void
    {
        $expected = json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['totp'],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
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

        $result = SlugDefinition::v5Totp();
        $this->assertEquals($expected, $result);
    }

    public function testV5CustomFields(): void
    {
        $expected = json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name', 'custom_fields'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                    'custom_fields' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'object_type',
                    'custom_fields',
                ],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'custom_fields' => [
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
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5CustomFields();
        $this->assertEquals($expected, $result);
    }

    public function testV5Note(): void
    {
        $expected = json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'description',
                    'object_type',
                ],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 50000],
                            ['type' => 'null'],
                        ],
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5Note();
        $this->assertEquals($expected, $result);
    }

    public function testV5PinCode(): void
    {
        $expected = json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => [
                    'pin_code',
                    'object_type',
                ],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'pin_code' => [
                        'type' => 'string',
                        'minLength' => 4,
                        'maxLength' => 12,
                        'pattern' => '^\d+$',
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 50000],
                            ['type' => 'null'],
                        ],
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5PinCode();
        $this->assertEquals($expected, $result);
    }

    public function testV5Passkey(): void
    {
        $base64url = '^(?:[A-Za-z0-9_-]{4})*(?:[A-Za-z0-9_-]{2,3})?$';
        $host = '(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?\\.)*[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?';
        $username = [
            'type' => 'string',
            'maxLength' => 255,
        ];
        $rpId = [
            'type' => 'string',
            'minLength' => 1,
            'maxLength' => 253,
            'pattern' => '^' . $host . '$',
        ];
        $credentialId = [
            'type' => 'string',
            'minLength' => 22,
            'maxLength' => 1364,
            'pattern' => $base64url,
        ];
        $expected = json_encode([
            'resource' => [
                'type' => 'object',
                'required' => ['name', 'username', 'passkey'],
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                    ],
                    'username' => $username,
                    'passkey' => [
                        'type' => 'object',
                        'required' => ['rp_id', 'credential_id', 'user_handle', 'prf_support'],
                        'properties' => [
                            'rp_id' => $rpId,
                            'credential_id' => $credentialId,
                            'user_handle' => [
                                'type' => 'string',
                                'minLength' => 2,
                                'maxLength' => 86,
                                'pattern' => $base64url,
                            ],
                            'prf_support' => [
                                'type' => 'boolean',
                            ],
                        ],
                    ],
                    'uris' => [
                        'type' => 'array',
                        'items' => [
                            'anyOf' => [
                                ['type' => 'string', 'maxLength' => 1024],
                                ['type' => 'null'],
                            ],
                        ],
                        'maxItems' => 32,
                    ],
                    'description' => [
                        'anyOf' => [
                            ['type' => 'string', 'maxLength' => 10000],
                            ['type' => 'null'],
                        ],
                    ],
                    'icon' => [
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
                    ],
                ],
            ],
            'secret' => [
                'type' => 'object',
                'required' => ['object_type', 'resource_type_slug', 'username', 'passkey'],
                'properties' => [
                    'object_type' => [
                        'type' => 'string',
                        'enum' => ['PASSBOLT_SECRET_DATA'],
                    ],
                    'resource_type_slug' => [
                        'type' => 'string',
                        'enum' => ['v5-passkey'],
                    ],
                    'username' => $username,
                    'passkey' => [
                        'type' => 'object',
                        'required' => ['rp_id', 'credential_id', 'algorithm', 'private_key'],
                        'properties' => [
                            'rp_id' => $rpId,
                            'credential_id' => $credentialId,
                            'algorithm' => [
                                'type' => 'integer',
                                'enum' => [-7],
                            ],
                            'private_key' => [
                                'type' => 'string',
                                'minLength' => 90,
                                'maxLength' => 256,
                                'pattern' => $base64url,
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
                                        'pattern' => $base64url,
                                    ],
                                    'cred_without_uv' => [
                                        'type' => 'string',
                                        'minLength' => 43,
                                        'maxLength' => 43,
                                        'pattern' => $base64url,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $result = SlugDefinition::v5Passkey();
        $this->assertEquals($expected, $result);
    }
}
