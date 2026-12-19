<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist item selector column
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Selector extends Mage_Wishlist_Block_Customer_Wishlist_Item_Column
{
    /**
     * Render block
     *
     * @phpstan-return bool
     */
    // @phpstan-ignore method.childReturnType (parent column is annotated @return true, but subclasses may hide the column)
    #[\Override]
    public function isEnabled(): bool
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->isMultipleEnabled() || (bool) $this->getIsEnabled();
    }

    /**
     * Retrieve column title
     */
    public function getTitle(): string
    {
        return '<input type="checkbox" id="select-all" />';
    }

    /**
     * Get block javascript
     */
    #[\Override]
    public function getJs(): string
    {
        return parent::getJs() . <<<'JS'
            (function () {
                const selector = document.getElementById('select-all');
                if (!selector) {
                    return;
                }
                const table = selector.closest('table') || document.getElementById('wishlist-table');
                if (!table) {
                    return;
                }
                const checkboxes = Array.from(table.querySelectorAll('input.select'));
                let counter = 0;
                const updateCounter = function (newValue) {
                    counter = newValue;
                    selector.checked = counter >= checkboxes.length;
                };
                selector.setCounter = updateCounter;
                if (!checkboxes.length) {
                    selector.style.display = 'none';
                }
                selector.addEventListener('click', function () {
                    checkboxes.forEach(function (checkbox) {
                        checkbox.checked = selector.checked;
                    });
                    counter = selector.checked ? checkboxes.length : 0;
                });
                checkboxes.forEach(function (checkbox) {
                    checkbox.addEventListener('click', function () {
                        selector.setCounter(checkbox.checked ? counter + 1 : counter - 1);
                    });
                });
            })();
        JS;
    }
}
