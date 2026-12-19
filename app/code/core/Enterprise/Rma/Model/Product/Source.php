<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Source Model of Product's Attribute Enable RMA
 */
class Enterprise_Rma_Model_Product_Source extends Mage_Eav_Model_Entity_Attribute_Source_Boolean
{
    /**
     * XML configuration path allow RMA on product level
     */
    public const string XML_PATH_PRODUCTS_ALLOWED = 'sales/enterprise_rma/enabled_on_product';

    /**
     * Constants - attribute value
     */
    public const int ATTRIBUTE_ENABLE_RMA_YES = 1;
    public const int ATTRIBUTE_ENABLE_RMA_NO = 0;
    public const int ATTRIBUTE_ENABLE_RMA_USE_CONFIG = 2;

    /**
     * Retrieve all attribute options
     */
    #[\Override]
    public function getAllOptions(bool $withEmpty = true, bool $defaultValues = false): array
    {
        if (!$this->_options) {
            $this->_options = [
                [
                    'label' => Mage::helper('enterprise_rma')->__('Yes'),
                    'value' => self::ATTRIBUTE_ENABLE_RMA_YES,
                ],
                [
                    'label' => Mage::helper('enterprise_rma')->__('No'),
                    'value' => self::ATTRIBUTE_ENABLE_RMA_NO,
                ],
                [
                    'label' => Mage::helper('enterprise_rma')->__('Use config'),
                    'value' => self::ATTRIBUTE_ENABLE_RMA_USE_CONFIG,
                ],
            ];
        }
        return $this->_options;
    }
}
