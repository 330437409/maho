<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer giftregistry edit registry block
 */
class Enterprise_GiftRegistry_Block_Customer_Edit_Registry extends Enterprise_GiftRegistry_Block_Customer_Edit_Abstract
{
    #[\Override]
    protected string $_prefix = 'registry';

    /**
     * Return array of attributes grouped by group
     *
     * @return array<string, array<string, mixed>>
     */
    public function getGroupedRegistryAttributes(): array
    {
        return $this->getGroupedAttributes();
    }

    /**
     * Return privacy field selector
     */
    public function getIsPublicHtml(): string
    {
        $options = ['' => Mage::helper('enterprise_giftregistry')->__('Please Select')];
        $options += $this->getEntity()->getOptionsIsPublic();
        $value = $this->getEntity()->getIsPublic();
        return $this->getSelectHtml($options, 'is_public', 'is_public', $value, 'required-entry');
    }

    /**
     * Return status field selector
     */
    public function getStatusHtml(): string
    {
        $options = $this->getEntity()->getOptionsStatus();
        $value = $this->getEntity()->getIsActive();
        return $this->getSelectHtml($options, 'is_active', 'is_active', $value, 'required-entry');
    }

    /**
     * Retrieve formatting date
     */
    #[\Override]
    public function formatDate(
        DateTimeInterface|int|string|null $date = null,
        string $format = Mage_Core_Model_Locale::FORMAT_TYPE_SHORT,
        bool $withTime = false,
    ): string {
        return parent::formatDate($date, $format, $withTime);
    }
}
