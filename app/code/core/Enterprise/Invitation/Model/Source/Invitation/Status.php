<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation status source
 */
class Enterprise_Invitation_Model_Source_Invitation_Status
{
    /**
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        return [
            Enterprise_Invitation_Model_Invitation::STATUS_NEW => Mage::helper('enterprise_invitation')->__('Not Sent'),
            Enterprise_Invitation_Model_Invitation::STATUS_SENT => Mage::helper('enterprise_invitation')->__('Sent'),
            Enterprise_Invitation_Model_Invitation::STATUS_ACCEPTED => Mage::helper('enterprise_invitation')->__('Accepted'),
            Enterprise_Invitation_Model_Invitation::STATUS_CANCELED => Mage::helper('enterprise_invitation')->__('Discarded'),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(bool $useEmpty = false): array
    {
        $result = [];
        if ($useEmpty) {
            $result[] = ['value' => '', 'label' => ''];
        }
        foreach ($this->getOptions() as $value => $label) {
            $result[] = ['value' => $value, 'label' => $label];
        }
        return $result;
    }

    public function getOptionText(?string $option): ?string
    {
        $options = $this->getOptions();
        return $options[$option] ?? null;
    }
}
