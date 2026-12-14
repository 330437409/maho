<?php

/**
 * Shared labels, URLs and configuration for China regions.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Helper_Data extends Mage_Core_Helper_Abstract
{
    public function isEnabled(): bool
    {
        return (bool) Mage::getStoreConfig('chinaregions/general/enabled');
    }

    public function getCountryId(): string
    {
        $countryId = (string) Mage::getStoreConfig('chinaregions/general/country_id');
        return $countryId !== '' ? strtoupper($countryId) : 'CN';
    }

    /**
     * @return array<int, string>
     */
    public function getLevelOptions(): array
    {
        return [
            Maho_ChinaRegions_Model_Region::LEVEL_PROVINCE => $this->__('Province'),
            Maho_ChinaRegions_Model_Region::LEVEL_PREFECTURE => $this->__('City'),
            Maho_ChinaRegions_Model_Region::LEVEL_COUNTY => $this->__('District or County'),
            Maho_ChinaRegions_Model_Region::LEVEL_TOWNSHIP => $this->__('Town or Street'),
        ];
    }

    public function getLevelLabel(?int $level): string
    {
        return $this->getLevelOptions()[$level] ?? '';
    }

    /**
     * @return array<int, string>
     */
    public function getStatusOptions(): array
    {
        return [
            1 => $this->__('Enabled'),
            0 => $this->__('Disabled'),
        ];
    }

    public function getProvincesUrl(): string
    {
        return Mage::getUrl('', ['_direct' => 'china_regions/region/provinces']);
    }

    public function getChildrenUrl(): string
    {
        return Mage::getUrl('', ['_direct' => 'china_regions/region/children']);
    }

    public function getPathUrl(): string
    {
        return Mage::getUrl('', ['_direct' => 'china_regions/region/path']);
    }
}
