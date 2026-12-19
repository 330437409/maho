<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer gift registry share block
 */
class Enterprise_GiftRegistry_Block_Customer_Share extends Mage_Customer_Block_Account_Dashboard
{
    /**
     * @var array<string, mixed>|null
     */
    protected ?array $_formData = null;

    /**
     * Return current gift registry entity
     */
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = $this->getData('entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            $entity = Mage::registry('current_entity');
        }
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity is unavailable.');
        }
        return $entity;
    }

    /**
     * Retrieve form header
     */
    public function getFormHeader(): string
    {
        $formHeader = $this->escapeHtml((string) $this->getEntity()->getTitle());
        return Mage::helper('enterprise_giftregistry')->__("Share '%s' Gift Registry", $formHeader);
    }

    /**
     * Retrieve escaped customer name
     */
    public function getCustomerName(): string
    {
        return (string) $this->escapeHtml((string) $this->getCustomer()->getName());
    }

    /**
     * Retrieve escaped customer email
     */
    public function getCustomerEmail(): string
    {
        return (string) $this->escapeHtml((string) $this->getCustomer()->getEmail());
    }

    /**
     * Retrieve recipients config limit
     */
    public function getRecipientsLimit(): int
    {
        return Mage::helper('enterprise_giftregistry')->getRecipientsLimit();
    }

    /**
     * Retrieve entered data by key
     */
    public function getFormData(string $key): mixed
    {
        if ($this->_formData === null) {
            $data = Mage::getSingleton('customer/session')->getData('sharing_form', true);
            $this->_formData = is_array($data) ? $data : [];
        }
        if (!isset($this->_formData[$key])) {
            return null;
        }
        $value = $this->_formData[$key];
        return is_array($value) ? $value : $this->escapeHtml((string) $value);
    }

    /**
     * Return back url
     */
    #[\Override]
    public function getBackUrl(): string
    {
        return $this->getUrl('giftregistry');
    }

    /**
     * Return form send url
     */
    public function getSendUrl(): string
    {
        return $this->getUrl(
            'giftregistry/index/send',
            [
                'id' => $this->getEntity()->getId(),
                '_secure' => $this->_isSecure(),
            ],
        );
    }
}
