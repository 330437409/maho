<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Controller exception for admin area
 */
class Enterprise_AdminGws_Controller_Exception extends Mage_Core_Controller_Varien_Exception
{
    #[\Override]
    protected string $_defaultActionName = 'denied';
}
