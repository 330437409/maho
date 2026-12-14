<?php

/**
 * One node of the China administrative region tree.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Model_Region extends Mage_Core_Model_Abstract
{
    public const int LEVEL_PROVINCE = 1;
    public const int LEVEL_PREFECTURE = 2;
    public const int LEVEL_COUNTY = 3;
    public const int LEVEL_TOWNSHIP = 4;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('chinaregions/region');
    }

    public function getRegionNodeId(): ?int
    {
        $value = $this->getData('region_node_id');
        return $value === null ? null : (int) $value;
    }

    public function getParentId(): ?int
    {
        $value = $this->getData('parent_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setParentId(?int $value): static
    {
        return $this->setData('parent_id', $value);
    }

    public function getRegionId(): ?int
    {
        $value = $this->getData('region_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setRegionId(?int $value): static
    {
        return $this->setData('region_id', $value);
    }

    public function getLevel(): ?int
    {
        $value = $this->getData('level');
        return $value === null ? null : (int) $value;
    }

    public function setLevel(?int $value): static
    {
        return $this->setData('level', $value);
    }

    public function getAdcode(): ?string
    {
        $value = $this->getData('adcode');
        return $value === null ? null : (string) $value;
    }

    public function setAdcode(?string $value): static
    {
        return $this->setData('adcode', $value);
    }

    public function getName(): ?string
    {
        $value = $this->getData('name');
        return $value === null ? null : (string) $value;
    }

    public function setName(?string $value): static
    {
        return $this->setData('name', $value);
    }

    public function getShortName(): ?string
    {
        $value = $this->getData('short_name');
        return $value === null ? null : (string) $value;
    }

    public function setShortName(?string $value): static
    {
        return $this->setData('short_name', $value);
    }

    public function getStatus(): ?bool
    {
        $value = $this->getData('status');
        return $value === null ? null : (bool) $value;
    }

    public function setStatus(?bool $value = true): static
    {
        return $this->setData('status', $value);
    }

    public function getSortOrder(): ?int
    {
        $value = $this->getData('sort_order');
        return $value === null ? null : (int) $value;
    }

    public function setSortOrder(?int $value): static
    {
        return $this->setData('sort_order', $value);
    }

    public function getDisplayName(): string
    {
        return (string) ($this->getName() ?? $this->getShortName() ?? '');
    }
}
