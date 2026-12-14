<?php

/**
 * Read, write, import and validate the China administrative region tree.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Service_Region
{
    public const int MAX_LEVEL = Maho_ChinaRegions_Model_Region::LEVEL_TOWNSHIP;

    public function isEnabled(): bool
    {
        return (bool) Mage::getStoreConfig('chinaregions/general/enabled');
    }

    public function getCountryId(): string
    {
        $countryId = (string) Mage::getStoreConfig('chinaregions/general/country_id');
        return $countryId !== '' ? strtoupper($countryId) : 'CN';
    }

    public function getById(int $regionNodeId): Maho_ChinaRegions_Model_Region
    {
        /** @var Maho_ChinaRegions_Model_Region $region */
        $region = Mage::getModel('chinaregions/region')->load($regionNodeId);
        if (!$region->getRegionNodeId()) {
            throw new Mage_Core_Exception_NoSuchEntity(
                Mage::helper('chinaregions')->__('The China region does not exist.'),
            );
        }

        return $region;
    }

    public function getByAdcode(string $adcode): Maho_ChinaRegions_Model_Region
    {
        $row = $this->resource()->getByAdcode(trim($adcode));
        if ($row === false) {
            throw new Mage_Core_Exception_NoSuchEntity(
                Mage::helper('chinaregions')->__('The China region does not exist.'),
            );
        }

        /** @var Maho_ChinaRegions_Model_Region $region */
        $region = Mage::getModel('chinaregions/region')->setData($row);
        return $region;
    }

    /**
     * @return list<Maho_ChinaRegions_Model_Region>
     */
    public function getChildren(?int $parentId, bool $onlyEnabled = true): array
    {
        $collection = $this->collection()->addParentFilter($parentId)->orderBySortOrder();
        if ($onlyEnabled) {
            $collection->addEnabledFilter();
        }

        /** @var list<Maho_ChinaRegions_Model_Region> $items */
        $items = array_values($collection->getItems());
        return $items;
    }

    /**
     * @return list<Maho_ChinaRegions_Model_Region>
     */
    public function getProvinces(bool $onlyEnabled = true): array
    {
        $collection = $this->collection()
            ->addLevelFilter(Maho_ChinaRegions_Model_Region::LEVEL_PROVINCE)
            ->addParentFilter(null)
            ->orderBySortOrder();
        if ($onlyEnabled) {
            $collection->addEnabledFilter();
        }

        /** @var list<Maho_ChinaRegions_Model_Region> $items */
        $items = array_values($collection->getItems());
        return $items;
    }

    /**
     * The path from the root province to the node.
     *
     * @return list<Maho_ChinaRegions_Model_Region>
     */
    public function getPath(Maho_ChinaRegions_Model_Region $region): array
    {
        $path = [];
        $seen = [];
        $current = $region;
        while ($current->getRegionNodeId() !== null) {
            $id = $current->getRegionNodeId();
            if (isset($seen[$id])) {
                break;
            }
            $seen[$id] = true;
            array_unshift($path, $current);

            $parentId = $current->getParentId();
            if ($parentId === null) {
                break;
            }
            $current = $this->getById($parentId);
        }

        return $path;
    }

    /**
     * @return list<Maho_ChinaRegions_Model_Region>
     */
    public function getPathById(int $regionNodeId): array
    {
        return $this->getPath($this->getById($regionNodeId));
    }

    /**
     * @throws Mage_Core_Exception_Input
     */
    public function save(Maho_ChinaRegions_Model_Region $region): Maho_ChinaRegions_Model_Region
    {
        $errors = $this->validate($region);
        Mage_Core_Exception_Input::assertValid($errors === [] ? true : $errors, 'region');

        $now = Mage_Core_Model_Locale::nowUtc();
        if (!$region->getRegionNodeId()) {
            $region->setData('created_at', $now);
        }
        $region->setData('updated_at', $now);

        if ($region->getLevel() === Maho_ChinaRegions_Model_Region::LEVEL_PROVINCE) {
            $region->setRegionId($this->ensureCoreRegion($region));
        } else {
            $region->setRegionId(null);
        }

        $region->save();
        return $region;
    }

    /**
     * @throws Mage_Core_Exception_Conflict when the node has children
     */
    public function delete(Maho_ChinaRegions_Model_Region $region): void
    {
        $id = $region->getRegionNodeId();
        if ($id !== null && $this->resource()->hasChildren($id)) {
            throw new Mage_Core_Exception_Conflict(
                Mage::helper('chinaregions')->__('Delete the child regions first.'),
            );
        }

        $region->delete();
    }

    /**
     * Create or update the core directory region that a province maps to.
     *
     * @throws Mage_Core_Exception
     */
    public function ensureCoreRegion(Maho_ChinaRegions_Model_Region $province): int
    {
        $adcode = (string) $province->getAdcode();
        $code = substr($adcode, 0, 2);
        $countryId = $this->getCountryId();
        $name = (string) $province->getName();

        if ($code === '' || $name === '') {
            throw new Mage_Core_Exception(
                Mage::helper('chinaregions')->__('A province needs an adcode and a name.'),
            );
        }

        $resource = Mage::getSingleton('core/resource');
        $adapter = $resource->getConnection('core_write');
        $table = $resource->getTableName('directory/country_region');

        $regionId = $adapter->fetchOne(
            $adapter->select()
                ->from($table, 'region_id')
                ->where('country_id = ?', $countryId)
                ->where('code = ?', $code),
        );

        if ($regionId === false || $regionId === null) {
            $adapter->insert($table, [
                'country_id' => $countryId,
                'code' => $code,
                'default_name' => $name,
            ]);
            $regionId = $adapter->lastInsertId($table);
        } else {
            $adapter->update(
                $table,
                ['default_name' => $name],
                ['region_id = ?' => (int) $regionId],
            );
        }

        return (int) $regionId;
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<array{adcode: string, message: string}>}
     */
    public function importFile(string $file, bool $dryRun = false, bool $updateExisting = false): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new Mage_Core_Exception(
                Mage::helper('chinaregions')->__('The import file cannot be read.'),
            );
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $rows = $extension === 'json' ? $this->readJson($file) : $this->readCsv($file);

        return $this->importRows($rows, $dryRun, $updateExisting);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{created: int, updated: int, skipped: int, errors: list<array{adcode: string, message: string}>}
     */
    public function importRows(array $rows, bool $dryRun = false, bool $updateExisting = false): array
    {
        usort($rows, static fn(array $a, array $b): int => ((int) ($a['level'] ?? 0)) <=> ((int) ($b['level'] ?? 0)));

        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        if (!$dryRun) {
            $adapter->beginTransaction();
        }

        try {
            foreach ($rows as $row) {
                $adcode = trim((string) ($row['adcode'] ?? ''));
                try {
                    $this->importRow($row, $result, $dryRun, $updateExisting);
                } catch (Throwable $e) {
                    $result['skipped']++;
                    $result['errors'][] = ['adcode' => $adcode, 'message' => $e->getMessage()];
                }
            }
            if (!$dryRun) {
                $adapter->commit();
            }
        } catch (Throwable $e) {
            if (!$dryRun) {
                $adapter->rollBack();
            }
            throw $e;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @param array{created: int, updated: int, skipped: int, errors: list<array{adcode: string, message: string}>} $result
     */
    private function importRow(array $row, array &$result, bool $dryRun, bool $updateExisting): void
    {
        $adcode = trim((string) ($row['adcode'] ?? ''));
        $name = trim((string) ($row['name'] ?? ''));
        $level = (int) ($row['level'] ?? 0);
        $parentAdcode = trim((string) ($row['parent_adcode'] ?? ''));
        $shortName = trim((string) ($row['short_name'] ?? ''));
        $status = (int) ($row['status'] ?? 1);
        $sortOrder = (int) ($row['sort_order'] ?? 0);

        if ($adcode === '' || !preg_match('/^[0-9]{6,12}$/', $adcode)) {
            throw new Mage_Core_Exception('Invalid adcode: ' . $adcode);
        }
        if ($level < 1 || $level > self::MAX_LEVEL) {
            throw new Mage_Core_Exception('Invalid level for ' . $adcode);
        }
        if ($name === '') {
            throw new Mage_Core_Exception('Missing name for ' . $adcode);
        }

        $parentId = null;
        if ($level > 1) {
            if ($parentAdcode === '') {
                throw new Mage_Core_Exception('Missing parent_adcode for ' . $adcode);
            }
            $parent = $this->getByAdcode($parentAdcode);
            $parentId = $parent->getRegionNodeId();
            if ($parentId === null) {
                throw new Mage_Core_Exception('Parent not found for ' . $adcode);
            }
        }

        $existing = null;
        try {
            $existing = $this->getByAdcode($adcode);
        } catch (Mage_Core_Exception_NoSuchEntity) {
            // New node.
        }

        if ($existing !== null && !$updateExisting) {
            $result['skipped']++;
            return;
        }

        $region = $existing ?? Mage::getModel('chinaregions/region');
        $region->setAdcode($adcode)
            ->setName($name)
            ->setLevel($level)
            ->setParentId($parentId)
            ->setShortName($shortName !== '' ? $shortName : null)
            ->setStatus($status === 1)
            ->setSortOrder($sortOrder);

        if ($dryRun) {
            $existing !== null ? $result['updated']++ : $result['created']++;
            return;
        }

        $this->save($region);
        $existing !== null ? $result['updated']++ : $result['created']++;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readJson(string $file): array
    {
        try {
            $data = Mage::helper('core')->jsonDecode((string) file_get_contents($file));
        } catch (JsonException $e) {
            throw new Mage_Core_Exception('Invalid JSON: ' . $e->getMessage());
        }

        return $this->flatten($data);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function flatten(mixed $node, ?string $parentAdcode = null): array
    {
        if (!is_array($node)) {
            return [];
        }

        // A list of rows.
        if (array_is_list($node)) {
            $rows = [];
            foreach ($node as $item) {
                $rows = array_merge($rows, $this->flatten($item, $parentAdcode));
            }
            return $rows;
        }

        $row = $node;
        $children = $row['children'] ?? null;
        unset($row['children']);
        if (!isset($row['adcode'])) {
            return [];
        }
        if ($parentAdcode !== null && !isset($row['parent_adcode'])) {
            $row['parent_adcode'] = $parentAdcode;
        }
        $rows = [$row];
        if (is_array($children)) {
            $rows = array_merge($rows, $this->flatten($children, (string) $row['adcode']));
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readCsv(string $file): array
    {
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            throw new Mage_Core_Exception('The CSV file cannot be opened.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (!is_array($header)) {
                return [];
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(static fn(mixed $value): string => trim((string) $value), $header);

            $rows = [];
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                $row = [];
                foreach ($header as $index => $column) {
                    $row[$column] = $values[$index] ?? '';
                }
                if (trim((string) ($row['adcode'] ?? '')) !== '') {
                    $rows[] = $row;
                }
            }
            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<string>
     */
    public function validateAddress(Mage_Customer_Model_Address_Abstract $address): array
    {
        if (!$this->isEnabled() || strtoupper((string) $address->getCountryId()) !== $this->getCountryId()) {
            return [];
        }

        if (!(bool) Mage::getStoreConfig('chinaregions/general/require_cn_region')) {
            return [];
        }

        $nodeId = (int) $address->getData('cn_region_id');
        if ($nodeId <= 0) {
            return [Mage::helper('chinaregions')->__('Please select the province, city, district and town.')];
        }

        try {
            $path = $this->getPathById($nodeId);
        } catch (Mage_Core_Exception) {
            return [Mage::helper('chinaregions')->__('The selected China region does not exist.')];
        }

        $errors = [];
        $province = $path[0] ?? null;
        if ($province !== null && $address->getRegionId() !== null && (int) $address->getRegionId() !== $province->getRegionId()) {
            $errors[] = Mage::helper('chinaregions')->__('The province does not match the selected region.');
        }

        $leaf = $path[count($path) - 1] ?? null;
        if ($leaf !== null && $leaf->getRegionNodeId() !== null && $this->resource()->hasChildren($leaf->getRegionNodeId())) {
            $errors[] = Mage::helper('chinaregions')->__('Please select the next level of the China region.');
        }

        $expected = [
            Maho_ChinaRegions_Model_Region::LEVEL_PREFECTURE => (string) $address->getCity(),
            Maho_ChinaRegions_Model_Region::LEVEL_COUNTY => (string) $address->getData('district'),
            Maho_ChinaRegions_Model_Region::LEVEL_TOWNSHIP => (string) $address->getData('town'),
        ];
        foreach ($path as $node) {
            $level = $node->getLevel();
            if ($level !== null && isset($expected[$level]) && $expected[$level] !== '' && $expected[$level] !== $node->getName()) {
                $errors[] = Mage::helper('chinaregions')->__('The selected China region does not match the address.');
                break;
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validate(Maho_ChinaRegions_Model_Region $region): array
    {
        $errors = [];
        $level = $region->getLevel();
        if ($level === null || $level < 1 || $level > self::MAX_LEVEL) {
            $errors[] = Mage::helper('chinaregions')->__('Select a valid level.');
        }

        $name = trim((string) $region->getName());
        if ($name === '') {
            $errors[] = Mage::helper('chinaregions')->__('The name is required.');
        } elseif (mb_strlen($name) > 255) {
            $errors[] = Mage::helper('chinaregions')->__('The name cannot be longer than 255 characters.');
        }

        $adcode = trim((string) $region->getAdcode());
        if (!preg_match('/^[0-9]{6,12}$/', $adcode)) {
            $errors[] = Mage::helper('chinaregions')->__('The adcode must be 6 to 12 digits.');
        } elseif (!$this->resource()->isAdcodeUnique($adcode, $region->getRegionNodeId())) {
            $errors[] = Mage::helper('chinaregions')->__('The adcode is already in use.');
        }

        if ($level === Maho_ChinaRegions_Model_Region::LEVEL_PROVINCE) {
            if ($region->getParentId() !== null) {
                $errors[] = Mage::helper('chinaregions')->__('A province cannot have a parent.');
            }
        } else {
            $parentId = $region->getParentId();
            if ($parentId === null) {
                $errors[] = Mage::helper('chinaregions')->__('The parent is required.');
            } else {
                try {
                    $parent = $this->getById($parentId);
                    if ($parent->getLevel() !== null && $level !== null && $parent->getLevel() >= $level) {
                        $errors[] = Mage::helper('chinaregions')->__('The parent must be at a higher level.');
                    }
                    if ($region->getRegionNodeId() !== null && $this->isDescendant($parent, $region->getRegionNodeId())) {
                        $errors[] = Mage::helper('chinaregions')->__('A region cannot be its own descendant.');
                    }
                } catch (Mage_Core_Exception_NoSuchEntity) {
                    $errors[] = Mage::helper('chinaregions')->__('The parent does not exist.');
                }
            }
        }

        return $errors;
    }

    private function isDescendant(Maho_ChinaRegions_Model_Region $node, int $ancestorId): bool
    {
        $seen = [];
        $current = $node;
        while (true) {
            $id = $current->getRegionNodeId();
            if ($id === null || isset($seen[$id])) {
                return false;
            }
            if ($id === $ancestorId) {
                return true;
            }
            $seen[$id] = true;
            $parentId = $current->getParentId();
            if ($parentId === null) {
                return false;
            }
            try {
                $current = $this->getById($parentId);
            } catch (Mage_Core_Exception_NoSuchEntity) {
                return false;
            }
        }
    }

    private function resource(): Maho_ChinaRegions_Model_Resource_Region
    {
        /** @var Maho_ChinaRegions_Model_Resource_Region $resource */
        $resource = Mage::getResourceModel('chinaregions/region');
        return $resource;
    }

    private function collection(): Maho_ChinaRegions_Model_Resource_Region_Collection
    {
        /** @var Maho_ChinaRegions_Model_Resource_Region_Collection $collection */
        $collection = Mage::getResourceModel('chinaregions/region_collection');
        return $collection;
    }
}
