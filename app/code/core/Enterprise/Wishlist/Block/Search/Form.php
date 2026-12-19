<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist search form block
 */
class Enterprise_Wishlist_Block_Search_Form extends Mage_Core_Block_Template
{
    /**
     * Posted form data
     *
     * @var array<string, mixed>|null
     */
    protected ?array $_formData = null;

    /**
     * Retrieve form header
     */
    public function getFormHeader(): string
    {
        return Mage::helper('enterprise_wishlist')->__('Wishlist Search');
    }

    /**
     * Retrieve submitted param by key
     */
    public function getFormData(string $key): ?string
    {
        if ($this->_formData === null) {
            $params = $this->getRequest()?->getParam('params');
            $this->_formData = is_array($params) ? $params : [];
        }
        if (!isset($this->_formData[$key]) || !is_scalar($this->_formData[$key])) {
            return null;
        }
        $value = $this->escapeHtml((string) $this->_formData[$key]);
        return is_string($value) ? $value : null;
    }

    /**
     * Return search form action url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('wishlist/search/results');
    }
}
