<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Additional Renderer of Product's Attribute Enable RMA control structure
 */
class Enterprise_Rma_Block_Adminhtml_Product_Renderer extends Maho\Data\Form\Element\Select
{
    /**
     * Retrieve Element HTML fragment
     */
    #[\Override]
    public function getElementHtml(): string
    {
        if ($this->getValue() === null) {
            $this->setValue(Enterprise_Rma_Model_Product_Source::ATTRIBUTE_ENABLE_RMA_USE_CONFIG);
        }
        return parent::getElementHtml();
    }
}
