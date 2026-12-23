<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Codegen;

use Bitrix\Iblock\PropertyTable;
use Proand\Bitrix\Iblock\Config\IblockCodeMap;
use Proand\Bitrix\Iblock\Gateway\BitrixIblockGateway;

final class BitrixSchemaReader
{
    /**
     * @return array{
     *     type: string,
     *     code: string,
     *     id: int,
     *     properties: list<array{
     *         code: string, name: string, type: string, userType: string, multiple: bool, linkIblockId: int|null
     *     }>
     * }
     */
    public function read(string $type, string $code): array
    {
        $id = (new IblockCodeMap(new BitrixIblockGateway()))->resolve($code, $type);
        $rows = PropertyTable::getList([
            'select' => ['CODE', 'NAME', 'PROPERTY_TYPE', 'USER_TYPE', 'MULTIPLE', 'LINK_IBLOCK_ID'],
            'filter' => ['=IBLOCK_ID' => $id, '=ACTIVE' => 'Y'],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ]);

        $properties = [];
        while ($row = $rows->fetch()) {
            $properties[] = [
                'code' => (string) $row['CODE'],
                'name' => (string) $row['NAME'],
                'type' => (string) $row['PROPERTY_TYPE'],
                'userType' => (string) $row['USER_TYPE'],
                'multiple' => $row['MULTIPLE'] === 'Y',
                'linkIblockId' => (int) $row['LINK_IBLOCK_ID'] ?: null,
            ];
        }

        return ['type' => $type, 'code' => $code, 'id' => $id, 'properties' => $properties];
    }
}
