<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Date attribute type renderer block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Attribute_Type_Date extends Mage_Adminhtml_Block_Widget_Form
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/giftregistry/edit/type/date.phtml');
    }

    /**
     * Select element for choosing date format
     */
    public function getDateFormatSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => '{{prefix}}_attribute_{{id}}_date_format',
                'class' => 'select global-scope',
            ])
            ->setName('attributes[{{prefix}}][{{id}}][date_format]')
            ->setOptions($this->getDateFormatOptions());

        return (string) $select->getHtml();
    }

    /**
     * Return array of date formats
     *
     * @return list<array{value: string, label: string}>
     */
    public function getDateFormatOptions(): array
    {
        $helper = Mage::helper('enterprise_giftregistry');
        return [
            ['value' => Mage_Core_Model_Locale::FORMAT_TYPE_SHORT, 'label' => $helper->__('Short')],
            ['value' => Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM, 'label' => $helper->__('Medium')],
            ['value' => Mage_Core_Model_Locale::FORMAT_TYPE_LONG, 'label' => $helper->__('Long')],
            ['value' => Mage_Core_Model_Locale::FORMAT_TYPE_FULL, 'label' => $helper->__('Full')],
        ];
    }
}
