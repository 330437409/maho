<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Wishlist item "Add to gift registry" column block
 */
class Enterprise_GiftRegistry_Block_Wishlist_Item_Column_Registry extends Mage_Wishlist_Block_Customer_Wishlist_Item_Column
{
    /**
     * Check whether module is available
     *
     * @phpstan-return bool
     */
    // @phpstan-ignore method.childReturnType (parent column is annotated @return true, but subclasses may hide the column)
    #[\Override]
    public function isEnabled(): bool
    {
        return Mage::helper('enterprise_giftregistry')->isEnabled() && count($this->getGiftRegistryList()) > 0;
    }

    /**
     * Return list of current customer gift registries
     *
     * @return list<Maho\DataObject>
     */
    public function getGiftRegistryList(): array
    {
        return Mage::helper('enterprise_giftregistry')->getCurrentCustomerEntityOptions();
    }

    /**
     * Check if wishlist item can be added to gift registry
     */
    public function checkProductType(mixed $item): bool
    {
        return Mage::helper('enterprise_giftregistry')->canAddToGiftRegistry($item);
    }

    /**
     * Retrieve column related javascript code
     */
    #[\Override]
    public function getJs(): string
    {
        $addUrl = $this->getUrl('giftregistry/index/wishlist');
        $encodedUrl = json_encode($addUrl);
        $formKey = json_encode($this->getFormKey());

        return <<<JS
        function addProductToGiftregistry(itemId, giftregistryId) {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = {$encodedUrl};
            form.style.display = 'none';
            const addField = function (name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };
            addField('form_key', {$formKey});
            addField('item', itemId);
            addField('entity', giftregistryId);
            document.body.appendChild(form);
            form.submit();
            return false;
        }
        JS;
    }
}
