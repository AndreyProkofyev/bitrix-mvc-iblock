# Bitrix MVC Iblock

`proand/bitrix-mvc-iblock` читает инфоблоки 1С-Битрикс и позволяет использовать один типизированный DTO для выборки из API, элемента `news.list` и результата `news.detail`. Библиотека умеет генерировать базовые модели по схеме инфоблока. Кеширование подключается явно.

## Установка и первый запуск

Нужны PHP ^8.1 с tokenizer и Composer. Для запросов к Битрикс и чтения схемы загрузите ядро с модулями main и iblock. Адаптер файлового кеша дополнительно требует `symfony/cache` версии 6.4 или новее.

Для проверки без Битрикс в клоне пакета выполните

```sh
composer install --no-dev
php examples/component.php
```

[Пример](examples/component.php) печатает `Новости — PHP & Bitrix`. Он читает исходное значение заголовка и свойство LABEL из одной строки компонента. Для вывода на HTML-странице экранируйте их в шаблоне.

Для установки через Composer выполните в каталоге приложения с `composer.json`

```sh
composer config repositories.mvc vcs https://github.com/AndreyProkofyev/bitrix-mvc-iblock.git
composer require proand/bitrix-mvc-iblock:0.0.1
vendor/bin/iblock-mvc --help
```

## Entity и DTO

После загрузки пролога Битрикс и Composer autoload контроллер может получить данные для шаблона так.

```php
use Proand\Bitrix\Iblock\Cache\BitrixTaggedCache;
use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Dto\IblockProperty;
use Proand\Bitrix\Iblock\Entity\AbstractIblockEntity;
use Proand\Bitrix\Iblock\Gateway\BitrixIblockGateway;

final class News extends AbstractIblockEntity
{
    protected const IBLOCK_CODE = 'content_news';
}

class NewsView extends AbstractIblockEntityView
{
    protected const FIELD_NAMES = ['NAME'];

    public readonly string $name;

    #[IblockProperty('LABEL')]
    public readonly ?string $label;

    protected function __construct(array $fields)
    {
        $this->name = (string) ($fields['NAME'] ?? '');
        $this->label = is_string($fields['label'] ?? null) ? $fields['label'] : null;
    }
}

$news = new News(
    gateway: new BitrixIblockGateway(anonymous: true),
    cachePort: new BitrixTaggedCache(),
);
$items = $news->list(select: ['ID', 'NAME', 'PROPERTY_LABEL'], limit: 10, cache: 300, dto: NewsView::class);
```

В шаблоне доступны `$item->name` и `$item->label`. Экранируйте значения в соответствии с контекстом вывода. При передаче `dto` ключ `PROPERTY_LABEL_VALUE` становится полем `LABEL`. Совпадение с именем стандартного поля вызывает исключение. Без `dto` Entity возвращает строки Gateway. `get(id: ...)` возвращает один элемент или `null`. `generator: true` откладывает создание DTO до обхода полученных строк.

Если данные уже выбрал штатный компонент, вызовите `NewsView::fromComponent($item)` для строки из `$arResult['ITEMS']` в `news.list` или `NewsView::fromComponent($arResult)` в `news.detail`. `FIELD_NAMES`, `PROPERTY_CODES` и атрибуты `IblockProperty` определяют проекцию. Она берёт исходное значение из `~`-ключа и сохраняет множественные значения, `0`, `false` и `null`. В шаблоне экранируйте значения при выводе.

`#[IblockProperty('LABEL')]` на публичном свойстве добавляет ключ `label` в массив маппинга для компонентов и Entity. Исходный ключ `LABEL` тоже доступен. Атрибут учитывается в списке проецируемых свойств компонента. В вызове Entity свойство по-прежнему указывается в `select`. Метаданные считываются один раз на класс за PHP-запрос. Присваивание и преобразование значения выполняются в конструкторе.

`fromArray()` принимает поля под каноническими ключами. `AbstractIblockEntity` приводит строки Gateway к этому формату перед созданием View. В наследнике можно переопределить `protected static function mapFields(array $fields, bool $fromComponent): array`, вызвать `parent::mapFields()` и дописать свою обработку. Этот метод вызывается на всех трёх путях чтения. Классы, которые напрямую реализуют `IblockEntityViewInterface`, продолжают получать нормализованный массив через `fromArray()`.

Указывайте тип через `IBLOCK_TYPE`, если код используется в нескольких типах инфоблоков. Gateway добавляет обязательные условия активности, даты активности и чтения. Передавайте фильтры из кода контроллера. Для параметров из HTTP задавайте допустимые поля и значения на стороне контроллера.

## Генерация моделей

`vendor/bin/iblock-mvc inspect --docroot=PATH --type=TYPE --code=CODE` читает схему существующего инфоблока. Команда `generate` с теми же параметрами и `--namespace=NAME --class=NAME --part=entity|dto` печатает один PHP-класс. Пакет генерирует `SELECT` и типизированный DTO со стандартными свойствами и ID привязок. Проверьте вывод через `php -l` перед переносом классов в PSR-4 каталоги приложения.

Для регулярно обновляемой модели используйте `sync` с параметрами `--output=PATH --class=BASE`. `--class` задаёт точное имя базового класса, например `NewsViewBase`. Создайте прикладной класс с `extends NewsViewBase` отдельно. При изменении схемы повторите `sync`. Для проверки расхождений используйте `sync --check`. Файл с несовпадающей отметкой генератора или ручными изменениями требует проверки перед заменой.

## Разрешение кода инфоблока

`IblockCodeMap::resolve($code, $type)` требует ровно одно совпадение. Когда отсутствие допустимо, например для необязательного блока на главной, используйте `find()`.

```php
$map = new \Proand\Bitrix\Iblock\Config\IblockCodeMap(new BitrixIblockGateway());
$id = $map->find('shops', 'content');
if ($id === null) {
    return [];
}
```

Дубли, пустой код или тип и ошибки источника остаются ошибками. При внешнем кешировании сохраняйте только успешное разрешение. Сбрасывайте метаданные при изменении инфоблока.

## Кеш и права

По умолчанию Gateway читает с правами текущего пользователя. Общий кеш в этом режиме обходится. При `anonymous: true` доступ определяется по группе «Все пользователи» даже при вызове из административной сессии.

- Поддерживаются только простые права `RIGHTS_MODE=S`. При запрете чтения результат пустой. При расширенных или неизвестных правах анонимное чтение выбрасывает `DomainException`, в том числе при прогретом кеше. Для таких ИБ используйте обычный Gateway.
- Entity проверяет `cacheScopeForIblock($id)` перед обращением к адаптеру. У `BitrixIblockGateway` метод `cacheScope()` без ID возвращает `null`. Для пользовательских шлюзов с одним общим контекстом по-прежнему действует `IblockGatewayInterface::cacheScope()`.
- Положительный TTL включает кеш при наличии адаптера и разрешённой области доступа. Пустая выборка доступного ИБ кешируется. TTL ограничивает задержку после наступления даты активности. При смене прав и изменениях в обход событий очищайте кеш данных через `$news->clearCache()` и отдельно сбрасывайте HTML компонентов.

Кеш Битрикс использует нативный тег инфоблока и собственный тег. Для очистки по событиям проекта можно вызвать `CachePortInterface::invalidate($iblockId)` по ID изменённого инфоблока. Для файлового адаптера установите `symfony/cache` и передайте каталог кеша вне корня сайта в `SymfonyFilesystemCache`. Очистку файлового кеша выполняют обработчики проекта.

## Границы Gateway

Gateway закрывает работу с Bitrix API для чтения. Контроллер управляет сценарием страницы. Запись, массовые операции и продуктовые сервисы остаются в своих классах, чтобы Gateway сохранял узкий API и не разрастался в God Facade.

## Проверки

```sh
composer install
composer validate --strict
composer test
composer analyse
composer rector:check
composer audit --locked
```

PHPStan проверяет src, пример и CLI на уровне 6. Объявления из `tests/Fixtures/bitrix.stub` нужны только анализатору. Проверки реального API, смены режима прав и инвалидации выполняются отдельно на тестовом БУС. [Изменения версии](CHANGELOG.md)
