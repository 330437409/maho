<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attribute collection
 */
class Enterprise_Rma_Model_Resource_Item_Attribute_Collection extends Mage_Eav_Model_Resource_Attribute_Collection
{
    /**
     * Default attribute entity type code
     */
    #[\Override]
    protected function _getEntityTypeCode(): string
    {
        return 'rma_item';
    }

    /**
     * Get EAV website table
     */
    #[\Override]
    protected function _getEavWebsiteTable(): ?string
    {
        return $this->getTable('enterprise_rma/item_eav_attribute_website');
    }
}
