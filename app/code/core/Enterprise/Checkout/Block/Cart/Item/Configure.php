<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Cart Item Configure block
 * Updates templates and blocks to show 'Update Cart' button and set right form submit url
 */
class Enterprise_Checkout_Block_Cart_Item_Configure extends Mage_Core_Block_Template
{
    /**
     * Configure product view blocks
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        // Set custom submit url route for form - to submit updated options to cart
        $block = $layout?->getBlock('product.info');
        if ($block && $this->getRequest()) {
            $block->setSubmitRouteData([
                'route' => 'checkout/cart/updateFailedItemOptions',
                'params' => [
                    'id' => $this->getRequest()->getParam('id'),
                    'sku' => $this->getRequest()->getParam('sku'),
                ],
            ]);
        }

        // Set custom template with 'Update Cart' button
        $block = $layout?->getBlock('product.info.addtocart');
        if ($block) {
            $block->setTemplate('checkout/cart/item/configure/updatecart.phtml');
        }

        return parent::_prepareLayout();
    }
}
