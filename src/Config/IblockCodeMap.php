<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Config;

use InvalidArgumentException;
use RuntimeException;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;

final class IblockCodeMap
{
    public function __construct(private readonly IblockGatewayInterface $gateway)
    {
    }

    public function resolve(string $code, ?string $type = null): int
    {
        $id = $this->find($code, $type);
        if ($id === null) {
            $description = $type === null ? $code : "{$type}/{$code}";
            throw new RuntimeException("Iblock '{$description}' was not found.");
        }

        return $id;
    }

    /** Only an absent iblock returns null. Ambiguity and query errors propagate. */
    public function find(string $code, ?string $type = null): ?int
    {
        if (trim($code) === '' || ($type !== null && trim($type) === '')) {
            throw new InvalidArgumentException('Iblock code and type must be non-empty.');
        }

        $ids = $this->gateway->findIblockIds(code: $code, type: $type);
        if (count($ids) > 1) {
            $description = $type === null ? $code : "{$type}/{$code}";
            throw new RuntimeException("Iblock '{$description}' is ambiguous. Use a unique code and type.");
        }

        return $ids[0] ?? null;
    }
}
