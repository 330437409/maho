<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attribute resource model
 */
class Enterprise_Rma_Model_Resource_Item_Attribute extends Mage_Eav_Model_Resource_Attribute
{
    /**
     * Get EAV website table
     */
    #[\Override]
    protected function _getEavWebsiteTable(): ?string
    {
        return $this->getTable('enterprise_rma/item_eav_attribute_website');
    }

    /**
     * Get Form attribute table
     */
    #[\Override]
    protected function _getFormAttributeTable(): ?string
    {
        return $this->getTable('enterprise_rma/item_form_attribute');
    }
}
