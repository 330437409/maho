<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Abstract adminGws observer
 */
class Enterprise_AdminGws_Model_Observer_Abstract
{
    protected Enterprise_AdminGws_Model_Role $_role;

    /**
     * Factory instance
     */
    protected Mage_Core_Model_Factory $_factory;

    /**
     * Initialize helper
     *
     * @param array{factory?: Mage_Core_Model_Factory, role?: Enterprise_AdminGws_Model_Role} $args
     */
    public function __construct(array $args = [])
    {
        $factory = $args['factory'] ?? Mage::getSingleton('core/factory');
        if (!$factory instanceof Mage_Core_Model_Factory) {
            Mage::throwException('Unable to load core factory.');
        }
        $this->_factory = $factory;

        $role = $args['role'] ?? Mage::getSingleton('enterprise_admingws/role');
        if (!$role instanceof Enterprise_AdminGws_Model_Role) {
            Mage::throwException('Unable to load AdminGws role model.');
        }
        $this->_role = $role;
    }

    public function setRole(Enterprise_AdminGws_Model_Role $role): void
    {
        $this->_role = $role;
    }

    /**
     * Invoke a method on an object when it is available.
     *
     * Used for collections and models of optional modules that may not be installed.
     */
    protected function invokeMethod(object $object, string $method, mixed ...$args): mixed
    {
        if (!is_callable([$object, $method])) {
            return null;
        }
        return $object->{$method}(...$args);
    }
}
