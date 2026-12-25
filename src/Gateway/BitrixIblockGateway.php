<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Gateway;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use CIBlock;
use CIBlockElement;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Proand\Bitrix\Iblock\Contract\IblockCacheScopeInterface;

final class BitrixIblockGateway implements IblockCacheScopeInterface
{
    private bool $omitMissingProperties = false;

    public function __construct(private readonly bool $anonymous = false)
    {
    }

    /** Keep absent keys observable when hydrating a strict View. */
    public function forStrictProjection(): self
    {
        $gateway = clone $this;
        $gateway->omitMissingProperties = true;

        return $gateway;
    }

    /**
     * @return list<int>
     */
    public function findIblockIds(string $code, ?string $type = null): array
    {
        $this->includeIblock();
        $filter = ['=CODE' => $code];
        if ($type !== null) {
            $filter['=IBLOCK_TYPE_ID'] = $type;
        }

        $result = IblockTable::getList(['select' => ['ID'], 'filter' => $filter, 'limit' => 2]);
        $ids = [];
        while ($row = $result->fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    public function cacheScope(): ?string
    {
        // Without an iblock ID we cannot check the permission mode.
        return null;
    }

    public function cacheScopeForIblock(int $iblockId): ?string
    {
        if (!$this->anonymous) {
            return null;
        }

        $this->includeIblock();

        return $this->guestCanRead($iblockId) ? 'bitrix-guest-simple-v1' : null;
    }

    public function fetchElements(
        int $iblockId,
        array $order,
        array $filter,
        array $select,
        ?int $limit,
    ): array {
        $this->includeIblock();

        $fields = ['ID', 'IBLOCK_ID'];
        $properties = [];
        foreach ($select as $name) {
            if (!is_string($name) || $name === '') {
                throw new InvalidArgumentException('Select expects a list of field names.');
            }

            if (str_starts_with(strtoupper($name), 'PROPERTY_')) {
                if (preg_match('/^PROPERTY_([A-Z0-9_]+)$/Di', $name, $match) !== 1) {
                    throw new InvalidArgumentException('Select properties by their symbolic codes.');
                }
                $properties[] = $match[1];
            } else {
                $fields[] = $name;
            }
        }

        $queryFilter = [
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_ACTIVE' => 'Y',
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
            'MIN_PERMISSION' => 'R',
        ];
        if ($this->anonymous) {
            if (!$this->guestCanRead($iblockId)) {
                return [];
            }
            $queryFilter['CHECK_PERMISSIONS'] = 'N';
            unset($queryFilter['MIN_PERMISSION']);
        }
        if ($filter !== []) {
            $queryFilter[] = $filter;
        }

        $result = CIBlockElement::GetList(
            arOrder: $order,
            arFilter: $queryFilter,
            arGroupBy: false,
            arNavStartParams: $limit === null ? false : ['nTopCount' => $limit],
            arSelectFields: array_values(array_unique($fields)),
        );
        $rows = [];
        while ($row = $result->Fetch()) {
            $rows[(int) $row['ID']] = $row;
        }

        if ($properties !== [] && $rows !== []) {
            $this->loadProperties(iblockId: $iblockId, rows: $rows, codes: array_unique($properties));
        }

        return array_values($rows);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param string[] $codes
     */
    private function loadProperties(int $iblockId, array &$rows, array $codes): void
    {
        $ids = array_keys($rows);
        $properties = array_fill_keys($ids, []);
        CIBlockElement::GetPropertyValuesArray(
            result: $properties,
            iblockID: $iblockId,
            filter: ['ID' => $ids],
            propertyFilter: ['CODE' => array_values($codes)],
            options: ['GET_RAW_DATA' => 'Y'],
        );

        foreach ($rows as $id => &$row) {
            $values = array_change_key_case($properties[$id], CASE_UPPER);
            foreach ($codes as $code) {
                $key = strtoupper($code);
                if ($this->omitMissingProperties && !array_key_exists('VALUE', $values[$key] ?? [])) {
                    continue;
                }
                $row["PROPERTY_{$key}_VALUE"] = $values[$key]['VALUE'] ?? null;
            }
        }
    }

    private function guestCanRead(int $iblockId): bool
    {
        if (CIBlock::GetArrayByID($iblockId, 'RIGHTS_MODE') !== IblockTable::RIGHTS_SIMPLE) {
            throw new DomainException("Anonymous reading requires RIGHTS_MODE=S for iblock {$iblockId}.");
        }

        $permission = CIBlock::GetGroupPermissions($iblockId)[2] ?? 'D';
        if ($permission < 'R') {
            return false;
        }

        return $permission >= 'X' || CIBlock::GetArrayByID(ID: $iblockId, FIELD: 'ACTIVE') === 'Y';
    }

    private function includeIblock(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('The Bitrix iblock module is required.');
        }
    }
}
