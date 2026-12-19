<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Related banners grid for catalog price rule edit page
 */
class Enterprise_Banner_Block_Adminhtml_Promo_Catalogrule_Edit_Tab_Banners_Grid extends Enterprise_Banner_Block_Adminhtml_Banner_Grid
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('related_catalogrule_banners_grid');
        $this->setVarNameFilter('related_catalogrule_banners_filter');
        if ($this->_getRule()->getId()) {
            $this->setDefaultFilter(['in_banners' => 1]);
        }
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('in_banners', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'name' => 'in_banners',
            'values' => $this->_getSelectedBanners(),
            'align' => 'center',
            'index' => 'banner_id',
        ]);
        parent::_prepareColumns();
        return $this;
    }

    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        if ($column->getId() === 'in_banners') {
            $bannerIds = $this->_getSelectedBanners();
            if (empty($bannerIds)) {
                $bannerIds = [0];
            }
            $collection = $this->getCollection();
            if ($collection instanceof Mage_Core_Model_Resource_Db_Collection_Abstract) {
                $filter = $column->getFilter();
                if ($filter && $filter->getValue()) {
                    $collection->addFieldToFilter('main_table.banner_id', ['in' => $bannerIds]);
                } elseif ($bannerIds) {
                    $collection->addFieldToFilter('main_table.banner_id', ['nin' => $bannerIds]);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        return $this;
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/banner/catalogRuleBannersGrid', ['_current' => true]);
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return '';
    }

    /**
     * @return list<int>
     */
    protected function _getSelectedBanners(): array
    {
        $banners = $this->getData('selected_catalogrule_banners');
        $banners ??= $this->getRelatedBannersByRule();
        if (is_string($banners)) {
            $banners = explode(',', $banners);
        }
        if (!is_array($banners)) {
            return [];
        }
        return array_values(array_map(intval(...), $banners));
    }

    /**
     * @return list<int>
     */
    public function getRelatedBannersByRule(): array
    {
        $ruleId = (int) $this->_getRule()->getData('rule_id');
        $banner = Mage::getModel('enterprise_banner/banner');
        if (!$banner instanceof Enterprise_Banner_Model_Banner) {
            return [];
        }
        return $banner->getRelatedBannersByCatalogRuleId($ruleId);
    }

    protected function _getRule(): Mage_CatalogRule_Model_Rule
    {
        $rule = Mage::registry('current_promo_catalog_rule');
        if (!$rule instanceof Mage_CatalogRule_Model_Rule) {
            throw new Mage_Core_Exception(Mage::helper('catalogrule')->__('This rule no longer exists.'));
        }
        return $rule;
    }
}
