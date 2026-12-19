<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward history grid
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_History_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setUseAjax(true);
        $this->setId('rewardPointsHistoryGrid');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_reward/reward_history');
        if ($model instanceof Enterprise_Reward_Model_Reward_History) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
                $collection->addCustomerFilter((int) $this->getData('customer_id'))
                    ->setExpiryConfig(Mage::helper('enterprise_reward')->getExpiryConfig())
                    ->addExpirationDate()
                    ->setOrder('history_id', 'desc');
                $collection->setDefaultOrder();
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        $collection = $this->getCollection();
        if ($collection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
            $field = $column->getFilterIndex() ?: $column->getIndex();
            if ($field === 'website_id' || $field === 'points_balance') {
                $cond = $column->getFilter()->getCondition();
                if (isset($cond)) {
                    $collection->addFieldToFilter('main_table.' . $field, $cond);
                }
            } else {
                parent::_addColumnFilterToCollection($column);
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_reward');

        $this->addColumn('points_balance', [
            'type' => 'number',
            'index' => 'points_balance',
            'header' => $helper->__('Balance'),
            'sortable' => false,
            'filter' => false,
            'width' => 1,
        ]);

        $this->addColumn('currency_amount', [
            'type' => 'currency',
            'currency' => 'base_currency_code',
            'rate' => 1,
            'index' => 'currency_amount',
            'header' => $helper->__('Amount Balance'),
            'sortable' => false,
            'filter' => false,
            'width' => 1,
        ]);

        $this->addColumn('points_delta', [
            'type' => 'number',
            'index' => 'points_delta',
            'header' => $helper->__('Points'),
            'sortable' => false,
            'filter' => false,
            'show_number_sign' => true,
            'width' => 1,
        ]);

        $this->addColumn('currency_delta', [
            'type' => 'currency',
            'currency' => 'base_currency_code',
            'rate' => 1,
            'index' => 'currency_delta',
            'header' => $helper->__('Amount'),
            'sortable' => false,
            'filter' => false,
            'show_number_sign' => true,
            'width' => 1,
        ]);

        $this->addColumn('rate', [
            'getter' => 'getRateText',
            'header' => $helper->__('Rate'),
            'sortable' => false,
            'filter' => false,
        ]);

        $sourceWebsite = Mage::getModel('enterprise_reward/source_website');
        $websiteOptions = $sourceWebsite instanceof Enterprise_Reward_Model_Source_Website
            ? $sourceWebsite->toOptionArray(false)
            : [];
        $this->addColumn('website', [
            'type' => 'options',
            'options' => $websiteOptions,
            'index' => 'website_id',
            'header' => $helper->__('Website'),
            'sortable' => false,
        ]);

        $this->addColumn('message', [
            'index' => 'message',
            'type' => 'text',
            'getter' => 'getMessage',
            'header' => $helper->__('Reason'),
            'sortable' => false,
            'filter' => false,
            'renderer' => 'enterprise_reward/adminhtml_customer_edit_tab_reward_history_grid_column_renderer_reason',
        ]);

        $this->addColumn('created_at', [
            'type' => 'datetime',
            'index' => 'created_at',
            'header' => $helper->__('Created At'),
            'sortable' => false,
            'align' => 'left',
            'html_decorators' => ['nobr'],
        ]);

        $this->addColumn('expiration_date', [
            'type' => 'datetime',
            'getter' => 'getExpiresAt',
            'header' => $helper->__('Expires At'),
            'sortable' => false,
            'filter' => false,
            'align' => 'left',
            'html_decorators' => ['nobr'],
        ]);

        $this->addColumn('comment', [
            'index' => 'comment',
            'header' => $helper->__('Comment'),
            'sortable' => false,
            'filter' => false,
            'align' => 'left',
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getGridUrl(): ?string
    {
        return $this->getUrl('*/*/historyGrid', ['_current' => true]);
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return '';
    }
}
