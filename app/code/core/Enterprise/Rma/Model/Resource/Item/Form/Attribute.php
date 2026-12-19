<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item form attribute resource model
 */
class Enterprise_Rma_Model_Resource_Item_Form_Attribute extends Mage_Eav_Model_Resource_Form_Attribute
{
    /**
     * Initialize connection and define main table
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/item_form_attribute', 'attribute_id');
    }
}
