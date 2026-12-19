<?php

/**
 * Enterprise CMS data helper.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Helper_Data extends Mage_Core_Helper_Abstract
{
    public function getDeleteMultipleHierarchiesText(): string
    {
        return $this->__('Delete Multiple Hierarchies');
    }
}
