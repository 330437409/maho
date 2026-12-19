<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item collection
 */
class Enterprise_Rma_Model_Resource_Item_Collection extends Mage_Eav_Model_Entity_Collection_Abstract
{
    /**
     * Internal constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/item');
    }

    /**
     * Add rma filter
     */
    public function setOrderFilter(int $rmaEntityId): static
    {
        $this->addAttributeToFilter('rma_entity_id', $rmaEntityId);
        return $this;
    }
}
