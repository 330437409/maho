<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping options model
 */
class Enterprise_GiftWrapping_Model_Options extends Maho\DataObject
{
    protected ?Maho\DataObject $_dataObject = null;

    /**
     * Set gift wrapping options data object
     */
    public function setDataObject(mixed $item): static
    {
        if ($item instanceof Maho\DataObject && $item->getGiftwrappingOptions()) {
            $options = $item->getGiftwrappingOptions();
            $data = is_string($options) ? unserialize($options, ['allowed_classes' => false]) : $options;
            if (is_array($data)) {
                $this->addData($data);
            }
            $this->_dataObject = $item;
        }
        return $this;
    }

    /**
     * Update gift wrapping options data object
     */
    public function update(): static
    {
        if ($this->_dataObject !== null) {
            $this->_dataObject->setGiftwrappingOptions(serialize($this->getData()));
        }
        return $this;
    }
}
