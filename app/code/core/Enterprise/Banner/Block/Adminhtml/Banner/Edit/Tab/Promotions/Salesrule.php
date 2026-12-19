<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner promotions binding grid for shopping cart price rules
 */
class Enterprise_Banner_Block_Adminhtml_Banner_Edit_Tab_Promotions_Salesrule extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('related_salesrule_grid');
        $this->setDefaultSort('name');
        $this->setDefaultDir('ASC');
        $this->setUseAjax(true);
        $this->setSaveParametersInSession(true);
        $this->setVarNameFilter('related_salesrule_filter');
        if ($this->_getBanner()->getId()) {
            $this->setDefaultFilter(['in_banner_salesrule' => 1]);
        }
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_Banner_Model_Resource_Salesrule_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_banner/salesrule_collection');
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        if ($column->getId() === 'in_banner_salesrule') {
            $ruleIds = $this->_getSelectedRules();
            if (empty($ruleIds)) {
                $ruleIds = [0];
            }
            $collection = $this->getCollection();
            if ($collection instanceof Mage_Core_Model_Resource_Db_Collection_Abstract) {
                $filter = $column->getFilter();
                if ($filter && $filter->getValue()) {
                    $collection->addFieldToFilter('main_table.rule_id', ['in' => $ruleIds]);
                } elseif ($ruleIds) {
                    $collection->addFieldToFilter('main_table.rule_id', ['nin' => $ruleIds]);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('in_banner_salesrule', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'name' => 'in_banner_salesrule',
            'values' => $this->_getSelectedRules(),
            'align' => 'center',
            'index' => 'rule_id',
        ]);
        $this->addColumn('salesrule_rule_id', [
            'header' => Mage::helper('salesrule')->__('ID'),
            'align' => 'right',
            'width' => '50px',
            'index' => 'rule_id',
        ]);

        $this->addColumn('salesrule_name', [
            'header' => Mage::helper('salesrule')->__('Rule Name'),
            'align' => 'left',
            'index' => 'name',
        ]);

        $this->addColumn('salesrule_from_date', [
            'header' => Mage::helper('salesrule')->__('Date Start'),
            'align' => 'left',
            'width' => '120px',
            'type' => 'date',
            'index' => 'from_date',
        ]);

        $this->addColumn('salesrule_to_date', [
            'header' => Mage::helper('salesrule')->__('Date Expire'),
            'align' => 'left',
            'width' => '120px',
            'type' => 'date',
            'default' => '--',
            'index' => 'to_date',
        ]);

        $this->addColumn('salesrule_is_active', [
            'header' => Mage::helper('salesrule')->__('Status'),
            'align' => 'left',
            'width' => '80px',
            'index' => 'is_active',
            'type' => 'options',
            'options' => [
                1 => 'Active',
                0 => 'Inactive',
            ],
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/salesRuleGrid', ['_current' => true]);
    }

    /**
     * @return list<int>
     */
    protected function _getSelectedRules(): array
    {
        $rules = $this->getData('selected_salesrules');
        $rules ??= $this->getRelatedSalesRule();
        if (is_string($rules)) {
            $rules = explode(',', $rules);
        }
        if (!is_array($rules)) {
            return [];
        }
        return array_values(array_map(intval(...), $rules));
    }

    /**
     * @return list<int>
     */
    public function getRelatedSalesRule(): array
    {
        return $this->_getBanner()->getRelatedSalesRule();
    }

    protected function _getBanner(): Enterprise_Banner_Model_Banner
    {
        $banner = Mage::registry('current_banner');
        if (!$banner instanceof Enterprise_Banner_Model_Banner) {
            throw new Mage_Core_Exception(Mage::helper('enterprise_banner')->__('This banner no longer exists.'));
        }
        return $banner;
    }
}
