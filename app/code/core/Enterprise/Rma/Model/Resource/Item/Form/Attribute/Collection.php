<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item form attribute collection
 */
class Enterprise_Rma_Model_Resource_Item_Form_Attribute_Collection extends Mage_Eav_Model_Resource_Form_Attribute_Collection
{
    /**
     * Current module pathname
     */
    #[\Override]
    protected string $_moduleName = 'enterprise_rma';

    /**
     * Current EAV entity type code
     */
    #[\Override]
    protected string $_entityTypeCode = 'rma_item';

    /**
     * Resource initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->_init('eav/attribute', 'enterprise_rma/item_form_attribute');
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
