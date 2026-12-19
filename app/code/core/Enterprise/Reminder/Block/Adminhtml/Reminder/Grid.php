<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder Rules Grid
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('reminderGrid');
        $this->setDefaultSort('rule_id');
        $this->setDefaultDir('ASC');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_reminder/rule');
        if ($model instanceof Enterprise_Reminder_Model_Rule) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_Reminder_Model_Resource_Rule_Collection) {
                $collection->addWebsitesToResult();
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_reminder');
        $this->addColumn('rule_id', [
            'header' => $helper->__('ID'),
            'align' => 'right',
            'width' => '50px',
            'index' => 'rule_id',
        ]);
        $this->addColumn('name', [
            'header' => $helper->__('Rule Name'),
            'align' => 'left',
            'index' => 'name',
        ]);
        $this->addColumn('from_date', [
            'header' => $helper->__('Date Start'),
            'align' => 'left',
            'width' => '120px',
            'type' => 'date',
            'default' => '--',
            'index' => 'from_date',
        ]);
        $this->addColumn('to_date', [
            'header' => $helper->__('Date Expire'),
            'align' => 'left',
            'width' => '120px',
            'type' => 'date',
            'default' => '--',
            'index' => 'to_date',
        ]);
        $this->addColumn('is_active', [
            'header' => $helper->__('Status'),
            'align' => 'left',
            'width' => '80px',
            'index' => 'is_active',
            'type' => 'options',
            'options' => [
                1 => $helper->__('Active'),
                0 => $helper->__('Inactive'),
            ],
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->addColumn('rule_website', [
                'header' => $helper->__('Website'),
                'align' => 'left',
                'index' => 'website_ids',
                'type' => 'options',
                'sortable' => false,
                'options' => Mage::getSingleton('adminhtml/system_store')->getWebsiteOptionHash(),
                'width' => 200,
            ]);
        }

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', ['id' => $row->getData('rule_id')]);
    }
}
