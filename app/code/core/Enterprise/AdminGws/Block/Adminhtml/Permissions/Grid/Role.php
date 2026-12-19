<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Admin roles grid
 */
class Enterprise_AdminGws_Block_Adminhtml_Permissions_Grid_Role extends Mage_Adminhtml_Block_Permissions_Grid_Role
{
    /**
     * Add allowed websites/stores column
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        parent::_prepareColumns();

        $this->addColumn('gws', [
            'header'   => $this->__('Allowed Scopes'),
            'width'    => '200',
            'sortable' => false,
            'filter'   => false,
            'renderer' => 'enterprise_admingws/adminhtml_permissions_grid_renderer_gws',
        ]);

        return $this;
    }
}
