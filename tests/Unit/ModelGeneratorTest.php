<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Iblock\Codegen\ModelGenerator;
use Proand\Bitrix\Iblock\Codegen\PropertyValue;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;

final class ModelGeneratorTest extends TestCase
{
    public function testAnIdOutsideTheIntegerRangeDoesNotBecomeAnotherElement(): void
    {
        $this->assertNull(PropertyValue::id(PHP_INT_MAX . '0'));
        $this->assertSame(PHP_INT_MAX, PropertyValue::id((string) PHP_INT_MAX));
        $this->assertSame(42, PropertyValue::id('00042'));
        $this->assertNull(PropertyValue::id('000'));
    }

    public function testGeneratedBaseClassCanBeNamedLikeTheConversionHelper(): void
    {
        $source = (new ModelGenerator())->generate([
            'code' => 'news',
            'type' => 'content',
            'properties' => [
                ['code' => 'LINKS', 'type' => 'E', 'userType' => '', 'multiple' => true],
            ],
        ], __NAMESPACE__ . '\\Generated', 'PropertyValue', 'dto', baseClass: true);

        $this->assertStringNotContainsString('use Proand\\Bitrix\\Iblock\\Codegen\\PropertyValue;', $source);
        $this->loadGeneratedClass($source);
        $this->assertTrue(class_exists(Generated\PropertyValue::class));
    }

    public function testGeneratedModelsWorkWithEntityAndComponents(): void
    {
        $schema = [
            'code' => 'content_news',
            'type' => 'lab_content',
            'properties' => [
                ['code' => 'featured', 'type' => 'N', 'userType' => '', 'multiple' => false],
                ['code' => 'AUTHORS', 'type' => 'E', 'userType' => '', 'multiple' => true],
                ['code' => 'KIND', 'type' => 'L', 'userType' => '', 'multiple' => false],
                ['code' => 'TAGS', 'type' => 'S', 'userType' => '', 'multiple' => true],
                ['code' => 'DATE', 'type' => 'S', 'userType' => 'Date', 'multiple' => false],
                ['code' => 'PICTURE', 'type' => 'F', 'userType' => '', 'multiple' => false],
                ['code' => 'SECTION', 'type' => 'G', 'userType' => '', 'multiple' => false],
                ['code' => 'DATA', 'type' => 'S', 'userType' => 'HTML', 'multiple' => false],
            ],
        ];
        $generator = new ModelGenerator();
        $entity = $generator->generate($schema, __NAMESPACE__, 'GeneratedNews', 'entity');
        $source = $generator->generate($schema, __NAMESPACE__, 'GeneratedNews', 'dto');
        $this->assertStringContainsString("'PROPERTY_FEATURED'", $entity);
        $this->assertStringContainsString("'PROPERTY_AUTHORS'", $entity);

        $this->loadGeneratedClass($entity);
        $this->loadGeneratedClass($source);

        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->expects($this->once())->method('findIblockIds')->with('content_news', 'lab_content')->willReturn([17]);
        $gateway->expects($this->once())->method('fetchElements')
            ->with(17, ['SORT' => 'ASC', 'ID' => 'ASC'], ['ID' => 10], GeneratedNews::SELECT, 1)
            ->willReturn([[
                'ID' => '10',
                'NAME' => 'News',
                'PROPERTY_FEATURED_VALUE' => '0',
                'PROPERTY_AUTHORS_VALUE' => ['42', false, '7'],
                'PROPERTY_KIND_VALUE' => 'Release',
                'PROPERTY_TAGS_VALUE' => 'Tag',
                'PROPERTY_DATE_VALUE' => '01.12.2026',
                'PROPERTY_PICTURE_VALUE' => '3',
                'PROPERTY_SECTION_VALUE' => '0',
                'PROPERTY_DATA_VALUE' => ['TEXT' => 'raw', 'TYPE' => 'text'],
            ]]);
        $view = (new GeneratedNews($gateway))->get(10, select: GeneratedNews::SELECT, dto: GeneratedNewsView::class);
        $this->assertInstanceOf(GeneratedNewsView::class, $view);
        $this->assertEqualsWithDelta(0.0, $view->propertyFeatured, PHP_FLOAT_EPSILON);
        $this->assertSame([42, 7], $view->propertyAuthors);
        $this->assertSame('Release', $view->propertyKind);
        $this->assertSame(['Tag'], $view->propertyTags);
        $this->assertSame('01.12.2026', $view->propertyDate);
        $this->assertSame(3, $view->propertyPicture);
        $this->assertNull($view->propertySection);
        $this->assertSame(['TEXT' => 'raw', 'TYPE' => 'text'], $view->propertyData);

        $componentView = GeneratedNewsView::fromComponent([
            'ID' => '10',
            'NAME' => 'News',
            'PROPERTIES' => [
                'FEATURED' => ['VALUE' => '1', '~VALUE' => '0'],
                'AUTHORS' => ['VALUE' => ['42', false, '7']],
                'KIND' => ['VALUE' => 'Release'],
                'TAGS' => ['VALUE' => 'Tag'],
                'DATE' => ['VALUE' => '01.12.2026'],
                'PICTURE' => ['VALUE' => '3'],
                'DATA' => ['VALUE' => ['TEXT' => 'raw', 'TYPE' => 'text']],
            ],
        ]);
        $this->assertSame(get_object_vars($view), get_object_vars($componentView));

        $emptyView = GeneratedNewsView::fromComponent([]);
        $this->assertNull($emptyView->propertyFeatured);
        $this->assertSame([], $emptyView->propertyAuthors);
        $this->assertSame([], $emptyView->propertyTags);
    }

    public function testALowerCasePropertyCodeIsReadFromComponentsAndEntityRows(): void
    {
        $source = (new ModelGenerator())->generate([
            'code' => 'events',
            'type' => 'content',
            'properties' => [
                ['code' => 'event_type', 'type' => 'L', 'userType' => '', 'multiple' => false],
            ],
        ], __NAMESPACE__, 'LowerCaseEvent', 'dto');
        $this->loadGeneratedClass($source);

        // Bitrix components key PROPERTIES by the code exactly as it is stored in the iblock.
        $fromComponent = LowerCaseEventView::fromComponent([
            'PROPERTIES' => ['event_type' => ['VALUE' => 'Maze', '~VALUE' => 'Maze']],
        ]);
        $fromEntity = LowerCaseEventView::fromArray(['EVENT_TYPE' => 'Maze']);

        $this->assertSame('Maze', $fromComponent->propertyEventType);
        $this->assertSame('Maze', $fromEntity->propertyEventType);
    }

    public function testTheGeneratorRejectsAPropertyThatCollidesWithAField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Property code NAME collides with a Bitrix element field.');

        (new ModelGenerator())->generate([
            'code' => 'content_news',
            'type' => 'lab_content',
            'properties' => [
                ['code' => 'name', 'type' => 'S', 'userType' => '', 'multiple' => false],
            ],
        ], __NAMESPACE__, 'ConflictingNews', 'dto');
    }

    public function testTheGeneratorRejectsAReservedBaseClassName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Reserved PHP class name 'int'.");

        (new ModelGenerator())->generate([
            'code' => 'content_news',
            'type' => 'lab_content',
            'properties' => [],
        ], __NAMESPACE__, 'int', 'dto', baseClass: true);
    }

    private function loadGeneratedClass(string $source): void
    {
        $file = tempnam(sys_get_temp_dir(), 'iblock-model-');
        $this->assertNotFalse($file);
        try {
            file_put_contents($file, $source);
            require $file;
        } finally {
            unlink($file);
        }
    }
}
