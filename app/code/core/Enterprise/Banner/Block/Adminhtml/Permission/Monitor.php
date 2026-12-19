<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner permission monitor block
 *
 * Removes certain blocks from layout if user does not have required permissions
 */
class Enterprise_Banner_Block_Adminhtml_Permission_Monitor extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        if (!Mage::getSingleton('admin/session')->isAllowed('cms/enterprise_banner')) {
            $layout = $this->getLayout();
            if ($layout->getBlock('salesrule.related.banners') !== false) {
                $promoQuoteEditTabsBlock = $layout->getBlock('promo_quote_edit_tabs');
                if ($promoQuoteEditTabsBlock instanceof Mage_Adminhtml_Block_Widget_Tabs) {
                    $promoQuoteEditTabsBlock->removeTab('banners_section');
                }
                $layout->unsetBlock('salesrule.related.banners');
            } elseif ($layout->getBlock('catalogrule.related.banners') !== false) {
                $promoCatalogEditTabsBlock = $layout->getBlock('promo_catalog_edit_tabs');
                if ($promoCatalogEditTabsBlock instanceof Mage_Adminhtml_Block_Widget_Tabs) {
                    $promoCatalogEditTabsBlock->removeTab('banners_section');
                }
                $layout->unsetBlock('catalogrule.related.banners');
            }
        }
        return $this;
    }
}
