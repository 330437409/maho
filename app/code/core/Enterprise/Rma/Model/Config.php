<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA config
 */
class Enterprise_Rma_Model_Config extends Maho\DataObject
{
    /**
     * XML configuration paths
     */
    public const string XML_PATH_RMA_EMAIL = 'sales_email/enterprise_rma';
    public const string XML_PATH_AUTH_EMAIL = 'sales_email/enterprise_rma_auth';
    public const string XML_PATH_COMMENT_EMAIL = 'sales_email/enterprise_rma_comment';
    public const string XML_PATH_CUSTOMER_COMMENT_EMAIL = 'sales_email/enterprise_rma_customer_comment';

    public const string XML_PATH_EMAIL_ENABLED = '/enabled';
    public const string XML_PATH_EMAIL_TEMPLATE = '/template';
    public const string XML_PATH_EMAIL_GUEST_TEMPLATE = '/guest_template';
    public const string XML_PATH_EMAIL_IDENTITY = '/identity';
    public const string XML_PATH_EMAIL_COPY_TO = '/copy_to';
    public const string XML_PATH_EMAIL_COPY_METHOD = '/copy_method';

    /**
     * XML configuration path for customer comments recipient
     */
    public const string XML_PATH_CUSTOMER_COMMENT_EMAIL_RECIPIENT = 'sales_email/enterprise_rma_customer_comment/recipient';

    /**
     * Current store instance
     */
    protected ?Mage_Core_Model_Store $_store = null;

    /**
     * Current config root path
     */
    protected ?string $_configPath = null;

    /**
     * Initialize config object for default store and config root
     */
    public function init(string $configRootPath, Mage_Core_Model_Store|int|string|null $store): static
    {
        $this->setStore($store);
        $this->setRootPath($configRootPath);

        return $this;
    }

    /**
     * Set config store
     */
    public function setStore(Mage_Core_Model_Store|int|string|null $store): static
    {
        if ($store instanceof Mage_Core_Model_Store) {
            $this->_store = $store;
        } elseif ((int) $store) {
            $this->_store = Mage::app()->getStore((int) $store);
        } else {
            $this->_store = Mage::app()->getStore();
        }
        return $this;
    }

    /**
     * Retrieve store object
     */
    public function getStore(Mage_Core_Model_Store|int|string|null $store = null): Mage_Core_Model_Store
    {
        if ($store !== null && $store !== '' && $store !== 0) {
            if ($store instanceof Mage_Core_Model_Store) {
                return $store;
            }
            if (is_int($store) || is_numeric($store)) {
                return Mage::app()->getStore((int) $store);
            }
        } elseif ($this->_store === null) {
            $this->_store = Mage::app()->getStore();
        }
        return $this->_store ?? Mage::app()->getStore();
    }

    /**
     * Set config root path
     */
    public function setRootPath(string $path): static
    {
        $this->_configPath = $path;
        return $this;
    }

    /**
     * Retrieve path from config root
     */
    public function getRootPath(string $path = ''): string
    {
        return ($this->_configPath ?? '') . $path;
    }

    /**
     * Get root config path for RMA Emails
     */
    public function getRootRmaEmail(): string
    {
        return self::XML_PATH_RMA_EMAIL;
    }

    /**
     * Get root config path for RMA Authorized Emails
     */
    public function getRootAuthEmail(): string
    {
        return self::XML_PATH_AUTH_EMAIL;
    }

    /**
     * Get root config path for Admin Comment Emails
     */
    public function getRootCommentEmail(): string
    {
        return self::XML_PATH_COMMENT_EMAIL;
    }

    /**
     * Get root config path for Customer Comment Emails
     */
    public function getRootCustomerCommentEmail(): string
    {
        return self::XML_PATH_CUSTOMER_COMMENT_EMAIL;
    }

    /**
     * Get value of Enabled parameter for store
     */
    public function isEnabled(
        ?string $path = null,
        Mage_Core_Model_Store|int|string|null $store = null,
    ): bool {
        return (bool) $this->_getConfig($path . self::XML_PATH_EMAIL_ENABLED, $store);
    }

    /**
     * Get array of emails from CopyTo parameter for store
     *
     * @return list<string>|false
     */
    public function getCopyTo(
        string $path = '',
        Mage_Core_Model_Store|int|string|null $store = null,
    ): array|false {
        $data = $this->_getConfig($path . self::XML_PATH_EMAIL_COPY_TO, $store);
        if (!empty($data)) {
            if (is_array($data)) {
                return $data;
            }
            return explode(',', (string) $data);
        }
        return false;
    }

    /**
     * Get value of Copy Method parameter for store
     */
    public function getCopyMethod(
        string $path = '',
        Mage_Core_Model_Store|int|string|null $store = null,
    ): ?string {
        $value = $this->_getConfig($path . self::XML_PATH_EMAIL_COPY_METHOD, $store);
        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Get value of Template for Guest parameter for store
     */
    public function getGuestTemplate(
        string $path = '',
        Mage_Core_Model_Store|int|string|null $store = null,
    ): ?string {
        $value = $this->_getConfig($path . self::XML_PATH_EMAIL_GUEST_TEMPLATE, $store);
        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Get value of Template parameter for store
     */
    public function getTemplate(
        string $path = '',
        Mage_Core_Model_Store|int|string|null $store = null,
    ): ?string {
        $value = $this->_getConfig($path . self::XML_PATH_EMAIL_TEMPLATE, $store);
        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Get value of Email Sender Identity parameter for store
     */
    public function getIdentity(
        string $path = '',
        Mage_Core_Model_Store|int|string|null $store = null,
    ): ?string {
        $value = $this->_getConfig($path . self::XML_PATH_EMAIL_IDENTITY, $store);
        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Get absolute path for $path parameter
     */
    protected function _getPath(string $path): string
    {
        if ($this->_configPath && str_contains($path, $this->_configPath)) {
            return $path;
        }
        return $this->getRootPath($path);
    }

    /**
     * Get Store Config value for path
     */
    protected function _getConfig(string $path, Mage_Core_Model_Store|int|string|null $store): mixed
    {
        $store ??= $this->_store;
        return Mage::getStoreConfig($this->_getPath($path), $this->getStore($store));
    }

    /**
     * Get config value for customer comment's recipient
     */
    public function getCustomerEmailRecipient(Mage_Core_Model_Store|int|string|null $store): ?string
    {
        $senderCode = Mage::getStoreConfig(self::XML_PATH_CUSTOMER_COMMENT_EMAIL_RECIPIENT, $store);
        if (!is_scalar($senderCode)) {
            return null;
        }
        $email = Mage::getStoreConfig('trans_email/ident_' . $senderCode . '/email', $store);
        return is_scalar($email) ? (string) $email : null;
    }
}
