<?php

/**
 * Range and store filter of the page cache report tabs.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Block_Adminhtml_Dashboard_Filter extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/pagecache/filter.phtml');
    }

    public function getDashboard(): Enterprise_PageCache_Block_Adminhtml_Dashboard
    {
        $dashboard = $this->getParentBlock();
        if (!$dashboard instanceof Enterprise_PageCache_Block_Adminhtml_Dashboard) {
            throw new RuntimeException('The page cache filter needs the dashboard block as its parent.');
        }

        return $dashboard;
    }
}
