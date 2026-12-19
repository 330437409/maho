<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA model
 */
class Enterprise_Rma_Model_Rma extends Mage_Core_Model_Abstract
{
    /**
     * XML configuration paths
     */
    public const string XML_PATH_SECTION_RMA = 'sales/enterprise_rma/';
    public const string XML_PATH_ENABLED = 'sales/enterprise_rma/enabled';
    public const string XML_PATH_USE_STORE_ADDRESS = 'sales/enterprise_rma/use_store_address';

    /**
     * Rma Instance
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    /**
     * Rma items collection
     *
     * @var array<int, Enterprise_Rma_Model_Item>|null
     */
    protected ?array $_items = null;

    /**
     * Rma order object
     */
    protected ?Mage_Sales_Model_Order $_order = null;

    protected ?Enterprise_Rma_Model_Resource_Shipping_Collection $_trackingNumbers = null;

    protected ?Enterprise_Rma_Model_Shipping $_shippingLabel = null;

    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/rma');
        parent::_construct();
    }

    public function getStoreId(): ?int
    {
        $value = $this->getData('store_id');
        return $value === null ? null : (int) $value;
    }

    public function setStoreId(?int $value): static
    {
        return $this->setData('store_id', $value);
    }

    public function getStore(): Mage_Core_Model_Store
    {
        $store = $this->getData('store');
        if ($store instanceof Mage_Core_Model_Store) {
            return $store;
        }
        $storeId = $this->getStoreId();
        return Mage::app()->getStore($storeId ?? Mage::app()->getStore()->getId());
    }

    public function setStore(Mage_Core_Model_Store $store): static
    {
        $this->setData('store', $store);
        $this->setStoreId((int) $store->getId());
        return $this;
    }

    public function getProtectCode(): string
    {
        return (string) $this->getData('protect_code');
    }

    public function setProtectCode(?string $value): static
    {
        return $this->setData('protect_code', $value);
    }

    /**
     * Processing object before save data
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();

        if (!$this->getData('increment_id')) {
            $entityType = Mage::getSingleton('eav/config')->getEntityType('rma_item');
            $incrementId = $entityType->fetchNewIncrementId($this->getStoreId());
            if ($incrementId !== false) {
                $this->setData('increment_id', $incrementId);
            }
        }
        if (!$this->getData('is_update')) {
            $this->setData(
                'protect_code',
                substr(md5(uniqid((string) mt_rand(), true) . ':' . microtime(true)), 5, 6),
            );
        }
        return $this;
    }

    /**
     * Save related items
     */
    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();

        $gridModel = Mage::getModel('enterprise_rma/grid');
        if ($gridModel instanceof Enterprise_Rma_Model_Grid) {
            $gridModel->addData($this->getData());
            $gridModel->save();
        }

        $history = Mage::getModel('enterprise_rma/rma_status_history');
        if ($history instanceof Enterprise_Rma_Model_Rma_Status_History) {
            $history->setData('rma', $this);
            $history->saveSystemComment();
        }

        $itemsCollection = $this->getItemsCollection();
        if (is_array($itemsCollection)) {
            foreach ($itemsCollection as $item) {
                if ($item instanceof Enterprise_Rma_Model_Item) {
                    $item->save();
                }
            }
        }
        return $this;
    }

    /**
     * Return Entity Type ID
     */
    public function getEntityTypeId(): int
    {
        $entityTypeId = $this->getData('entity_type_id');
        if (!$entityTypeId) {
            $entityTypeId = (int) Mage::getSingleton('eav/config')->getEntityType('rma_item')->getId();
            $this->setData('entity_type_id', $entityTypeId);
        }
        return (int) $entityTypeId;
    }

    /**
     * Get available statuses for RMAs
     *
     * @return array<string, string>
     */
    public function getAllStatuses(): array
    {
        $statusSource = Mage::getModel('enterprise_rma/rma_source_status');
        return $statusSource instanceof Enterprise_Rma_Model_Rma_Source_Status
            ? $statusSource->getAllOptionsForGrid()
            : [];
    }

    /**
     * Get RMA's status label
     */
    public function getStatusLabel(): string
    {
        $label = $this->getData('status_label');
        if ($label === null) {
            $statusSource = Mage::getModel('enterprise_rma/rma_source_status');
            if ($statusSource instanceof Enterprise_Rma_Model_Rma_Source_Status) {
                $label = $statusSource->getItemLabel((string) $this->getData('status'));
            } else {
                $label = (string) $this->getData('status');
            }
            $this->setData('status_label', $label);
        }
        return (string) $label;
    }

    /**
     * Gets Rma items collection
     *
     * @return array<int, Enterprise_Rma_Model_Item>|null
     */
    public function getItemsCollection(): ?array
    {
        if ($this->getId() && !empty($this->_items)) {
            foreach ($this->_items as $item) {
                if (!$item->getData('rma_entity_id')) {
                    $item->setData('rma_entity_id', $this->getId());
                }
            }
        }
        return $this->_items;
    }

    /**
     * Get rma order object
     */
    public function getOrder(): Mage_Sales_Model_Order
    {
        if (!$this->_order) {
            $order = Mage::getModel('sales/order');
            if (!$order instanceof Mage_Sales_Model_Order) {
                throw new Mage_Core_Exception('Invalid order model.');
            }
            $order->load((int) $this->getData('order_id'));
            $this->_order = $order;
        }
        return $this->_order;
    }

    /**
     * Retrieves rma close availability
     */
    public function canClose(): bool
    {
        $status = $this->getData('status');
        if ($status === Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED
            || $status === Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED
        ) {
            return false;
        }

        return true;
    }

    /**
     * Close rma
     */
    public function close(): static
    {
        if ($this->canClose()) {
            $this->setData('status', Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED);
        }
        return $this;
    }

    /**
     * Save RMA
     *
     * @param array<string, mixed> $data
     * @return bool|static
     */
    public function saveRmaData(array $data): bool|static
    {
        $errors = 0;

        $customEmail = $this->getData('customer_custom_email');
        if ($customEmail) {
            $validateEmail = $this->_validateEmail((string) $customEmail);
            if (is_array($validateEmail)) {
                $session = Mage::getSingleton('core/session');
                foreach ($validateEmail as $error) {
                    $session->addError($error);
                }
                $session->setRmaFormData($data);
                $errors = 1;
            }
        }

        $itemModels = $this->_createItemsCollection($data);
        if (!$itemModels || $errors) {
            return false;
        }

        $this->save();
        $this->_rma = $this;
        return $this;
    }

    /**
     * Save Rma
     *
     * @deprecated DO NOT USE THIS METHOD
     * @return bool|static
     */
    public function saveRma(): bool|static
    {
        return $this->saveRmaData($_POST);
    }

    /**
     * Sending email with RMA data
     */
    public function sendNewRmaEmail(): static
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        return $this->_sendRmaEmailWithItems($configRmaEmail->getRootRmaEmail());
    }

    /**
     * Sending authorizing email with RMA data
     */
    public function sendAuthorizeEmail(): static
    {
        if (!$this->getData('is_send_auth_email')) {
            return $this;
        }
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        return $this->_sendRmaEmailWithItems($configRmaEmail->getRootAuthEmail());
    }

    /**
     * Sending email with RMA data
     */
    public function _sendRmaEmailWithItems(string $rootConfig): static
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        $configRmaEmail->init($rootConfig, $this->getStoreId());

        if (!$configRmaEmail->isEnabled()) {
            return $this;
        }

        $order = $this->getOrder();

        $mailTemplate = Mage::getModel('core/email_template');
        if (!$mailTemplate instanceof Mage_Core_Model_Email_Template) {
            return $this;
        }
        $copyTo = $configRmaEmail->getCopyTo();
        $copyMethod = $configRmaEmail->getCopyMethod();
        if ($copyTo && $copyMethod === 'bcc') {
            foreach ($copyTo as $email) {
                $mailTemplate->addBcc($email);
            }
        }

        if ($order->getCustomerIsGuest()) {
            $template = $configRmaEmail->getGuestTemplate();
            $billingAddress = $order->getBillingAddress();
            $customerName = $billingAddress ? $billingAddress->getName() : $order->getCustomerName();
        } else {
            $template = $configRmaEmail->getTemplate();
            $customerName = $order->getCustomerName();
        }

        $sendTo = [[
            'email' => $order->getCustomerEmail(),
            'name'  => $customerName,
        ]];
        $customEmail = $this->getData('customer_custom_email');
        if ($customEmail) {
            $sendTo[] = [
                'email' => (string) $customEmail,
                'name'  => $customerName,
            ];
        }
        if ($copyTo && $copyMethod === 'copy') {
            foreach ($copyTo as $email) {
                $sendTo[] = [
                    'email' => $email,
                    'name'  => null,
                ];
            }
        }

        $returnAddress = Mage::helper('enterprise_rma')->getReturnAddress('html', [], $this->getStoreId());
        $storeId = (int) $this->getStoreId();
        foreach ($sendTo as $recipient) {
            if (empty($recipient['email']) || $template === null) {
                continue;
            }
            $mailTemplate->setDesignConfig(['area' => 'frontend', 'store' => $storeId])
                ->sendTransactional(
                    $template,
                    $configRmaEmail->getIdentity(),
                    $recipient['email'],
                    $recipient['name'],
                    [
                        'rma'             => $this,
                        'order'           => $order,
                        'return_address'  => $returnAddress,
                        'item_collection' => $this->getItemsForDisplay(),
                    ],
                );
        }
        $this->setData('email_sent', true);

        return $this;
    }

    /**
     * Prepares Item's data
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    protected function _preparePost(array $item): array
    {
        $errors = false;
        $preparePost = [];
        $qtyKeys = ['qty_authorized', 'qty_returned', 'qty_approved'];

        ksort($item);
        foreach ($item as $key => $value) {
            if ($key === 'order_item_id') {
                $preparePost['order_item_id'] = (int) $value;
            } elseif ($key === 'qty_requested') {
                $preparePost['qty_requested'] = is_numeric($value) ? $value : 0;
            } elseif (in_array($key, $qtyKeys, true)) {
                $preparePost[$key] = is_numeric($value) ? (float) $value : '';
            } elseif ($key === 'resolution') {
                $preparePost['resolution'] = (int) $value;
            } elseif ($key === 'condition') {
                $preparePost['condition'] = (int) $value;
            } elseif ($key === 'reason') {
                $preparePost['reason'] = (int) $value;
            } elseif ($key === 'reason_other' && !empty($value)) {
                $preparePost['reason_other'] = $value;
            } else {
                $preparePost[$key] = $value;
            }
        }

        $order = $this->getOrder();
        $orderItemId = (int) ($preparePost['order_item_id'] ?? 0);
        $realItem = $order->getItemById($orderItemId);
        if (!$realItem) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Wrong RMA item requested.'));
        }

        $stat = Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING;
        if (!empty($preparePost['status'])) {
            $status = Mage::getModel('enterprise_rma/item_attribute_source_status');
            if ($status instanceof Enterprise_Rma_Model_Item_Attribute_Source_Status
                && $status->checkStatus((string) $preparePost['status'])
            ) {
                $stat = (string) $preparePost['status'];
            }
        }

        $preparePost['status'] = $stat;
        $preparePost['product_name'] = $realItem->getName();
        $preparePost['product_sku'] = $realItem->getSku();
        $preparePost['product_admin_name'] = Mage::helper('enterprise_rma')->getAdminProductName($realItem);
        $preparePost['product_admin_sku'] = Mage::helper('enterprise_rma')->getAdminProductSku($realItem);
        $preparePost['product_options'] = serialize($realItem->getProductOptions());
        $preparePost['is_qty_decimal'] = $realItem->getIsQtyDecimal();

        if ($preparePost['is_qty_decimal']) {
            $preparePost['qty_requested'] = (float) $preparePost['qty_requested'];
        } else {
            $preparePost['qty_requested'] = (int) $preparePost['qty_requested'];
            foreach ($qtyKeys as $key) {
                if (!empty($preparePost[$key])) {
                    $preparePost[$key] = (int) $preparePost[$key];
                }
            }
        }

        if ($preparePost['qty_requested'] <= 0) {
            $errors = true;
        }

        foreach ($qtyKeys as $key) {
            if (isset($preparePost[$key])
                && !is_string($preparePost[$key])
                && $preparePost[$key] <= 0
            ) {
                $errors = true;
            }
        }

        if ($errors) {
            $session = Mage::getSingleton('core/session');
            $session->addError(
                Mage::helper('enterprise_rma')->__('There is an error in quantities for item %s.', $preparePost['product_name']),
            );
        }

        return $preparePost;
    }

    /**
     * Checks Items Quantity in Return
     *
     * @param array<int, Enterprise_Rma_Model_Item> $itemModels
     * @return array{0: list<string>, 1: array<int|string, mixed>}|true
     */
    protected function _checkPost(array $itemModels, int|string|null $orderId): array|true
    {
        $errors = [];
        $errorKeys = [];
        $itemResource = Mage::getResourceModel('enterprise_rma/item');
        if (!$itemResource instanceof Enterprise_Rma_Model_Resource_Item) {
            return true;
        }
        if (!$this->getData('is_update')) {
            $availableItems = Mage::helper('enterprise_rma')->getOrderItems($orderId);
        } else {
            $availableItems = $itemResource->getOrderItemsCollection($orderId);
        }

        $itemsArray = [];
        foreach ($itemModels as $item) {
            $orderItemId = (int) $item->getData('order_item_id');
            if (!isset($itemsArray[$orderItemId])) {
                $itemsArray[$orderItemId] = (float) $item->getData('qty_requested');
            } else {
                $itemsArray[$orderItemId] += (float) $item->getData('qty_requested');
            }

            if ($this->getData('is_update')) {
                $validation = [];
                foreach (['qty_requested', 'qty_authorized', 'qty_returned', 'qty_approved'] as $tempQty) {
                    if ($item->getData($tempQty) === null) {
                        if ($item->getOrigData($tempQty) !== null) {
                            $validation[$tempQty] = (float) $item->getOrigData($tempQty);
                        }
                    } else {
                        $validation[$tempQty] = (float) $item->getData($tempQty);
                    }
                }
                $validation['dummy'] = -1;
                $previousValue = null;
                $escapedProductName = Mage::helper('enterprise_rma')->escapeHtml((string) $item->getData('product_name'));
                foreach ($validation as $key => $value) {
                    if ($previousValue !== null && $value > $previousValue) {
                        $errors[] = Mage::helper('enterprise_rma')->__('There is an error in quantities for item %s.', $escapedProductName);
                        $errorKeys[(int) $item->getId()] = $key;
                        $errorKeys['tabs'] = 'items_section';
                        break;
                    }
                    $previousValue = $value;
                }

                $qtyToStatus = [
                    'qty_authorized' => [
                        'name'   => Mage::helper('enterprise_rma')->__('Authorized Qty'),
                        'status' => Enterprise_Rma_Model_Rma_Source_Status::STATE_AUTHORIZED,
                    ],
                    'qty_returned' => [
                        'name'   => Mage::helper('enterprise_rma')->__('Returned Qty'),
                        'status' => Enterprise_Rma_Model_Rma_Source_Status::STATE_RECEIVED,
                    ],
                    'qty_approved' => [
                        'name'   => Mage::helper('enterprise_rma')->__('Approved Qty'),
                        'status' => Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED,
                    ],
                ];
                foreach ($qtyToStatus as $qtyKey => $qtyValue) {
                    if ($item->getData('status') === $qtyValue['status']
                        && $item->getOrigData('status') !== $qtyValue['status']
                        && !$item->getData($qtyKey)
                    ) {
                        $errors[] = Mage::helper('enterprise_rma')->__('%s for item %s cannot be empty.', $qtyValue['name'], $escapedProductName);
                        $errorKeys[(int) $item->getId()] = $qtyKey;
                        $errorKeys['tabs'] = 'items_section';
                    }
                }
            }
        }
        ksort($itemsArray);

        $availableItemsArray = [];
        foreach ($availableItems as $item) {
            $availableItemsArray[(int) $item->getId()] = [
                'name' => $item->getName(),
                'qty'  => (float) $item->getData('available_qty'),
            ];
        }

        foreach ($itemsArray as $key => $qty) {
            if (!array_key_exists($key, $availableItemsArray)) {
                $errors[] = Mage::helper('enterprise_rma')->__('You cannot return %s.', (string) $key);
                continue;
            }
            $escapedProductName = Mage::helper('enterprise_rma')->escapeHtml((string) $availableItemsArray[$key]['name']);
            if ($availableItemsArray[$key]['qty'] < $qty) {
                $errors[] = Mage::helper('enterprise_rma')->__('Quantity of %s is greater than you can return.', $escapedProductName);
                $errorKeys[$key] = 'qty_requested';
                $errorKeys['tabs'] = 'items_section';
            }
        }

        if (!empty($errors)) {
            return [$errors, $errorKeys];
        }
        return true;
    }

    /**
     * Create Items Collection
     *
     * @param array<string, mixed> $data
     * @return array<int, Enterprise_Rma_Model_Item>|false
     */
    protected function _createItemsCollection(array $data): array|false
    {
        $order = $this->getOrder();
        $itemModels = [];
        $errors = [];
        $errorKeys = [];

        $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
        foreach ($items as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            if (isset($item['items']) && is_array($item['items'])) {
                $itemModel = null;
                $firstModel = null;
                $files = [];
                foreach ($item['items'] as $id => $qty) {
                    if ($itemModel instanceof Enterprise_Rma_Model_Item) {
                        $firstModel = $itemModel;
                    }
                    $created = Mage::getModel('enterprise_rma/item');
                    if (!$created instanceof Enterprise_Rma_Model_Item) {
                        continue;
                    }
                    $itemModel = $created;
                    $subItem = $item;
                    unset($subItem['items']);
                    $subItem['order_item_id'] = $id;
                    $subItem['qty_requested'] = $qty;

                    $itemPost = $this->_preparePost($subItem);

                    $itemModel->setData($itemPost);
                    $f = $itemModel->prepareAttributes($itemPost, (int) $key);

                    /* Copy image(s) to another bundle items */
                    if (!empty($f)) {
                        $files = $f;
                    }
                    if (!empty($files) && $firstModel instanceof Enterprise_Rma_Model_Item) {
                        foreach ($files as $code) {
                            $itemModel->setData($code, $firstModel->getData($code));
                        }
                    }
                    $errors = array_merge($itemModel->getErrors(), $errors);

                    $itemModels[] = $itemModel;
                }
            } else {
                $itemModel = Mage::getModel('enterprise_rma/item');
                if (!$itemModel instanceof Enterprise_Rma_Model_Item) {
                    continue;
                }
                if (!empty($item['entity_id'])) {
                    $itemModel->load((int) $item['entity_id']);
                    if ($itemModel->getId()) {
                        if (empty($item['reason'])) {
                            $item['reason'] = $itemModel->getData('reason');
                        }
                        if (empty($item['reason_other'])) {
                            $item['reason_other'] = $itemModel->getData('reason_other') ?? '';
                        }
                        if (empty($item['condition'])) {
                            $item['condition'] = $itemModel->getData('condition');
                        }
                        if (empty($item['qty_requested'])) {
                            $item['qty_requested'] = $itemModel->getData('qty_requested');
                        }
                    }
                }

                $itemPost = $this->_preparePost($item);
                $itemModel->setData($itemPost);
                $itemModel->prepareAttributes($itemPost, (int) $key);
                $errors = array_merge($itemModel->getErrors(), $errors);
                if ($errors) {
                    $errorKeys['tabs'] = 'items_section';
                }

                $itemModels[] = $itemModel;

                if ($itemModel->getData('status') === Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED
                    && $itemModel->getOrigData('status') !== $itemModel->getData('status')
                ) {
                    $this->setData('is_send_auth_email', 1);
                }
            }
        }

        $result = $this->_checkPost($itemModels, $order->getId());
        if ($result !== true) {
            [$resultErrors, $errorKey] = $result;
            $errors = array_merge($resultErrors, $errors);
            $errorKeys = array_merge($errorKey, $errorKeys);
        }

        $session = Mage::getSingleton('core/session');
        $eMessages = $session->getMessages()->getErrors();

        if (!empty($errors) || !empty($eMessages)) {
            $session->setRmaFormData($data);
            if (!empty($errorKeys)) {
                $session->setRmaErrorKeys($errorKeys);
            }
            foreach ($errors as $message) {
                $session->addError($message);
            }
            return false;
        }
        $this->_items = $itemModels;
        return $itemModels;
    }

    /**
     * Validate email
     *
     * @return list<string>|true
     */
    protected function _validateEmail(string $value): array|true
    {
        $label = Mage::helper('enterprise_rma')->getContactEmailLabel();
        if (!Mage::helper('core')->isValidEmail($value)) {
            return [
                Mage::helper('enterprise_rma')->__('"%s" is not a valid email address.', $label),
            ];
        }
        return true;
    }

    /**
     * Get formated RMA created date in store timezone
     */
    public function getCreatedAtFormated(string $format): string
    {
        $dateValue = $this->getData('date_requested');
        $date = Mage::app()->getLocale()->utcToStore(
            $this->getStoreId(),
            $dateValue !== null ? (string) $dateValue : null,
        );
        return Mage::helper('core')->formatDate($date, $format, true);
    }

    /**
     * Gets Shipping Methods
     *
     * @return array<int, Mage_Sales_Model_Quote_Item>|array<int, Mage_Sales_Model_Quote_Address_Rate>|false
     */
    public function getShippingMethods(bool $returnItems = false): array|false
    {
        $itemResource = Mage::getResourceModel('enterprise_rma/item');
        if (!$itemResource instanceof Enterprise_Rma_Model_Resource_Item) {
            return false;
        }
        $rmaItems = $itemResource->getAuthorizedItems((int) $this->getId());
        $found = false;
        $address = null;

        if (!empty($rmaItems)) {
            $orderItemCollection = Mage::getResourceModel('sales/order_item_collection');
            if (!$orderItemCollection instanceof Mage_Sales_Model_Resource_Order_Item_Collection) {
                return false;
            }
            $quoteItemsCollection = $orderItemCollection
                ->addFieldToFilter('item_id', ['in' => array_keys($rmaItems)])
                ->getData();

            $quoteItems = [];
            $subtotal = $weight = $qty = $storeId = 0;
            foreach ($quoteItemsCollection as $item) {
                $itemModel = Mage::getModel('sales/quote_item');
                if (!$itemModel instanceof Mage_Sales_Model_Quote_Item) {
                    continue;
                }
                $itemId = (int) $item['item_id'];
                $item['qty'] = $rmaItems[$itemId]['qty'];
                $item['name'] = $rmaItems[$itemId]['product_name'];
                $item['row_total'] = $item['price'] * $item['qty'];
                $item['base_row_total'] = $item['base_price'] * $item['qty'];
                $item['row_total_with_discount'] = 0;
                $item['row_weight'] = $item['weight'] * $item['qty'];
                $item['price_incl_tax'] = $item['price'];
                $item['base_price_incl_tax'] = $item['base_price'];
                $item['row_total_incl_tax'] = $item['row_total'];
                $item['base_row_total_incl_tax'] = $item['base_row_total'];

                $quoteItems[] = $itemModel->setData($item);

                $subtotal += (float) $item['base_row_total'];
                $weight += (float) $item['row_weight'];
                $qty += (float) $item['qty'];

                if (!$storeId) {
                    $storeId = (int) $item['store_id'];
                    $order = Mage::getModel('sales/order');
                    if ($order instanceof Mage_Sales_Model_Order) {
                        $order->load((int) $item['order_id']);
                        $address = $order->getShippingAddress();
                    }
                }
                $quote = Mage::getModel('sales/quote');
                if ($quote instanceof Mage_Sales_Model_Quote) {
                    $quote->setStoreId($storeId);
                    $itemModel->setQuote($quote);
                }
            }

            if ($returnItems) {
                return $quoteItems;
            }

            if ($address === null) {
                return false;
            }
            $store = Mage::app()->getStore($storeId);
            $this->setStoreId($storeId);
            $this->setStore($store);

            $found = $this->_requestShippingRates($quoteItems, $address, $store, $subtotal, $weight, $qty);
        }

        return $found;
    }

    /**
     * Returns Shipping Rates
     *
     * @param array<int, Mage_Sales_Model_Quote_Item> $items
     * @return array<int, Mage_Sales_Model_Quote_Address_Rate>|false
     */
    protected function _requestShippingRates(
        array $items,
        Mage_Sales_Model_Order_Address $address,
        Mage_Core_Model_Store $store,
        float $subtotal,
        float $weight,
        float $qty,
    ): array|false {
        $shippingDestinationInfo = Mage::helper('enterprise_rma')->getReturnAddressModel($this->getStoreId());

        $request = Mage::getModel('shipping/rate_request');
        if (!$request instanceof Mage_Shipping_Model_Rate_Request) {
            return false;
        }
        $request->setAllItems($items);
        $regionId = $shippingDestinationInfo->getRegionId();
        $request->setDestCountryId($shippingDestinationInfo->getCountryId());
        $request->setDestRegionId($regionId);
        $request->setDestRegionCode(is_scalar($regionId) ? (string) $regionId : null);
        $request->setDestStreet($shippingDestinationInfo->getStreet(-1));
        $request->setDestCity($shippingDestinationInfo->getCity());
        $request->setDestPostcode($shippingDestinationInfo->getPostcode());
        $request->setDestCompanyName($shippingDestinationInfo->getCompany());

        $request->setPackageValue($subtotal);
        $request->setPackageValueWithDiscount($subtotal);
        $request->setPackageWeight($weight);
        $request->setPackageQty($qty);

        $request
            ->setOrigCountryId($address->getCountryId())
            ->setOrigCountry($address->getCountryId())
            ->setOrigState($address->getRegionId())
            ->setOrigRegionCode($address->getRegionId())
            ->setOrigCity($address->getCity())
            ->setOrigPostcode($address->getPostcode())
            ->setOrigPostal($address->getPostcode())
            ->setOrigCompanyName($address->getCompany() ?: 'NA')
            ->setOrig(true);

        $request->setPackagePhysicalValue($subtotal);
        $request->setFreeMethodWeight(0);
        $request->setStoreId($store->getId());
        $request->setWebsiteId($store->getWebsiteId());
        $request->setBaseCurrency($store->getBaseCurrency());
        $request->setPackageCurrency($store->getCurrentCurrency());

        if ($request->getOrigCountryId() !== $request->getDestCountryId() && $request->getPackageValue() < 1) {
            $request->setPackageCustomsValue(1);
        }

        $request->setIsReturn(true);

        $shipping = Mage::getModel('shipping/shipping');
        if (!$shipping instanceof Mage_Shipping_Model_Shipping) {
            return false;
        }
        $result = $shipping
            ->setCarrierAvailabilityConfigField('active_rma')
            ->collectRates($request)
            ->getResult();

        $found = [];
        $shippingRates = $result->getAllRates();
        $carriers = array_keys(Mage::helper('enterprise_rma')->getShippingCarriers());

        foreach ($shippingRates as $shippingRate) {
            if (in_array($shippingRate->getCarrier(), $carriers)) {
                $rateModel = Mage::getModel('sales/quote_address_rate');
                if ($rateModel instanceof Mage_Sales_Model_Quote_Address_Rate) {
                    $found[] = $rateModel->importShippingRate($shippingRate);
                }
            }
        }
        return $found ?: false;
    }

    /**
     * Get collection of tracking on this RMA
     */
    public function getTrackingNumbers(): Enterprise_Rma_Model_Resource_Shipping_Collection
    {
        if ($this->_trackingNumbers === null) {
            $shipping = Mage::getModel('enterprise_rma/shipping');
            if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                throw new Mage_Core_Exception('Invalid shipping model.');
            }
            $collection = $shipping->getCollection();
            if (!$collection instanceof Enterprise_Rma_Model_Resource_Shipping_Collection) {
                throw new Mage_Core_Exception('Invalid shipping collection.');
            }
            $this->_trackingNumbers = $collection
                ->addFieldToFilter('rma_entity_id', $this->getEntityId())
                ->addFieldToFilter('is_admin', ['neq' => Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_LABEL]);
        }
        return $this->_trackingNumbers;
    }

    /**
     * Get shipping label RMA
     */
    public function getShippingLabel(): Enterprise_Rma_Model_Shipping
    {
        if ($this->_shippingLabel === null) {
            $shipping = Mage::getModel('enterprise_rma/shipping');
            if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                throw new Mage_Core_Exception('Invalid shipping model.');
            }
            $this->_shippingLabel = $shipping->getShippingLabelByRma($this);
        }
        return $this->_shippingLabel;
    }

    /**
     * Defines whether RMA status and RMA Items statuses allow to create shipping label
     */
    public function isAvailableForPrintLabel(): bool
    {
        return $this->_isRmaAvailableForPrintLabel() && $this->_isItemsAvailableForPrintLabel();
    }

    /**
     * Defines whether RMA status allow to create shipping label
     */
    protected function _isRmaAvailableForPrintLabel(): bool
    {
        $status = $this->getData('status');
        return $status !== Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED
            && $status !== Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED
            && $status !== Enterprise_Rma_Model_Rma_Source_Status::STATE_PENDING;
    }

    /**
     * Defines whether RMA items' statuses allow to create shipping label
     */
    protected function _isItemsAvailableForPrintLabel(): bool
    {
        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            return false;
        }
        $collection->addFieldToFilter('rma_entity_id', $this->getEntityId());

        $return = false;
        foreach ($collection as $item) {
            if (!$item instanceof Enterprise_Rma_Model_Item) {
                continue;
            }
            if (!in_array(
                $item->getData('status'),
                [
                    Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
                    Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED,
                ],
                true,
            )) {
                return false;
            }
            $qtyAuthorized = $item->getData('qty_authorized');
            if ($item->getData('status') === Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED
                && is_numeric($qtyAuthorized)
                && $qtyAuthorized > 0
            ) {
                $return = true;
            }
        }
        return $return;
    }

    /**
     * Get collection of RMA Items with common order rules to be displayed in different lists
     */
    public function getItemsForDisplay(bool $withoutAttributes = false): Enterprise_Rma_Model_Resource_Item_Collection
    {
        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            throw new Mage_Core_Exception('Invalid item collection.');
        }
        $collection->addFieldToFilter('rma_entity_id', $this->getEntityId())
            ->setOrder('order_item_id')
            ->setOrder('entity_id');

        if (!$withoutAttributes) {
            $collection->addAttributeToSelect('*');
        }
        return $collection;
    }

    /**
     * Get button disabled status
     */
    public function getButtonDisabledStatus(): bool
    {
        $statusSource = Mage::getModel('enterprise_rma/rma_source_status');
        return $statusSource instanceof Enterprise_Rma_Model_Rma_Source_Status
            && $statusSource->getButtonDisabledStatus((string) $this->getData('status'))
            && $this->_isItemsNotInPendingStatus();
    }

    /**
     * Defines whether RMA items' not in pending status
     */
    public function _isItemsNotInPendingStatus(): bool
    {
        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            return true;
        }
        $collection->addFieldToFilter('rma_entity_id', $this->getEntityId());

        foreach ($collection as $item) {
            if ($item instanceof Enterprise_Rma_Model_Item
                && $item->getData('status') == Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING
            ) {
                return false;
            }
        }
        return true;
    }
}
