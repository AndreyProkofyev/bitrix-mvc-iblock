# Примеры

В вымышленной игре проходят туры с головоломками. Два варианта списка, карточки и блока на главной работают на одних фикстурах. Пример поиска объединяет страницы игры, авторов и туры в общей выдаче.

```sh
composer install --no-dev
php examples/events/run.php
```

Битрикс для запуска не нужен, данные вымышлены.

## Задача

Тур хранится в инфоблоке `events`, авторы задач — в `authors`. Правило закрытия записи нужно списку туров, карточке, главной и поиску.

- Лабиринт и мозаика выделяются разным цветом.
- После даты окончания регистрации к названию добавляется «[Регистрация завершена]», а в списке и карточке пропадает запись на событие.

## Кейс 1. Существующий шаблон на массивах

В исходном шаблоне правило скопировано в каждое место вывода. Нативный код тоже позволяет вынести его в общую функцию и загрузить авторов одним GetList по ID.

**Список**, [`before/result_modifier.php`](events/before/result_modifier.php)

```php
foreach ($arResult['ITEMS'] as $key => $arItem) {
    if (!empty($arItem['PROPERTIES']['REGISTER_UNTIL']['VALUE'])) {
        if (strtotime($arItem['PROPERTIES']['REGISTER_UNTIL']['VALUE'] . ' 23:59:59') < time()) {
            $arResult['ITEMS'][$key]['CLOSED'] = 'Y';
            $arResult['ITEMS'][$key]['NAME'] = '[Регистрация завершена] ' . $arItem['NAME'];
        }
    }
}
```

**Карточка**, [`before/detail/result_modifier.php`](events/before/detail/result_modifier.php)

```php
if (!empty($arResult['PROPERTIES']['REGISTER_UNTIL']['VALUE'])) {
    if (strtotime($arResult['PROPERTIES']['REGISTER_UNTIL']['VALUE'] . ' 23:59:59') < time()) {
        $arResult['CLOSED'] = 'Y';
        $arResult['NAME'] = '[Регистрация завершена] ' . $arResult['NAME'];
    }
}
```

**Главная**, [`before/main_event.php`](events/before/main_event.php)

```php
if (!empty($arEvent['PROPERTY_REGISTER_UNTIL_VALUE'])) {
    if (strtotime($arEvent['PROPERTY_REGISTER_UNTIL_VALUE'] . ' 23:59:59') < time()) {
        $arEvent['NAME'] = '[Регистрация завершена] ' . $arEvent['NAME'];
    }
}
```

Одно правило, три копии и три формы массива. Выбор цвета скопирован так же. Если исправить две копии из трёх, сайт продолжит работать, и ошибку заметит посетитель.

Шаблоны: [список](events/before/template.php), [карточка](events/before/detail/template.php).

## Кейс 2. С пакетом

### Шаг 1. Поля описывает генератор

```sh
vendor/bin/iblock-mvc sync --docroot=PATH --type=content --code=events \
  --namespace='App\Generated' --class=EventViewBase --part=dto \
  --output=local/classes/Generated/EventViewBase.php
```

Команда читает схему инфоблока и создаёт [`EventViewBase`](events/local/classes/Generated/EventViewBase.php). Этот файл не пишут и не правят руками.

```php
abstract class EventViewBase extends AbstractIblockEntityView
{
    public const PROPERTY_CODES = ['EVENT_TYPE', 'CITY', 'REGISTER_UNTIL', 'TAGS', 'AUTHORS'];

    public readonly string $name;
    public readonly ?string $propertyRegisterUntil;
    /** @var list<int> */
    public readonly array $propertyAuthors;
    // остальные поля и преобразование типов
}
```

> **Из прикладного кода уходит ручной разбор полей.** Генератор объявляет типизированные свойства и готовит преобразование одиночных и множественных значений. Пакет разбирает `VALUE` и `~VALUE`. Разработчик пишет правила игры и использует готовые поля модели.

### Шаг 2. Руками пишутся только правила

[`EventView`](events/local/classes/View/EventView.php) наследует сгенерированные поля. В нём остаётся то, чего генератор знать не может.

Включите проверку полноты данных в прикладном классе. Пустая дата разрешает запись, ошибка формата закрывает её. На границе суток используется часовой пояс переданного времени.

```php
final class EventView extends EventViewBase
{
    public const REQUIRE_LOADED_FIELDS = true;

    public function isRegistrationOpen(DateTimeImmutable $now = new DateTimeImmutable()): bool
    {
        if ($this->propertyRegisterUntil === null || $this->propertyRegisterUntil === '') {
            return true;
        }

        if (str_contains($this->propertyRegisterUntil, "\0")) {
            return false;
        }
        $day = DateTimeImmutable::createFromFormat('!d.m.Y', $this->propertyRegisterUntil, $now->getTimezone());

        return $day !== false && $day->format('d.m.Y') === $this->propertyRegisterUntil && $now < $day->modify('+1 day');
    }

    public function titleHtml(): string
    {
        return htmlspecialchars($this->title());
    }

    public function title(): string
    {
        return ($this->isRegistrationOpen() ? '' : '[Регистрация завершена] ') . $this->name;
    }
}
```

Два класса нужны, чтобы повторный `sync` обновлял поля и не трогал правила.

### Шаг 3. Шаблоны становятся тонкими

**Список.** [`result_modifier.php`](events/local/templates/.default/components/bitrix/news.list/events/result_modifier.php) превращает массивы в объекты и загружает авторов одной выборкой.

```php
$events = array_map(EventView::fromComponent(...), array_values($arResult['ITEMS']));
$arResult['CARDS'] = (new EventCards(Content::authors()))->build($events);
```

[`template.php`](events/local/templates/.default/components/bitrix/news.list/events/template.php) выводит готовые ответы модели.

```php
<?php foreach ($arResult['CARDS'] as $card): ?>
    <?php $event = $card->event; ?>
    <article class="event event--<?= $event->cssClass() ?>">
        <h2><a href="<?= $event->url() ?>"><?= $event->titleHtml() ?></a></h2>
        <!-- город, анонс, теги, авторы -->
        <?php if ($event->isRegistrationOpen()): ?>
            <a class="event__register" href="<?= $event->url() ?>#register">Зарегистрироваться</a>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
```

**Карточка.** Весь [`result_modifier.php`](events/local/templates/.default/components/bitrix/news.detail/event/result_modifier.php) занимает одну строку.

```php
$arResult['EVENT'] = EventView::fromComponent($arResult);
```

[`template.php`](events/local/templates/.default/components/bitrix/news.detail/event/template.php) вызывает те же методы.

```php
<article class="event-page event--<?= $event->cssClass() ?>">
    <h1><?= $event->titleHtml() ?></h1>
    <p><?= $event->previewHtml() ?></p>
    <?php if ($event->isRegistrationOpen()): ?>
        <form id="register" method="post"><button>Зарегистрироваться</button></form>
    <?php endif; ?>
</article>
```

**Главная.** [`main_event.php`](events/www/include/main_event.php) обходится без компонента. Entity возвращает тот же `EventView`.

```php
<aside class="main-event event--<?= $event->cssClass() ?>">
    <a href="<?= $event->url() ?>"><?= $event->titleHtml() ?></a>
</aside>
```

## Что меняется

**AS IS.** Правила живут в каждом месте вывода.

```mermaid
flowchart LR
    IB[(Инфоблок)]
    IB --> L["news.list<br/>массив ITEMS"] --> R1["Правила<br/>копия 1"] --> T1["Список"]
    IB --> D["news.detail<br/>массив arResult"] --> R2["Правила<br/>копия 2"] --> T2["Карточка"]
    IB --> G["GetList<br/>ключи PROPERTY_*_VALUE"] --> R3["Правила<br/>копия 3"] --> T3["Главная"]
    classDef copy fill:#fde2e1,stroke:#c0392b,color:#222
    class R1,R2,R3 copy
```

**TO BE.** Правила живут в одной модели, а её поля обновляет команда.

```mermaid
flowchart LR
    IB[(Инфоблок)] --> C["news.list / news.detail"]
    IB --> E["Entity"]
    Q["search.page"] -->|ID найденных туров| E
    C --> P["Проверка загруженных полей"]
    E --> P
    P --> V["EventView: правила игры"]
    IB -. "sync" .-> B["EventViewBase: поля и типы"]
    B -. "наследование" .-> V
    V --> T1["Список"]
    V --> T2["Карточка"]
    V --> T3["Главная"]
    Q -->|Выдача из индекса| T4["Страница результатов поиска"]
    V -->|Данные и правила для туров| T4
    classDef gen fill:#e3e8ef,stroke:#5b6b7f,color:#222
    classDef rule fill:#dff3e3,stroke:#2e8b57,color:#222
    class B gen
    class V rule
```

Красным отмечены копии, которые правят вручную. Серое создаёт генератор. Зелёное пишет разработчик, один раз на инфоблок.

Цена подхода: на старте кода больше, чем в нативном варианте. Появляются модель, Entity и контроллер.

### Одна модель для списка и карточки

Лишних запросов общая модель не создаёт. Что читать из базы, решает `select` у Entity и `FIELD_CODE` с `PROPERTY_CODE` у компонента. Свойства `news.list` и так читает все сразу, если указано хотя бы одно.

- **Выбирайте все поля, нужные модели.** Строгий `EventView` проверяет наличие ключей до преобразования. Забытый `REGISTER_UNTIL` вызывает исключение с именем класса и кодом свойства. Пустая дата в загруженном свойстве разрешает запись. Компонент получает константы View, выборка Entity использует `Event::SELECT`.
- **Тяжёлые поля держите отдельно.** `DETAIL_TEXT` нужен только карточке. Заведите для неё класс, который содержит `EventView` и добавляет текст. Правила останутся в одном месте, а список не будет читать лишнее.

## Когда это окупается

Подход окупается на изменениях, когда одни данные показаны в нескольких местах.

| Пришла правка | Исходный шаблон примера | С пакетом |
| --- | --- | --- |
| Закрывать регистрацию на день раньше | 3 файла, 3 формы массива | 1 метод `isRegistrationOpen()` |
| Добавить тип «Домино» со своим цветом | 3 файла | 1 файл `EventType` |
| Добавить свойство `SEATS` | Дописать код в параметры каждого компонента и в `select`, затем проверки в шаблонах | Повторить `sync` для модели и Entity. Поле доступно везде, остаётся вывести его |
| Показать событие в четвёртом месте | Четвёртая копия правил | Новый шаблон, правила уже есть |
| Добавили свойство с кодом | Обновить прикладную выборку | `sync --check` с доступом к схеме обнаружит устаревшие базы |

После появления `SEATS` команда сама меняет в модели три строки.

```diff
-    public const PROPERTY_CODES = ['EVENT_TYPE', 'CITY', 'REGISTER_UNTIL', 'TAGS', 'AUTHORS'];
+    public const PROPERTY_CODES = ['EVENT_TYPE', 'CITY', 'REGISTER_UNTIL', 'TAGS', 'AUTHORS', 'SEATS'];
+    public readonly ?float $propertySeats;
+        $this->propertySeats = PropertyValue::number($fields['SEATS'] ?? null);
```

Контроллер берёт `PROPERTY_CODES` из модели, поэтому компоненты начинают запрашивать новое свойство без правок.

**Когда не окупается.** Если список показан в одном месте, выводит пару полей и не содержит правил, оставьте нативный шаблон. Слой можно добавить позже, начав с одного `result_modifier.php`.

## Кеш обновляется сам

Включите управляемый кеш: «Настройки → Настройки продукта → Автокеширование → Управляемый кеш». Компоненты вызывайте с `CACHE_TYPE => 'A'`, как в [`EventController`](events/local/classes/Controller/EventController.php). После этого редактор сохраняет событие в административной части, и страницы обновляются без ручной очистки и без ожидания `CACHE_TIME`.

| Что закешировано | Кто ставит тег инфоблока |
| --- | --- |
| Список и карточка событий | Ядро, при выборке элементов внутри компонента |
| Авторы в списке событий | `result_modifier.php` добавляет тег второго инфоблока к HTML списка |
| Блок на главной через Entity | Пакет, адаптер `BitrixTaggedCache` |

### Переименование автора в другом инфоблоке

У тура «Квадраты & круги» свойство `AUTHORS` хранит ID автора «Контур» из инфоблока `authors`. В базе тур знает только ID. В HTML списка уже напечатано имя автора, поэтому кеш списка зависит от двух инфоблоков: `events` и `authors`.

Полный [`result_modifier.php`](events/local/templates/.default/components/bitrix/news.list/events/result_modifier.php) выполняется при заполнении кеша компонента. Он регистрирует тег `authors`, загружает авторов одной выборкой и передаёт карточки в [шаблон](events/local/templates/.default/components/bitrix/news.list/events/template.php).

```php
<?php

declare(strict_types=1);

use App\Content;
use App\Entity\Author;
use App\Query\EventCards;
use App\View\EventView;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array{ITEMS: array<array-key, array<string, mixed>>} $arResult */

// HTML списка зависит и от авторов, поэтому кеш компонента получает тег их инфоблока.
CIBlock::registerWithTagCache(Content::iblockId(Author::IBLOCK_CODE, Author::IBLOCK_TYPE));

$events = array_map(EventView::fromComponent(...), array_values($arResult['ITEMS']));
$arResult['CARDS'] = (new EventCards(Content::authors()))->build($events);
```

**Как повторить на Битрикс**

1. [Перенесите пример](#перенос-в-проект) и подготовьте инфоблоки `events` и `authors`. Создайте автора «Контур» и укажите его в свойстве `AUTHORS` тура «Квадраты & круги».
2. Откройте `/events/index.php` дважды в гостевой сессии с включённым кешем. В списке должно быть имя «Контур».
3. В админке инфоблока `authors` переименуйте автора в «Пиксель». Откройте тот же URL в той же гостевой сессии. В списке появится «Пиксель». Тур при этом сохранять не нужно.

Этот сценарий проверен на ядре 1С-Битрикс. Повторный показ списка до изменения использовал кеш компонента, а после переименования список вывел новое имя. `run.php` без Битрикс проверяет сборку карточек. Сброс HTML-кеша проверяется на ядре.

В `init.php` примера подключён `IblockCacheInvalidator`. Он обрабатывает оба метода записи свойств, включая `SetPropertyValuesEx()`. Прогретые список, карточка и блок на главной получают новую дату после записи.

- **Данные не менялись, прошло время.** Регистрация закрывается по дате, а в кеше лежит готовый HTML. Он обновится после истечения `CACHE_TIME`, поэтому в примере стоит 3600 секунд.
- **Импорт с подавлением сброса или прямой SQL.** После окончания записи включите сброс и вызовите `CIBlock::clearIblockTagCache($iblockId)` и `invalidate($iblockId)` у используемых адаптеров по каждому затронутому ИБ.

## Поиск по сайту

На [странице поиска](events/www/search/index.php) запрос принимает штатный `bitrix:search.page`. Для повторения на своём сайте включите модуль поиска, индексирование нужных инфоблоков и страниц, затем обновите индекс. [Шаблон](events/local/templates/.default/components/bitrix/search.page/site/template.php) оставляет поиску сортировку и навигацию. Модификатор догружает модели туров с одной страницы по уникальным ID. Страницы правил, авторы задач и разделы сохраняют свои ссылки и подсветку. Для поиска из административной сессии с персональными правами задайте соответствующий Gateway.

## Что проверяет `run.php`

- Список, карточка и блок на главной в двух вариантах совпадают по разметке и тексту.
- Авторы читаются одной выборкой вместо шести.
- Модель одинакова в списке, карточке и Entity.
- В смешанной выдаче проверяются порядок, совпадающие ID разных источников, раздел, исчезнувший тур и подсветка.
- Пустая дата, неверная дата и смена суток проверяются с фиксированным временем.
- Лимит и фильтр по городу меняются параметрами, шаблон остаётся прежним.

То же сравнение трёх мест вывода выполнено на ядре 1С-Битрикс (main 26.1100.0) с настоящими инфоблоками, правами и кешем.

## Другие примеры

| Команда | Что показывает |
| --- | --- |
| `php examples/view-from-result.php` | Минимальный View из одной строки компонента |
| `php examples/product-and-section-views.php` | Товар с ценой для `catalog.section` и `catalog.element`, раздел для `catalog.section.list` |

## Перенос в проект

- Каталоги `local` и `www` повторяют структуру сайта.
- `support` и `www/bitrix` в проект не переносите. Это тестовая замена ядра (stubs): классы и функции с теми же именами и вызовами, что в Битрикс, но с данными из памяти. Реализована только та часть API, которая нужна примеру. На сайте их место занимает настоящее ядро.
- `MemoryGateway` реализует контракт пакета `IblockGatewayInterface`. На сайте тот же контракт выполняет `BitrixIblockGateway`.
- В `init.php` подключите Composer autoload и вызовите `Content::boot()`, как в [примере](events/local/php_interface/init.php). Анонимный Gateway требует простых прав инфоблока.
- Параметры компонентов собраны в [`EventController`](events/local/classes/Controller/EventController.php), [страница раздела](events/www/events/index.php) только вызывает его.
- `EventType` сопоставляет текст значения списка. При переименовании значения в административной части обновите enum.
