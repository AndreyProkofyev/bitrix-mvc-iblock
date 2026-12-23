<?php

declare(strict_types=1);

use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Dto\IblockProperty;

require __DIR__ . '/../vendor/autoload.php';

final class ArticleView extends AbstractIblockEntityView
{
    protected const FIELD_NAMES = ['NAME'];

    public readonly string $name;

    #[IblockProperty('LABEL')]
    public readonly ?string $label;

    protected function __construct(array $fields)
    {
        $this->name = (string) $fields['NAME'];
        $this->label = is_string($fields['label'] ?? null) ? $fields['label'] : null;
    }
}

$article = ArticleView::fromComponent([
    'NAME' => 'PHP &amp; Bitrix',
    '~NAME' => 'PHP & Bitrix',
    'PROPERTIES' => ['LABEL' => ['VALUE' => 'Новости']],
]);

if ($article->name !== 'PHP & Bitrix' || $article->label !== 'Новости') {
    throw new RuntimeException('Unexpected component projection.');
}

echo $article->label . ' — ' . $article->name . PHP_EOL;
