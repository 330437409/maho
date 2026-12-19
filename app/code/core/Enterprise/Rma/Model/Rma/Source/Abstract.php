<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item attribute source abstract model
 */
abstract class Enterprise_Rma_Model_Rma_Source_Abstract extends Mage_Eav_Model_Entity_Attribute_Source_Abstract
{
    /**
     * Getter for all available options
     *
     * @return list<array{label: string, value: string}>
     */
    #[\Override]
    public function getAllOptions(bool $withEmpty = true, bool $defaultValues = false): array
    {
        $result = [];
        foreach ($this->_getAvailableValues() as $item) {
            $result[] = [
                'label' => $this->getItemLabel($item),
                'value' => $item,
            ];
        }
        return $result;
    }

    /**
     * Getter for all available options for filter in grid
     *
     * @return array<string, string>
     */
    public function getAllOptionsForGrid(): array
    {
        $result = [];
        foreach ($this->_getAvailableValues() as $item) {
            $result[$item] = $this->getItemLabel($item);
        }
        return $result;
    }

    /**
     * Get available keys for entities
     *
     * @return list<string>
     */
    abstract protected function _getAvailableValues(): array;

    /**
     * Get label based on the code
     */
    abstract public function getItemLabel(string $item): string;
}
