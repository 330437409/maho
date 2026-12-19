<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create order block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Create_Order extends Enterprise_Rma_Block_Adminhtml_Rma_Create_Abstract
{
    /**
     * Get Header Text for Order Selection
     */
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_rma')->__('Please Select Order');
    }
}
