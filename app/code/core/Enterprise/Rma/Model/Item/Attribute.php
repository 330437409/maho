<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item attribute model
 */
class Enterprise_Rma_Model_Item_Attribute extends Mage_Eav_Model_Attribute
{
    /**
     * Name of the module
     */
    public const string MODULE_NAME = 'Enterprise_Rma';

    /**
     * Prefix of model events names
     */
    #[\Override]
    protected string $_eventPrefix = 'enterprise_rma_item_entity_attribute';

    /**
     * Prefix of model events object
     */
    #[\Override]
    protected string $_eventObject = 'attribute';

    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/item_attribute');
    }
}
