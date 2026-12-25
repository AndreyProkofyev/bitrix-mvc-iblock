<?php

declare(strict_types=1);

use App\Content;
use App\Controller\EventController;
use App\Entity\Event;
use App\View\EventView;
use Examples\Support\Fixtures;
use Examples\Support\MemoryGateway;

require __DIR__ . '/../../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    foreach (['App\\' => '/local/classes/', 'Examples\\Support\\' => '/support/'] as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            require __DIR__ . $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        }
    }
});
require __DIR__ . '/support/bitrix.php';

$_SERVER['DOCUMENT_ROOT'] = __DIR__ . '/www';
$APPLICATION = new CMain();
Content::boot(new MemoryGateway());

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException("Failed: {$message}");
    }
    echo "OK  {$message}", PHP_EOL;
};
$render = static function (callable $output): string {
    Fixtures::$calls = [];
    ob_start();
    $output();

    return trim((string) preg_replace('/\s+/u', ' ', (string) ob_get_clean()));
};

$params = [
    'IBLOCK_ID' => Fixtures::EVENTS,
    'NEWS_COUNT' => 10,
    'FIELD_CODE' => EventView::FIELD_NAMES,
    'PROPERTY_CODE' => EventView::PROPERTY_CODES,
];
$source = CMain::result('bitrix:news.list', $params);

// 1. Один и тот же $arResult проходит через шаблон на массивах и через View.
$before = $render(static function () use ($source): void {
    $arResult = $source;
    require __DIR__ . '/before/result_modifier.php';
    require __DIR__ . '/before/template.php';
});
$callsBefore = count(Fixtures::$calls);

$controller = new EventController(application: $APPLICATION);
$after = $render(static fn () => $controller->list());
$callsAfter = count(Fixtures::$calls);

// Текст в HTML допускает буквальный апостроф и одиночный &. View кодирует их при подготовке к выводу.
$sameText = static fn (string $html): string => str_replace(['&#039;', '&amp;'], ["'", '&'], $html);
$check($sameText($before) === $sameText($after), 'разметка и текст шаблона на массивах и шаблона с View совпадают');
$check($callsBefore === 6 && $callsAfter === 1, "выборок авторов было {$callsBefore}, стало {$callsAfter}");

$check($sameText($render(static function () use ($params): void {
    $arResult = CMain::result('bitrix:news.detail', [...$params, 'ELEMENT_CODE' => 'paths']);
    require __DIR__ . '/before/detail/result_modifier.php';
    require __DIR__ . '/before/detail/template.php';
})) === $sameText($render(static fn () => $controller->detail(code: 'paths'))), 'карточки двух вариантов совпадают');
$check($sameText($render(static function (): void {
    require __DIR__ . '/before/main_event.php';
})) === $sameText($render(static function (): void {
    require __DIR__ . '/www/include/main_event.php';
})), 'блоки для главной двух вариантов совпадают');

// 2. Модель одинакова в списке, в карточке и при чтении через Entity.
$list = get_object_vars(EventView::fromComponent($source['ITEMS'][0]));
$detail = get_object_vars(EventView::fromComponent(CMain::result('bitrix:news.detail', [...$params, 'ELEMENT_CODE' => 'tiles'])));
$entity = Content::events()->get(10, select: Event::SELECT, dto: EventView::class);
$check($entity instanceof EventView && $list === $detail && $list === get_object_vars($entity), 'EventView одинаков в news.list, news.detail и Entity');

// 3. Поведение страниц меняется параметрами, шаблоны остаются прежними.
$check(substr_count($render(static fn () => $controller->list(limit: 2)), '<article') === 2, 'блок на главной выводит два события тем же шаблоном');
$check(substr_count($render(static fn () => $controller->list(city: 'Ромбоград')), '<article') === 1, 'фильтр по городу задаёт контроллер');

$_GET = [];
$page = $render(static function () use ($APPLICATION): void {
    require __DIR__ . '/www/events/index.php';
});
$check(str_contains($page, '<aside') && substr_count($page, '<article') === 3, 'страница раздела собрана из включаемой области и списка');

$_GET = ['code' => 'paths'];
$page = $render(static function () use ($APPLICATION): void {
    require __DIR__ . '/www/events/detail.php';
});
$check(str_contains($page, '[Регистрация завершена] Три тропы') && !str_contains($page, '<form'), 'карточка применяет то же правило регистрации');

// Поисковый индекс содержит элементы разных ИБ, разделы и статические страницы.
$hit = static fn (string $module, int $block, string $item, string $title): array => [
    'MODULE_ID' => $module, 'PARAM2' => $block, 'ITEM_ID' => $item,
    'URL' => '/result/', 'TITLE_FORMATED' => $title, 'BODY_FORMATED' => 'Найден <b>текст</b>',
];
$search = [
    $hit('main', 0, '10', 'О компании'),
    $hit('iblock', Fixtures::EVENTS, '11', 'Старый заголовок'),
    $hit('iblock', Fixtures::AUTHORS, '11', 'Карточка другого ИБ'),
    $hit('iblock', Fixtures::EVENTS, 'S11', 'Раздел'),
    $hit('iblock', Fixtures::EVENTS, '999', 'Удалённое событие'),
    $hit('iblock', Fixtures::EVENTS, '10', 'Событие'),
];
$searchTemplate = __DIR__ . '/local/templates/.default/components/bitrix/search.page/site';
$arResult = ['SEARCH' => $search];
Fixtures::$calls = [];
require $searchTemplate . '/result_modifier.php';
$check(count(Fixtures::$calls) === 1 && array_keys($arResult['SEARCH']) === [0, 1, 2, 3, 5], 'смешанный поиск сохраняет порядок и загружает события одной выборкой');
$html = $render(static function () use ($arResult, $searchTemplate): void {
    foreach ($arResult['SEARCH'] as $hit) {
        require $searchTemplate . '/hit.php';
    }
});
$check(str_contains($html, '[Регистрация завершена] Три') && str_contains($html, 'Карточка другого ИБ')
    && str_contains($html, 'О компании') && str_contains($html, 'Раздел') && substr_count($html, '<b>текст</b>') === 5,
    'события используют правило карточки, остальные источники и подсветку выводит поиск');

$fields = ['ID' => 1, 'CODE' => 'demo', 'NAME' => 'Demo', 'PREVIEW_TEXT' => ''] + array_fill_keys(EventView::PROPERTY_CODES, null);
$open = static fn (?string $date, string $now): bool => EventView::fromArray(['REGISTER_UNTIL' => $date] + $fields)
    ->isRegistrationOpen(new DateTimeImmutable($now));
$check($open('', '2026-03-01') && $open(null, '2026-03-01') && !$open('n/a', '2026-03-01')
    && !$open('31.02.2026', '2026-03-01') && $open('28.02.2026', '2026-02-28T23:59:59+03:00')
    && !$open('28.02.2026', '2026-03-01T00:00:00+03:00'), 'пустая дата, ошибка формата и граница суток');
