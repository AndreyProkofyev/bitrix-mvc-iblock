<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Proand\Bitrix\Iblock\Codegen\GeneratedModelFile;
use Proand\Bitrix\Iblock\Codegen\ModelGenerator;

final class GeneratedModelFileTest extends TestCase
{
    private string $directory;

    private string $path;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/iblock-sync-test-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
        $this->path = $this->directory . '/NewsViewBase.php';
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }

        rmdir($this->directory);
    }

    public function testSyncRegeneratesTheBaseAfterASchemaChange(): void
    {
        $path = $this->path;
        $identity = hash('sha256', 'news-dto');
        $generator = new ModelGenerator();
        $schema = ['code' => 'news', 'type' => 'content', 'properties' => []];
        $first = $generator->generate($schema, __NAMESPACE__, 'NewsViewBase', 'dto', baseClass: true);
        $schema['properties'][] = ['code' => 'AUTHORS', 'type' => 'E', 'userType' => '', 'multiple' => true];
        $next = $generator->generate($schema, __NAMESPACE__, 'NewsViewBase', 'dto', baseClass: true);
        $file = new GeneratedModelFile();

        $this->assertSame("Created: {$path}", $file->sync($path, $identity, $first, check: false));
        $this->assertSame("Up to date: {$path}", $file->sync($path, $identity, $first, check: true));
        $initial = file_get_contents($path);
        try {
            $file->sync($path, $identity, $next, check: true);
            $this->fail('A new property must make the generated base outdated.');
        } catch (RuntimeException $runtimeException) {
            $this->assertStringContainsString('outdated', $runtimeException->getMessage());
        }
        $this->assertSame($initial, file_get_contents($path));
        $this->assertSame("Updated: {$path}", $file->sync($path, $identity, $next, check: false));
        $this->assertStringContainsString("public const PROPERTY_CODES = ['AUTHORS'];", (string) file_get_contents($path));
        $this->assertSame("Up to date: {$path}", $file->sync($path, $identity, $next, check: false));
    }

    public function testSyncRefusesToOverwriteAnUnmanagedFile(): void
    {
        file_put_contents($this->path, "<?php\n// Application View\n");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Refusing to overwrite an unmanaged or different model');
        (new GeneratedModelFile())->sync($this->path, hash('sha256', 'news'), "<?php\n\n// generated\n", check: false);
    }

    public function testSyncRefusesToOverwriteManualChangesInAGeneratedFile(): void
    {
        $file = new GeneratedModelFile();
        $identity = hash('sha256', 'news');
        $file->sync($this->path, $identity, "<?php\n\n// generated\n", check: false);
        file_put_contents($this->path, "// edits\n", FILE_APPEND);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Generated model has manual changes');
        $file->sync($this->path, $identity, "<?php\n\n// new schema\n", check: false);
    }
}
