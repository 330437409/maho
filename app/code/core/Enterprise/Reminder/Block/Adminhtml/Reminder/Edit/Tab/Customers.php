<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Matched rule customer grid block
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit_Tab_Customers extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('customerGrid');
        $this->setUseAjax(true);
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('ASC');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('enterprise_reminder/customer_collection');
        if ($collection instanceof Enterprise_Reminder_Model_Resource_Customer_Collection) {
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_reminder');
        $this->addColumn('grid_entity_id', [
            'header' => $helper->__('ID'),
            'align' => 'center',
            'width' => 50,
            'index' => 'entity_id',
            'renderer' => 'enterprise_reminder/adminhtml_widget_grid_column_renderer_id',
        ]);
        $this->addColumn('grid_email', [
            'header' => $helper->__('Email'),
            'type' => 'text',
            'align' => 'left',
            'index' => 'email',
            'renderer' => 'enterprise_reminder/adminhtml_widget_grid_column_renderer_email',
        ]);
        $this->addColumn('grid_associated_at', [
            'header' => $helper->__('Matched At'),
            'align' => 'left',
            'width' => 150,
            'type' => 'datetime',
            'default' => '--',
            'index' => 'associated_at',
        ]);
        $this->addColumn('grid_is_active', [
            'header' => $helper->__('Thread Active'),
            'align' => 'left',
            'type' => 'options',
            'index' => 'is_active',
            'options' => [
                '0' => $helper->__('No'),
                '1' => $helper->__('Yes'),
            ],
        ]);
        $this->addColumn('grid_code', [
            'header' => $helper->__('Coupon'),
            'align' => 'left',
            'default' => $helper->__('N/A'),
            'index' => 'code',
        ]);
        $this->addColumn('grid_usage_limit', [
            'header' => $helper->__('Coupon Usage Limit'),
            'align' => 'left',
            'default' => '0',
            'index' => 'usage_limit',
        ]);
        $this->addColumn('grid_usage_per_customer', [
            'header' => $helper->__('Coupon Usage per Customer'),
            'align' => 'left',
            'default' => '0',
            'index' => 'usage_per_customer',
        ]);
        $this->addColumn('grid_emails_sent', [
            'header' => $helper->__('Emails Sent'),
            'align' => 'left',
            'default' => '0',
            'index' => 'emails_sent',
        ]);
        $this->addColumn('grid_emails_failed', [
            'header' => $helper->__('Emails Failed'),
            'align' => 'left',
            'index' => 'emails_failed',
        ]);
        $this->addColumn('grid_last_sent', [
            'header' => $helper->__('Last Sent At'),
            'align' => 'left',
            'width' => 150,
            'type' => 'datetime',
            'default' => '--',
            'index' => 'last_sent',
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getGridUrl(): string
    {
        $rule = Mage::registry('current_reminder_rule');
        $ruleId = $rule instanceof Enterprise_Reminder_Model_Rule ? $rule->getId() : null;
        return $this->getUrl('*/*/customerGrid', ['rule_id' => $ruleId, '_current' => true]);
    }
}
