<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport view tab
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Data helper object
     */
    protected ?Enterprise_Support_Helper_Data $_dataHelper = null;

    /**
     * Set template file, initialize data helper
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/support/sysreport/view/tab.phtml');
        $helper = Mage::helper('enterprise_support');
        if ($helper instanceof Enterprise_Support_Helper_Data) {
            $this->_dataHelper = $helper;
        }
    }

    /**
     * Retrieve system report grid blocks
     *
     * @return array<string, Maho\DataObject>
     */
    public function getGrids(): array
    {
        $grids = [];
        $gridsData = $this->getGridsData();
        if (!$this->hasGridsData() || empty($gridsData)) {
            return $grids;
        }
        foreach ($gridsData as $reports) {
            if (!is_array($reports)) {
                continue;
            }
            foreach ($reports as $title => $data) {
                $title = (string) $title;
                $grids[$title] = new Maho\DataObject();
                if (!is_array($data)) {
                    $grids[$title]->setData('data_count', 0);
                    continue;
                }
                if (!empty($data['error'])) {
                    $grids[$title]->setData('data_count', 0);
                    $grids[$title]->setData('error', (string) $data['error']);
                    continue;
                }

                $block = $this->getLayout()->createBlock(
                    'enterprise_support/adminhtml_sysreport_view_tab_grid',
                );
                if (!$block instanceof Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab_Grid) {
                    continue;
                }
                $block->setId('grid_' . md5($title))
                    ->setGridData($data);
                $grids[$title]->setData(
                    'data_count',
                    $this->_dataHelper ? $this->_dataHelper->getSysReportDataCount($data) : 0,
                );
                $grids[$title]->setData('grid_object', $block);
            }
        }

        return $grids;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function setGridsData(array $data): static
    {
        return $this->setData('grids_data', $data);
    }

    public function hasGridsData(): bool
    {
        return $this->getData('grids_data') !== null;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getGridsData(): array
    {
        $data = $this->getData('grids_data');
        return is_array($data) ? $data : [];
    }

    /**
     * Prepare label for tab
     */
    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_support')->__('Report');
    }

    /**
     * Prepare title for tab
     */
    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    /**
     * Returns status flag about this tab can be shown or not
     */
    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    /**
     * Returns status flag about this tab hidden or not
     */
    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
