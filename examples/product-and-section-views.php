<?php

declare(strict_types=1);

use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Dto\IblockProperty;

require __DIR__ . '/../vendor/autoload.php';

/** Товар для catalog.section, catalog.top и catalog.element. */
final class ProductView extends AbstractIblockEntityView
{
    // Здесь можно указать любой верхний ключ элемента, в том числе рассчитанные компонентом цены.
    protected const FIELD_NAMES = ['ID', 'NAME', 'ITEM_PRICES', 'ITEM_PRICE_SELECTED'];

    public readonly int $id;

    public readonly string $name;

    public readonly ?float $price;

    #[IblockProperty('BRAND')]
    public readonly ?string $brand;

    protected function __construct(array $fields)
    {
        $this->id = (int) $fields['ID'];
        $this->name = (string) $fields['NAME'];
        $price = $fields['ITEM_PRICES'][$fields['ITEM_PRICE_SELECTED'] ?? 0]['RATIO_PRICE'] ?? null;
        $this->price = $price === null ? null : (float) $price;
        $this->brand = is_string($fields['brand'] ?? null) ? $fields['brand'] : null;
    }
}

/** Раздел для catalog.section.list. У разделов нет PROPERTIES, пользовательские поля лежат на верхнем уровне. */
final class SectionView extends AbstractIblockEntityView
{
    protected const FIELD_NAMES = ['NAME', 'ELEMENT_CNT', 'UF_ICON'];

    public readonly string $name;

    public readonly int $count;

    public readonly ?string $icon;

    protected function __construct(array $fields)
    {
        $this->name = (string) $fields['NAME'];
        $this->count = (int) ($fields['ELEMENT_CNT'] ?? 0);
        $this->icon = is_string($fields['UF_ICON'] ?? null) ? $fields['UF_ICON'] : null;
    }
}

$product = [
    'ID' => '7',
    '~ID' => '7',
    'NAME' => 'Набор &quot;Клетки&quot;',
    '~NAME' => 'Набор "Клетки"',
    'ITEM_PRICES' => [['RATIO_PRICE' => 120.0], ['RATIO_PRICE' => 100.0]],
    'ITEM_PRICE_SELECTED' => 1,
    'PROPERTIES' => ['BRAND' => ['VALUE' => 'Кубоград', '~VALUE' => 'Кубоград']],
];

// В catalog.section товар лежит в ITEMS, в catalog.element им является сам $arResult.
$section = ['ITEMS' => [$product]];
$element = $product;
$fromList = array_map(ProductView::fromComponent(...), $section['ITEMS'])[0];
$fromDetail = ProductView::fromComponent($element);
if (get_object_vars($fromList) !== get_object_vars($fromDetail) || $fromList->price !== 100.0) {
    throw new RuntimeException('Unexpected product projection.');
}

$sections = ['SECTIONS' => [['NAME' => 'Головоломки', '~NAME' => 'Головоломки', 'ELEMENT_CNT' => '12', 'UF_ICON' => 'tiles']]];
$category = array_map(SectionView::fromComponent(...), $sections['SECTIONS'])[0];

echo "{$fromList->name}, {$fromList->brand}, {$fromList->price}", PHP_EOL;
echo "{$category->name}: {$category->count}, {$category->icon}", PHP_EOL;
