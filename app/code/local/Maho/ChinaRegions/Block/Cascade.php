<?php

/**
 * Frontend configuration for the China administrative region cascade.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Cascade extends Mage_Core_Block_Template
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('maho/chinaregions/cascade.phtml');
    }

    public function isEnabled(): bool
    {
        return Mage::helper('chinaregions')->isEnabled();
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $helper = Mage::helper('chinaregions');
        return [
            'countryId' => $helper->getCountryId(),
            'provincesUrl' => $helper->getProvincesUrl(),
            'childrenUrl' => $helper->getChildrenUrl(),
            'pathUrl' => $helper->getPathUrl(),
            'labels' => [
                'province' => $helper->__('Province'),
                'city' => $helper->__('City'),
                'district' => $helper->__('District or County'),
                'town' => $helper->__('Town or Street'),
                'select' => $helper->__('Please Select'),
                'loading' => $helper->__('Loading...'),
                'error' => $helper->__('The region data could not be loaded.'),
            ],
        ];
    }

    public function getConfigJson(): string
    {
        return json_encode(
            $this->getConfig(),
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    public function getCascadeJsUrl(): string
    {
        return Mage::getBaseUrl(Mage_Core_Model_Store::URL_TYPE_JS) . 'maho/chinaregions/cascade.js';
    }
}
