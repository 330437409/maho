<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Import entity product model with URL key validation
 */
class Enterprise_ImportExport_Model_Import_Entity_Product extends Mage_ImportExport_Model_Import_Entity_Product
{
    public const string ERROR_DUPLICATE_URL_KEY = 'duplicateUrlKey';
    public const string ERROR_INVALID_URL_KEY = 'invalidUrlKey';

    /**
     * @var array<string, string|false>
     */
    protected array $_urlKeys = [];

    public function __construct()
    {
        parent::__construct();
        $this->_initUrlKeys();
        $this->_messageTemplates = array_merge($this->_messageTemplates, [
            self::ERROR_DUPLICATE_URL_KEY => 'Duplicate url key',
            self::ERROR_INVALID_URL_KEY => 'Invalid value in Url key column',
        ]);
    }

    protected function _initUrlKeys(): static
    {
        /** @var Mage_ImportExport_Model_Import_Proxy_Product_Resource $resource */
        $resource = Mage::getModel('importexport/import_proxy_product_resource');
        $select = $this->_connection->select()
            ->from(['e' => $resource->getTable('catalog_product_entity')], ['uk.value', 'e.sku'])
            ->joinInner(
                ['uk' => $resource->getTable(['catalog_product_entity', 'url_key'])],
                'uk.entity_id = e.entity_id',
                [''],
            );
        /** @var array<string, string> $pairs */
        $pairs = $this->_connection->fetchPairs($select);
        $this->_urlKeys = [];
        foreach ($pairs as $urlKey => $sku) {
            $this->_urlKeys[strtolower((string) $urlKey)] = (string) $sku;
        }
        return $this;
    }

    #[\Override]
    protected function _prepareAttributes(
        array $rowData,
        int $rowScope,
        array $attributes,
        string $rowSku,
        int $rowStore,
    ): array {
        $rowData = $this->_prepareUrlKey($rowData, $rowScope, $rowSku);
        return parent::_prepareAttributes($rowData, $rowScope, $attributes, $rowSku, $rowStore);
    }

    /**
     * @param array<string, mixed> $rowData
     * @return array<string, mixed>
     */
    protected function _prepareUrlKey(array $rowData, int $rowScope, string $sku): array
    {
        if (self::SCOPE_DEFAULT !== $rowScope) {
            return $rowData;
        }
        if (!empty($rowData['name']) && empty($rowData['url_key'])
            && !in_array($sku, $this->_urlKeys, true)
        ) {
            $urlKey = Mage::getModel('catalog/product')->formatUrlKey((string) $rowData['name']);
            if (isset($this->_urlKeys[$urlKey])) {
                $urlKey = sprintf(
                    '%s-%s',
                    $urlKey,
                    substr(Mage::helper('core')->uniqHash(), 0, 6),
                );
            }
            $rowData['url_key'] = $urlKey;
            $this->_urlKeys[$urlKey] = $sku;
        }
        return $rowData;
    }

    /**
     * @param array<string, mixed> $rowData
     */
    #[\Override]
    protected function _validate(array $rowData, int $rowNum, string|false|null $sku): void
    {
        parent::_validate($rowData, $rowNum, $sku);
        $this->_isUrlKeyValid($rowData, $rowNum, $sku);
    }

    /**
     * @param array<string, mixed> $rowData
     */
    protected function _isUrlKeyValid(array $rowData, int $rowNum, string|false|null $sku): bool
    {
        if (!empty($rowData['url_key'])) {
            $urlKey = (string) $rowData['url_key'];
            if (!preg_match('#^[-0-9a-z]+$#i', $urlKey)) {
                $this->addRowError(self::ERROR_INVALID_URL_KEY, $rowNum);
                return false;
            }
            $sku = !empty($rowData['sku']) ? (string) $rowData['sku'] : (string) $sku;
            $urlKey = strtolower($urlKey);
            if (isset($this->_urlKeys[$urlKey])
                && ($this->_urlKeys[$urlKey] === false || $this->_urlKeys[$urlKey] != $sku)
            ) {
                $this->addRowError(self::ERROR_DUPLICATE_URL_KEY, $rowNum);
                return false;
            }
            $this->_urlKeys[$urlKey] = false;
        }
        return true;
    }
}
