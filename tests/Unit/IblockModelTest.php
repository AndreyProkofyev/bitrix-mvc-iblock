<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;
use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Dto\IblockProperty;
use Proand\Bitrix\Iblock\Entity\AbstractIblockEntity;

final class IblockModelTest extends TestCase
{
    #[DataProvider('sources')]
    public function testTheSameModelReadsAllThreeSources(string $source): void
    {
        $item = [
            'NAME' => 'A &amp; B',
            '~NAME' => 'A & B',
            'DETAIL_TEXT' => 'Full text',
            'DISPLAY_PROPERTIES' => ['TAGS' => 'rendered metadata'],
            'PROPERTIES' => [
                'FEATURED' => ['VALUE' => '1', '~VALUE' => 0],
                'TAGS' => ['VALUE' => ['A', 'B']],
                'AUTHORS' => ['VALUE' => ['8', '7']],
                'EMPTY' => ['VALUE' => 'display fallback', '~VALUE' => null],
                'DISABLED' => ['VALUE' => false],
            ],
        ];
        $listItem = $item;
        unset($listItem['DETAIL_TEXT']);
        $list = ['ITEMS' => [$listItem], 'NAV_RESULT' => 'component metadata'];
        $view = match ($source) {
            'list' => ArticleModel::fromComponent($list['ITEMS'][0]),
            'detail' => ArticleModel::fromComponent($item),
            'entity-list', 'entity-get' => $this->loadFromEntity($source),
        };

        $this->assertSame([
            'NAME' => 'A & B',
            'DETAIL_TEXT' => $source === 'list' ? null : 'Full text',
            'FEATURED' => 0,
            'TAGS' => ['A', 'B'],
            'EMPTY' => null,
            'DISABLED' => false,
            'AUTHORS' => ['8', '7'],
            'authorIds' => ['8', '7'],
        ], $view->fields);
        $this->assertSame([8, 7], $view->authorIds);
    }

    public static function sources(): iterable
    {
        yield 'news.list item' => ['list'];
        yield 'news.detail result' => ['detail'];
        yield 'AbstractIblockEntity::list' => ['entity-list'];
        yield 'AbstractIblockEntity::get' => ['entity-get'];
    }

    public function testAnInheritedModelCanDecorateTheProtectedMapping(): void
    {
        $component = ['~NAME' => 'Raw & name', 'PROPERTIES' => ['AUTHORS' => ['~VALUE' => ['4']]]];
        $fields = ['NAME' => 'Raw & name'];

        $view = DecoratedArticleModel::fromComponent($component);
        $this->assertSame('[Raw & name]', $view->fields['NAME']);
        $this->assertSame([4], $view->authorIds);
        $this->assertSame('[Raw & name]', DecoratedArticleModel::fromArray($fields)->fields['NAME']);
        $this->assertSame('Raw & name', ArticleModel::fromArray($fields)->fields['NAME']);
    }

    public function testComponentMissingFieldsStayNullForTheModel(): void
    {
        $view = ArticleModel::fromComponent(['NAME' => 'Short news']);

        $this->assertSame([
            'NAME' => 'Short news',
            'DETAIL_TEXT' => null,
            'FEATURED' => null,
            'TAGS' => null,
            'EMPTY' => null,
            'DISABLED' => null,
            'AUTHORS' => null,
            'authorIds' => null,
        ], $view->fields);
        $this->assertSame([], $view->authorIds);
    }

    public function testAnAttributeDoesNotOverwriteAnExistingFieldAlias(): void
    {
        $this->expectException(UnexpectedValueException::class);
        ArticleModel::fromArray(['AUTHORS' => ['4'], 'authorIds' => ['8']]);
    }

    public function testStrictViewPreservesLoadedEmptyValuesAndInheritedAliases(): void
    {
        $fields = ['NAME' => null, 'DETAIL_TEXT' => '', 'FEATURED' => 0, 'TAGS' => [], 'EMPTY' => null, 'DISABLED' => false, 'AUTHORS' => []];
        $props = [];
        foreach (array_slice($fields, 2) as $code => $value) {
            $props[strtolower($code)] = ['~VALUE' => $value, 'VALUE' => 'formatted'];
        }
        $view = StrictArticleModel::fromComponent(['~NAME' => null, 'DETAIL_TEXT' => '', 'PROPERTIES' => $props]);
        $this->assertSame(StrictArticleModel::fromArray($fields)->fields, $view->fields);
        $this->assertSame($fields + ['authorIds' => []], $view->fields);
    }

    #[DataProvider('missingInputs')]
    public function testStrictViewReportsMissingSourceKey(bool $component, array $row, string $key): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(StrictArticleModel::class . ": field '{$key}' was not loaded.");
        if ($component) {
            StrictArticleModel::fromComponent($row);
        } else {
            StrictArticleModel::fromArray($row);
        }
    }

    public static function missingInputs(): iterable
    {
        $row = ['NAME' => null, 'DETAIL_TEXT' => ''];
        yield 'canonical field' => [false, [], 'NAME'];
        yield 'canonical property' => [false, $row, 'FEATURED'];
        yield 'component field' => [true, [], 'NAME'];
        foreach ([[], ['FEATURED' => null], ['FEATURED' => ['DESCRIPTION' => '']]] as $props) {
            yield [true, $row + ['PROPERTIES' => $props], 'FEATURED'];
        }
        yield 'inherited attribute' => [false, $row + array_fill_keys(['FEATURED', 'TAGS', 'EMPTY', 'DISABLED'], null), 'AUTHORS'];
    }

    private function loadFromEntity(string $source): ArticleModel
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->expects($this->once())->method('findIblockIds')->with('articles', 'content')->willReturn([17]);
        $select = ['NAME', 'DETAIL_TEXT', 'PROPERTY_FEATURED', 'PROPERTY_TAGS', 'PROPERTY_EMPTY', 'PROPERTY_DISABLED', 'PROPERTY_AUTHORS'];
        $gateway->expects($this->once())->method('fetchElements')->with(17, $this->anything(), $this->anything(), $select, $this->anything())->willReturn([[
            'NAME' => 'A & B',
            'DETAIL_TEXT' => 'Full text',
            'PROPERTY_FEATURED_VALUE' => 0,
            'PROPERTY_TAGS_VALUE' => ['A', 'B'],
            'PROPERTY_EMPTY_VALUE' => null,
            'PROPERTY_DISABLED_VALUE' => false,
            'PROPERTY_AUTHORS_VALUE' => ['8', '7'],
        ]]);
        $entity = new ArticleEntity($gateway);
        $view = $source === 'entity-get'
            ? $entity->get(id: 5, select: $select, dto: ArticleModel::class)
            : $entity->list(select: $select, dto: ArticleModel::class)[0];
        $this->assertInstanceOf(ArticleModel::class, $view);

        return $view;
    }
}

class ArticleModel extends AbstractIblockEntityView
{
    protected const FIELD_NAMES = ['NAME', 'DETAIL_TEXT'];

    protected const PROPERTY_CODES = ['FEATURED', 'TAGS', 'EMPTY', 'DISABLED'];

    /** @var list<int> */
    #[IblockProperty('AUTHORS')]
    public readonly array $authorIds;

    protected function __construct(public readonly array $fields)
    {
        $this->authorIds = array_map(intval(...), (array) ($fields['authorIds'] ?? []));
    }
}

final class StrictArticleModel extends ArticleModel
{
    public const REQUIRE_LOADED_FIELDS = true;
}

final class DecoratedArticleModel extends ArticleModel
{
    protected static function mapFields(array $fields, bool $fromComponent): array
    {
        $fields = parent::mapFields($fields, $fromComponent);
        $fields['NAME'] = '[' . $fields['NAME'] . ']';

        return $fields;
    }
}

final class ArticleEntity extends AbstractIblockEntity
{
    protected const IBLOCK_CODE = 'articles';

    protected const IBLOCK_TYPE = 'content';
}
