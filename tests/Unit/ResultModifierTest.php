<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use Proand\Bitrix\Iblock\Support\ResultModifier;

final class ResultModifierTest extends TestCase
{
    public function testComponentProjectionKeepsRawValuesWithoutDuplicateKeysOrMetadata(): void
    {
        $item = [
            'NAME' => 'A &amp; B',
            '~NAME' => 'A & B',
            '~CODE' => 'test',
            'UNUSED' => 'metadata',
            'DISPLAY_PROPERTIES' => ['TAGS' => 'HTML'],
            'PROPERTIES' => [
                'FLAG' => ['VALUE' => '1', '~VALUE' => 0, 'DESCRIPTION' => 'metadata'],
                'EMPTY' => ['VALUE' => 'formatted', '~VALUE' => null],
                'TAGS' => ['VALUE' => ['A', 'B']],
                'LINKS' => ['VALUE' => ['4', '8'], 'LINK_IBLOCK_ID' => 2],
                'MISSING_MULTIPLE' => ['VALUE' => false],
            ],
        ];

        $this->assertSame([
            'NAME' => 'A & B',
            'CODE' => 'test',
            'FLAG' => 0,
            'EMPTY' => null,
            'TAGS' => ['A', 'B'],
            'LINKS' => ['4', '8'],
            'MISSING_MULTIPLE' => false,
        ], ResultModifier::projectComponentItem(
            item: $item,
            fieldNames: ['NAME', 'CODE'],
            propertyCodes: ['FLAG', 'EMPTY', 'TAGS', 'LINKS', 'MISSING_MULTIPLE'],
        ));
    }

    public function testOnlyPropertyValueKeysAreNormalized(): void
    {
        $fields = ResultModifier::normalize([
            'ID' => 7,
            'PROPERTY_LABEL_VALUE' => 'Test',
            'PROPERTY_TAGS_VALUE' => ['a', 'b'],
            'PROPERTY_FLAG_VALUE' => false,
            'PROPERTY_EMPTY_VALUE' => null,
            'PROPERTY_LABEL_VALUE_ID' => 8,
            'ORIGINAL_VALUE' => 'kept',
        ]);

        $this->assertSame([
            'ID' => 7,
            'LABEL' => 'Test',
            'TAGS' => ['a', 'b'],
            'FLAG' => false,
            'EMPTY' => null,
            'PROPERTY_LABEL_VALUE_ID' => 8,
            'ORIGINAL_VALUE' => 'kept',
        ], $fields);
    }

    public function testAPropertyCannotOverwriteAnExistingField(): void
    {
        $this->expectException(UnexpectedValueException::class);
        ResultModifier::normalize(['NAME' => null, 'PROPERTY_NAME_VALUE' => 'value']);
    }
}
