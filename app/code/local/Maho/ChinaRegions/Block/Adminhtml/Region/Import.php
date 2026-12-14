<?php

/**
 * Import page for China administrative region data.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region_Import extends Mage_Adminhtml_Block_Template
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('maho/chinaregions/import.phtml');
    }

    public function getBackUrl(): string
    {
        return $this->getUrl('*/*/');
    }
}
