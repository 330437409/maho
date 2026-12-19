<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Order archive model
 */
class Enterprise_SalesArchive_Model_Order_Status_Source extends Mage_Adminhtml_Model_System_Config_Source_Order_Status
{
    /**
     * Retrieve order statuses as options for select
     *
     * @return list<array{value: string, label: string}>
     */
    #[\Override]
    public function toOptionArray(): array
    {
        $options = parent::toOptionArray();
        array_shift($options); // Remove '--please select--' option
        return $options;
    }
}
