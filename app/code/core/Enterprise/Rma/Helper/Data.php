<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Helper
 */
class Enterprise_Rma_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Variable to contain country model
     */
    protected ?Mage_Directory_Model_Country $_countryModel = null;

    /**
     * Variable to contain order items collection for RMA creating
     *
     * @var array<int|string, Mage_Sales_Model_Resource_Order_Item_Collection>
     */
    protected array $_orderItems = [];

    /**
     * Allowed hash keys for shipment tracking
     *
     * @var list<string>
     */
    protected array $_allowedHashKeys = ['rma_id', 'track_id'];

    /**
     * Checks whether RMA module is enabled for frontend in system config
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(Enterprise_Rma_Model_Rma::XML_PATH_ENABLED);
    }

    /**
     * Checks for ability to create RMA
     */
    public function canCreateRma(Mage_Sales_Model_Order|int|string|null $order): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $items = $this->getOrderItems($order);
        return $items->count() > 0;
    }

    /**
     * Checks for ability to create RMA for admin user
     */
    public function canCreateRmaByAdmin(Mage_Sales_Model_Order|int|string|null $order): bool
    {
        $items = $this->getOrderItems($order, false, true);
        return $items->count() > 0;
    }

    /**
     * Gets available order items collection for RMA creating
     *
     * @throws Mage_Core_Exception
     */
    public function getOrderItems(
        Mage_Sales_Model_Order|int|string|null $orderId,
        bool $onlyParents = false,
        bool $isAdmin = false,
    ): Mage_Sales_Model_Resource_Order_Item_Collection {
        if ($orderId instanceof Mage_Sales_Model_Order) {
            $orderId = $orderId->getId();
        }
        if (!is_numeric($orderId)) {
            Mage::throwException($this->__('It isn\'t valid order'));
        }
        $orderId = (int) $orderId;

        if (!isset($this->_orderItems[$orderId])) {
            $resource = Mage::getResourceModel('enterprise_rma/item');
            if (!$resource instanceof Enterprise_Rma_Model_Resource_Item) {
                throw new Mage_Core_Exception('Invalid item resource.');
            }
            if (!$isAdmin) {
                $this->_orderItems[$orderId] = $resource->getOrderItems($orderId);
            } else {
                $this->_orderItems[$orderId] = $resource->getOrderItemsForAdmin($orderId);
            }
        }

        if ($onlyParents) {
            foreach ($this->_orderItems[$orderId] as $item) {
                if (!$item instanceof Mage_Sales_Model_Order_Item) {
                    continue;
                }
                if ($item->getParentItemId()) {
                    $this->_orderItems[$orderId]->removeItemByKey($item->getId());
                }
                if ($item->getProductType() === Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE) {
                    $productOptions = $item->getProductOptions();
                    if (isset($productOptions['simple_name'])) {
                        $item->setName($productOptions['simple_name']);
                    }
                }
            }
        }

        return $this->_orderItems[$orderId];
    }

    /**
     * Get url for rma create
     */
    public function getReturnCreateUrl(Mage_Sales_Model_Order $order): string
    {
        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            return Mage::getUrl('rma/return/create', ['order_id' => $order->getId()]);
        }
        return Mage::getUrl('rma/guest/create', ['order_id' => $order->getId()]);
    }

    /**
     * Get formatted return address
     *
     * @param array<string, string> $data - array of address data
     */
    public function getReturnAddress(
        string $formatCode = 'html',
        array $data = [],
        Mage_Core_Model_Store|int|string|null $storeId = null,
    ): string {
        if (empty($data)) {
            $data = $this->_getAddressData($storeId);
        }

        $format = null;
        if (isset($data['countryId'])) {
            $countryModel = $this->_getCountryModel()->loadByCode($data['countryId']);
            $format = $countryModel->getFormat($formatCode);
        }

        if (!$format) {
            $path = sprintf('%s%s', Mage_Customer_Model_Address_Config::XML_PATH_ADDRESS_TEMPLATE, $formatCode);
            $formatConfig = Mage::getStoreConfig($path, $storeId);
            $format = is_scalar($formatConfig) ? (string) $formatConfig : null;
        }

        $formatter = new Maho\Filter\Template();
        $formatter->setVariables($data);
        return $formatter->filter($format);
    }

    /**
     * Get return contact name
     */
    public function getReturnContactName(Mage_Core_Model_Store|int|string|null $storeId = null): Maho\DataObject
    {
        $contactName = new Maho\DataObject();
        if (Mage::getStoreConfigFlag(Enterprise_Rma_Model_Rma::XML_PATH_USE_STORE_ADDRESS, $storeId)) {
            $admin = Mage::getSingleton('admin/session')->getUser();
            if ($admin instanceof Mage_Admin_Model_User) {
                $contactName->setData('first_name', (string) $admin->getFirstname());
                $contactName->setData('last_name', (string) $admin->getLastname());
                $contactName->setData('name', (string) $admin->getName());
            } else {
                $contactName->setData('first_name', '');
                $contactName->setData('last_name', '');
                $contactName->setData('name', '');
            }
        } else {
            $name = Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_CONTACT_NAME, $storeId);
            $name = is_scalar($name) ? (string) $name : '';
            $contactName->setData('first_name', '');
            $contactName->setData('last_name', $name);
            $contactName->setData('name', $name);
        }
        return $contactName;
    }

    /**
     * Get return address model
     */
    public function getReturnAddressModel(
        Mage_Core_Model_Store|int|string|null $storeId = null,
    ): Mage_Sales_Model_Quote_Address {
        $addressModel = Mage::getModel('sales/quote_address');
        if (!$addressModel instanceof Mage_Sales_Model_Quote_Address) {
            throw new Mage_Core_Exception('Invalid quote address model.');
        }
        $addressModel->setData($this->_getAddressData($storeId));
        $addressModel->setData('country_id', $addressModel->getData('countryId'));
        $addressModel->setData(
            'street',
            (string) $addressModel->getData('street1') . "\n" . (string) $addressModel->getData('street2'),
        );

        return $addressModel;
    }

    /**
     * Get return address array depending on config settings
     *
     * @return array<string, string>
     */
    protected function _getAddressData(Mage_Core_Model_Store|int|string|null $store = null): array
    {
        if (!$store) {
            $store = Mage::app()->getStore();
        }

        if (Mage::getStoreConfigFlag(Enterprise_Rma_Model_Rma::XML_PATH_USE_STORE_ADDRESS, $store)) {
            $data = [
                'city'      => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_CITY, $store),
                'countryId' => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_COUNTRY_ID, $store),
                'postcode'  => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_ZIP, $store),
                'region_id' => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_REGION_ID, $store),
                'street2'   => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_ADDRESS2, $store),
                'street1'   => Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_ADDRESS1, $store),
            ];
        } else {
            $data = [
                'city'      => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_CITY, $store),
                'countryId' => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_COUNTRY_ID, $store),
                'postcode'  => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_ZIP, $store),
                'region_id' => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_REGION_ID, $store),
                'street2'   => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_ADDRESS2, $store),
                'street1'   => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_ADDRESS1, $store),
                'firstname' => Mage::getStoreConfig(Enterprise_Rma_Model_Shipping::XML_PATH_CONTACT_NAME, $store),
            ];
        }
        $data = array_map(static fn(mixed $value): string => is_scalar($value) ? (string) $value : '', $data);

        $data['country'] = (string) $this->_getCountryModel()->loadByCode($data['countryId'])->getName();
        $region = Mage::getModel('directory/region');
        $regionName = '';
        $regionCode = '';
        if ($region instanceof Mage_Directory_Model_Region) {
            $region->load((int) $data['region_id']);
            $regionCode = (string) $region->getCode();
            $regionName = (string) $region->getName();
        }
        $data['region_id'] = $regionCode;
        $data['region'] = $regionName;
        $company = Mage::getStoreConfig(Mage_Core_Model_Store::XML_PATH_STORE_STORE_NAME, $store);
        $telephone = Mage::getStoreConfig(Mage_Core_Model_Store::XML_PATH_STORE_STORE_PHONE, $store);
        $data['company'] = is_scalar($company) ? (string) $company : '';
        $data['telephone'] = is_scalar($telephone) ? (string) $telephone : '';

        return $data;
    }

    /**
     * Get Country model
     */
    protected function _getCountryModel(): Mage_Directory_Model_Country
    {
        if ($this->_countryModel === null) {
            $country = Mage::getModel('directory/country');
            if (!$country instanceof Mage_Directory_Model_Country) {
                throw new Mage_Core_Exception('Invalid country model.');
            }
            $this->_countryModel = $country;
        }
        return $this->_countryModel;
    }

    /**
     * Get Contact Email Address title
     */
    public function getContactEmailLabel(): string
    {
        return (string) $this->__('Contact Email Address');
    }

    /**
     * Get key=>value array of "big four" shipping carriers with store-defined labels
     *
     * @return array<string, string>
     */
    public function getShippingCarriers(Mage_Core_Model_Store|int|string|null $store = null): array
    {
        $return = [];
        foreach (['dhl', 'fedex', 'ups', 'usps'] as $carrier) {
            $title = Mage::getStoreConfig('carriers/' . $carrier . '/title', $store);
            $return[$carrier] = is_scalar($title) ? (string) $title : '';
        }
        return $return;
    }

    /**
     * Get key=>value array of enabled in website and enabled for RMA shipping carriers
     *
     * @return array<string, string>
     */
    public function getAllowedShippingCarriers(Mage_Core_Model_Store|int|string|null $store = null): array
    {
        $return = $this->getShippingCarriers($store);
        foreach (array_keys($return) as $carrier) {
            if (!Mage::getStoreConfigFlag('carriers/' . $carrier . '/active_rma', $store)) {
                unset($return[$carrier]);
            }
        }
        return $return;
    }

    /**
     * Retrieve carrier
     */
    public function getCarrier(
        string $code,
        Mage_Core_Model_Store|int|string|null $storeId = null,
    ): Mage_Usa_Model_Shipping_Carrier_Abstract|false {
        $data = explode('_', $code, 2);
        $carrierCode = $data[0];

        if (!Mage::getStoreConfigFlag('carriers/' . $carrierCode . '/active_rma', $storeId)) {
            return false;
        }
        $className = Mage::getStoreConfig('carriers/' . $carrierCode . '/model', $storeId);
        if (!is_string($className) || $className === '') {
            return false;
        }
        $obj = Mage::getModel($className);
        if (!$obj instanceof Mage_Usa_Model_Shipping_Carrier_Abstract) {
            return false;
        }
        if ($storeId) {
            $obj->setStore($storeId);
        }
        return $obj;
    }

    /**
     * Shipping package popup URL getter
     */
    public function getPackagePopupUrlByRmaModel(Enterprise_Rma_Model_Rma $model, string $action = 'package'): string
    {
        $param = [
            'hash' => Mage::helper('core')->urlEncode(
                'rma_id:' . $model->getId() . ':' . $model->getProtectCode(),
            ),
        ];

        $storeModel = Mage::app()->getStore($model->getStoreId());
        return $storeModel->getUrl('rma/tracking/' . $action, $param);
    }

    /**
     * Shipping tracking popup URL getter
     */
    public function getTrackingPopupUrlBySalesModel(Enterprise_Rma_Model_Rma|Enterprise_Rma_Model_Shipping $track): string
    {
        if ($track instanceof Enterprise_Rma_Model_Rma) {
            return $this->_getTrackingUrl('rma_id', $track);
        }
        return $this->_getTrackingUrl('track_id', $track, 'getEntityId');
    }

    /**
     * Retrieve tracking url with params
     */
    protected function _getTrackingUrl(
        string $key,
        Enterprise_Rma_Model_Shipping|Enterprise_Rma_Model_Rma $model,
        string $method = 'getId',
    ): string {
        $id = $method === 'getEntityId'
            ? ($model instanceof Enterprise_Rma_Model_Shipping ? $model->getEntityId() : $model->getId())
            : $model->getId();
        $param = [
            'hash' => Mage::helper('core')->urlEncode($key . ':' . $id . ':' . $model->getProtectCode()),
        ];

        $storeId = $model instanceof Enterprise_Rma_Model_Rma ? $model->getStoreId() : null;
        $storeModel = Mage::app()->getStore($storeId);
        return $storeModel->getUrl('rma/tracking/popup', $param);
    }

    /**
     * Decode url hash
     *
     * @return array{key?: string, id?: int, hash?: string}
     */
    public function decodeTrackingHash(string $hash): array
    {
        $parts = explode(':', Mage::helper('core')->urlDecode($hash));
        if (count($parts) === 3 && in_array($parts[0], $this->_allowedHashKeys, true)) {
            return ['key' => $parts[0], 'id' => (int) $parts[1], 'hash' => $parts[2]];
        }
        return [];
    }

    /**
     * Get whether selected product is returnable
     */
    public function canReturnProduct(
        Mage_Catalog_Model_Product $product,
        Mage_Core_Model_Store|int|string|null $storeId = null,
    ): bool {
        $isReturnable = $product->getData('is_returnable');
        $value = $isReturnable === null
            ? Enterprise_Rma_Model_Product_Source::ATTRIBUTE_ENABLE_RMA_USE_CONFIG
            : (int) $isReturnable;

        return match ($value) {
            Enterprise_Rma_Model_Product_Source::ATTRIBUTE_ENABLE_RMA_YES => true,
            Enterprise_Rma_Model_Product_Source::ATTRIBUTE_ENABLE_RMA_NO => false,
            default => Mage::getStoreConfigFlag(Enterprise_Rma_Model_Product_Source::XML_PATH_PRODUCTS_ALLOWED, $storeId),
        };
    }

    /**
     * Get formated date in store timezone
     */
    public function getFormatedDate(string $date): string
    {
        $timestamp = is_numeric($date) ? (int) $date : strtotime($date);
        $storeDate = Mage::app()->getLocale()->utcToStore(
            Mage::app()->getStore(),
            $timestamp !== false ? $timestamp : null,
        );

        return Mage::helper('core')
            ->formatDate($storeDate, Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
    }

    /**
     * Retrieves RMA item name for backend
     */
    public function getAdminProductName(Mage_Sales_Model_Order_Item $item): string
    {
        $name = (string) $item->getName();
        $result = [];
        $options = $item->getProductOptions();
        if ($options) {
            if (isset($options['options']) && is_array($options['options'])) {
                $result = array_merge($result, $options['options']);
            }
            if (isset($options['additional_options']) && is_array($options['additional_options'])) {
                $result = array_merge($result, $options['additional_options']);
            }
            if (isset($options['attributes_info']) && is_array($options['attributes_info'])) {
                $result = array_merge($result, $options['attributes_info']);
            }

            if (!empty($result)) {
                $implode = [];
                foreach ($result as $val) {
                    if (is_array($val)) {
                        $implode[] = (string) ($val['print_value'] ?? $val['value'] ?? '');
                    }
                }
                return $name . ' (' . implode(', ', $implode) . ')';
            }
        }
        return $name;
    }

    /**
     * Retrieves RMA item sku for backend
     */
    public function getAdminProductSku(Mage_Sales_Model_Order_Item $item): string
    {
        $name = (string) $item->getSku();
        if ($item->getProductType() === Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE) {
            $productOptions = $item->getProductOptions();
            if (isset($productOptions['simple_sku'])) {
                return (string) $productOptions['simple_sku'];
            }
        }
        return $name;
    }

    /**
     * Parses quantity depending on isQtyDecimal flag
     */
    public function parseQuantity(
        float|int|string|null $quantity,
        Enterprise_Rma_Model_Item $item,
    ): string|int|float {
        $quantity ??= $item->getOrigData('qty_requested');
        if ($item->getData('is_qty_decimal')) {
            return sprintf('%01.4f', (float) $quantity);
        }
        return (int) $quantity;
    }

    /**
     * Get Qty by status
     */
    public function getQty(Enterprise_Rma_Model_Item $item): string|int|float
    {
        $qty = $item->getData('qty_requested');
        $status = $item->getData('status');
        $qtyApproved = $item->getData('qty_approved');
        $qtyReturned = $item->getData('qty_returned');
        $qtyAuthorized = $item->getData('qty_authorized');

        if ($qtyApproved && $status == Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED) {
            $qty = $qtyApproved;
        } elseif ($qtyReturned
            && ($status == Enterprise_Rma_Model_Rma_Source_Status::STATE_RECEIVED
                || $status == Enterprise_Rma_Model_Rma_Source_Status::STATE_REJECTED)
        ) {
            $qty = $qtyReturned;
        } elseif ($qtyAuthorized && $status == Enterprise_Rma_Model_Rma_Source_Status::STATE_AUTHORIZED) {
            $qty = $qtyAuthorized;
        }

        return $this->parseQuantity(is_scalar($qty) ? $qty : null, $item);
    }
}
