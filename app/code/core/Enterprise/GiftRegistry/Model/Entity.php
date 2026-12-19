<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Entity data model
 *
 * @method Enterprise_GiftRegistry_Model_Resource_Entity _getResource()
 * @method Enterprise_GiftRegistry_Model_Resource_Entity getResource()
 * @method Enterprise_GiftRegistry_Model_Entity setTypeId(int $value)
 * @method int getCustomerId()
 * @method Enterprise_GiftRegistry_Model_Entity setCustomerId(int $value)
 * @method int getWebsiteId()
 * @method Enterprise_GiftRegistry_Model_Entity setWebsiteId(int $value)
 * @method int getIsPublic()
 * @method Enterprise_GiftRegistry_Model_Entity setIsPublic(int $value)
 * @method string getUrlKey()
 * @method Enterprise_GiftRegistry_Model_Entity setUrlKey(string $value)
 * @method string getTitle()
 * @method Enterprise_GiftRegistry_Model_Entity setTitle(string $value)
 * @method string getMessage()
 * @method Enterprise_GiftRegistry_Model_Entity setMessage(string $value)
 * @method string getShippingAddress()
 * @method Enterprise_GiftRegistry_Model_Entity setShippingAddress(string $value)
 * @method mixed getCustomValues()
 * @method Enterprise_GiftRegistry_Model_Entity setCustomValues(mixed $value)
 * @method int getIsActive()
 * @method Enterprise_GiftRegistry_Model_Entity setIsActive(int $value)
 * @method string getCreatedAt()
 * @method Enterprise_GiftRegistry_Model_Entity setCreatedAt(string $value)
 */
class Enterprise_GiftRegistry_Model_Entity extends Mage_Core_Model_Abstract
{
    /**
     * XML configuration paths
     */
    public const string XML_PATH_OWNER_EMAIL_IDENTITY = 'enterprise_giftregistry/owner_email/identity';
    public const string XML_PATH_OWNER_EMAIL_TEMPLATE = 'enterprise_giftregistry/owner_email/template';
    public const string XML_PATH_SHARE_EMAIL_IDENTITY = 'enterprise_giftregistry/sharing_email/identity';
    public const string XML_PATH_SHARE_EMAIL_TEMPLATE = 'enterprise_giftregistry/sharing_email/template';
    public const string XML_PATH_UPDATE_EMAIL_IDENTITY = 'enterprise_giftregistry/update_email/identity';
    public const string XML_PATH_UPDATE_EMAIL_TEMPLATE = 'enterprise_giftregistry/update_email/template';

    /**
     * Exception code
     */
    public const int EXCEPTION_CODE_HAS_REQUIRED_OPTIONS = 916;

    /**
     * Type object
     */
    protected ?Enterprise_GiftRegistry_Model_Type $_type = null;

    /**
     * Type id
     */
    protected ?int $_typeId = null;

    /**
     * Attributes array
     *
     * @var array<string, mixed>|null
     */
    protected ?array $_attributes = null;

    /**
     * @var array<int|string, string>|null
     */
    protected ?array $_optionsIsPublic = null;

    /**
     * @var array<int|string, string>|null
     */
    protected ?array $_optionsStatus = null;

    /**
     * @var array<string, string>|null
     */
    protected ?array $_dateFields = null;

    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/entity');
        parent::_construct();
    }

    /**
     * Add items to registry
     *
     * @param array<int|string, mixed> $itemsIds
     */
    public function addQuoteItems(array $itemsIds): int
    {
        $skippedItems = 0;
        $quote = Mage::getModel('sales/quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $skippedItems;
        }
        $quote->setWebsite(Mage::app()->getWebsite($this->getWebsiteId()));
        $customer = Mage::getModel('customer/customer')->load($this->getCustomerId());
        if ($customer instanceof Mage_Customer_Model_Customer) {
            $quote->loadByCustomer($customer);
        }

        foreach ($quote->getAllVisibleItems() as $item) {
            if (in_array($item->getId(), $itemsIds, false)) {
                if (!Mage::helper('enterprise_giftregistry')->canAddToGiftRegistry($item)) {
                    $skippedItems++;
                    continue;
                }
                $this->addItem($item);
            }
        }
        return $skippedItems;
    }

    /**
     * Add new product to registry
     */
    public function addItem(int|Mage_Sales_Model_Quote_Item $itemToAdd, ?Maho\DataObject $request = null): Enterprise_GiftRegistry_Model_Item
    {
        if ($itemToAdd instanceof Mage_Sales_Model_Quote_Item) {
            $productId = $itemToAdd->getProductId();
            $qty = $itemToAdd->getQty();
        } else {
            $productId = $itemToAdd;
            $qty = ($request && $request->getQty()) ? $request->getQty() : 1;
        }
        $product = $this->getProduct($productId);

        $typeInstance = $product->getTypeInstance(true);
        if ($typeInstance->hasRequiredOptions($product)
            && (!$request && !($itemToAdd instanceof Mage_Sales_Model_Quote_Item))
        ) {
            throw new Mage_Core_Exception('', self::EXCEPTION_CODE_HAS_REQUIRED_OPTIONS);
        }

        if ($itemToAdd instanceof Mage_Sales_Model_Quote_Item) {
            $cartCandidate = $itemToAdd->getProduct();
            $cartCandidate->setCustomOptions($itemToAdd->getOptionsByCode());
            $cartCandidates = [$cartCandidate];
        } else {
            if (!$request) {
                $request = new Maho\DataObject();
                $request->setBundleOption([]); // Bundle options mocking for compatibility
            }
            $cartCandidates = $product->getTypeInstance(true)->prepareForCart($request, $product);
        }

        if (is_string($cartCandidates)) { // prepare process has error, seems like we have bundle
            throw new Mage_Core_Exception($cartCandidates, self::EXCEPTION_CODE_HAS_REQUIRED_OPTIONS);
        }

        $item = Mage::getModel('enterprise_giftregistry/item');
        if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
            throw new Mage_Core_Exception('Gift registry item model is unavailable.');
        }
        $collection = $item->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            throw new Mage_Core_Exception('Gift registry item collection is unavailable.');
        }
        $items = $collection->addRegistryFilter((int) $this->getId());
        $matchedItem = null;

        foreach ($cartCandidates as $currentCandidate) {
            if (!is_object($currentCandidate) || !method_exists($currentCandidate, 'getParentProductId')) {
                continue;
            }
            if ($currentCandidate->getParentProductId()) {
                continue;
            }
            $alreadyExists = false;
            $productId = $currentCandidate->getId();

            foreach ($items as $itemForCheck) {
                if ($itemForCheck instanceof Enterprise_GiftRegistry_Model_Item
                    && $itemForCheck->isRepresentProduct($currentCandidate)
                ) {
                    $alreadyExists = true;
                    $matchedItem = $itemForCheck;
                    break;
                }
            }

            $candidateQty = $currentCandidate->getCartQty();
            if (!empty($candidateQty)) {
                $qty = $candidateQty;
            }

            if ($alreadyExists && $matchedItem instanceof Enterprise_GiftRegistry_Model_Item) {
                $matchedItem->setQty($matchedItem->getQty() + $qty)
                    ->save();
            } else {
                $customOptions = $currentCandidate->getCustomOptions();

                $item = Mage::getModel('enterprise_giftregistry/item');
                if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                    throw new Mage_Core_Exception('Gift registry item model is unavailable.');
                }

                $item->setEntityId($this->getId())
                    ->setProductId($productId)
                    ->setOptions($customOptions)
                    ->setQty($qty)
                    ->save();
            }
        }

        return $item;
    }

    /**
     * Retrieve store id used by this gift registry
     */
    public function getStoreId(): int
    {
        $storeId = $this->_getData('store_id');
        if (is_numeric($storeId) && (int) $storeId > 0) {
            return (int) $storeId;
        }
        $websiteId = (int) $this->getData('website_id');
        if ($websiteId > 0) {
            $store = Mage::app()->getWebsite($websiteId)->getDefaultStore();
            if ($store instanceof Mage_Core_Model_Store && $store->getId()) {
                return (int) $store->getId();
            }
        }
        return (int) Mage::app()->getStore()->getId();
    }

    /**
     * Send share email
     *
     * @param array{email?: string, name?: string}|string $recipient
     * @param array{name?: string, email?: string}|string|null $sender
     */
    public function sendShareRegistryEmail(
        array|string $recipient,
        int|string|null $storeId,
        ?string $message,
        array|string|null $sender = null,
    ): bool {

        if ($storeId === null || (int) $storeId === 0) {
            $storeId = $this->getStoreId();
        }
        $storeId = (int) $storeId;
        $store = Mage::app()->getStore($storeId);
        $mail = Mage::getModel('core/email_template');

        if (is_array($recipient)) {
            $recipientEmail = $recipient['email'] ?? '';
            $recipientName = $recipient['name'] ?? null;
        } else {
            $recipientEmail = $recipient;
            $recipientName = null;
        }

        if (is_array($sender)) {
            $identity = $sender;
        } else {
            $identity = $store->getConfig(self::XML_PATH_SHARE_EMAIL_IDENTITY);
        }

        $templateVars = [
            'store' => $store,
            'entity' => $this,
            'message' => $message,
            'recipient_name' => $recipientName,
            'url' => Mage::helper('enterprise_giftregistry')->getRegistryLink($this),
        ];

        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return false;
        }

        $mail->setDesignConfig(['area' => 'frontend', 'store' => $storeId]);
        $mail->sendTransactional(
            $store->getConfig(self::XML_PATH_SHARE_EMAIL_TEMPLATE),
            $identity,
            $recipientEmail,
            $recipientName,
            $templateVars,
        );


        return (bool) $mail->getSentSuccess();
    }

    /**
     * Send notification to owner on gift registry update
     *
     * @param array<int, array{ordered: mixed, fulfilled: mixed}> $updatedQty
     */
    public function sendUpdateRegistryEmail(array $updatedQty): bool
    {

        $owner = Mage::getModel('customer/customer')->load($this->getCustomerId());
        $store = Mage::app()->getStore();
        $mail = Mage::getModel('core/email_template');

        $this->setUpdatedQty($updatedQty);

        $templateVars = [
            'store' => $store,
            'owner' => $owner,
            'entity' => $this,
        ];

        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return false;
        }

        $mail->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
        $mail->sendTransactional(
            $store->getConfig(self::XML_PATH_UPDATE_EMAIL_TEMPLATE),
            $store->getConfig(self::XML_PATH_UPDATE_EMAIL_IDENTITY),
            $owner instanceof Mage_Customer_Model_Customer ? $owner->getEmail() : null,
            $owner instanceof Mage_Customer_Model_Customer ? $owner->getName() : null,
            $templateVars,
        );


        return (bool) $mail->getSentSuccess();
    }

    /**
     * Send notification to owner on successful creation of gift registry
     */
    public function sendNewRegistryEmail(): bool
    {

        $owner = Mage::getModel('customer/customer')->load($this->getCustomerId());
        $store = Mage::app()->getStore();
        $mail = Mage::getModel('core/email_template');

        $templateVars = [
            'store' => $store,
            'owner' => $owner,
            'entity' => $this,
            'url' => Mage::helper('enterprise_giftregistry')->getRegistryLink($this),
        ];

        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return false;
        }

        $mail->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
        $mail->sendTransactional(
            $store->getConfig(self::XML_PATH_OWNER_EMAIL_TEMPLATE),
            $store->getConfig(self::XML_PATH_OWNER_EMAIL_IDENTITY),
            $owner instanceof Mage_Customer_Model_Customer ? $owner->getEmail() : null,
            $owner instanceof Mage_Customer_Model_Customer ? $owner->getName() : null,
            $templateVars,
        );


        return (bool) $mail->getSentSuccess();
    }

    /**
     * Return comma-separated list of entity registrants
     */
    public function getRegistrants(): string
    {
        $collection = $this->getRegistrantsCollection();
        if ($collection->getSize()) {
            $registrants = [];
            foreach ($collection as $item) {
                if (!$item instanceof Enterprise_GiftRegistry_Model_Person) {
                    continue;
                }
                $nameParts = array_filter([
                    (string) $item->getFirstname(),
                    (string) $item->getMiddlename(),
                    (string) $item->getLastname(),
                ], static fn(string $part): bool => $part !== '');
                $registrants[] = implode(' ', $nameParts);
            }
            return implode(', ', $registrants);
        }
        return '';
    }

    /**
     * Return array of entity registrant roles
     *
     * @return list<string>
     */
    public function getRegistrantRoles(): array
    {
        $collection = $this->getRegistrantsCollection();
        $roles = [];
        if ($collection->getSize()) {
            foreach ($collection as $item) {
                if ($item instanceof Enterprise_GiftRegistry_Model_Person) {
                    $roles[] = (string) $item->getRole();
                }
            }
        }
        return $roles;
    }

    /**
     * Return entity registrants collection
     */
    public function getRegistrantsCollection(): Enterprise_GiftRegistry_Model_Resource_Person_Collection
    {
        $person = Mage::getModel('enterprise_giftregistry/person');
        if (!$person instanceof Enterprise_GiftRegistry_Model_Person) {
            throw new Mage_Core_Exception('Gift registry person model is unavailable.');
        }
        $collection = $person->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Person_Collection) {
            throw new Mage_Core_Exception('Gift registry person collection is unavailable.');
        }
        $collection->addRegistryFilter($this->getId());
        return $collection;
    }

    /**
     * Return entity items collection
     */
    public function getItemsCollection(): Enterprise_GiftRegistry_Model_Resource_Item_Collection
    {
        $item = Mage::getModel('enterprise_giftregistry/item');
        if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
            throw new Mage_Core_Exception('Gift registry item model is unavailable.');
        }
        $collection = $item->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            throw new Mage_Core_Exception('Gift registry item collection is unavailable.');
        }
        $collection->addRegistryFilter($this->getId());
        return $collection;
    }

    /**
     * Get active entity
     *
     * @deprecated after 1.9.1.1
     * @return false|Enterprise_GiftRegistry_Model_Entity
     */
    public function getActiveEntity(int $customerId): false|Enterprise_GiftRegistry_Model_Entity
    {
        $collection = $this->getCollection();
        if ($collection instanceof Enterprise_GiftRegistry_Model_Resource_Entity_Collection) {
            $collection->filterByCustomerId($customerId)->filterByActive();
            if ($collection->getSize()) {
                foreach ($collection as $entity) {
                    if ($entity instanceof Enterprise_GiftRegistry_Model_Entity) {
                        return $entity;
                    }
                }
            } else {
                Mage::throwException(Mage::helper('enterprise_giftregistry')->__('There is no active gift registries.'));
            }
        }
        return false;
    }

    /**
     * Load entity model by gift registry item id
     */
    public function loadByEntityItem(int $itemId): static
    {
        /** @var Enterprise_GiftRegistry_Model_Resource_Entity $resource */
        $resource = $this->_getResource();
        $resource->loadByEntityItem($this, $itemId);
        return $this;
    }

    /**
     * Set active entity
     */
    public function setActiveEntity(int $customerId, int $entityId): static
    {
        /** @var Enterprise_GiftRegistry_Model_Resource_Entity $resource */
        $resource = $this->_getResource();
        $resource->setActiveEntity($customerId, $entityId);
        return $this;
    }

    /**
     * Return formatted address data
     */
    public function getFormatedShippingAddress(): string
    {
        return (string) $this->exportAddress()->format('html');
    }

    /**
     * Return address object entity on data in GiftRegistry entity
     */
    public function exportAddress(): Mage_Customer_Model_Address
    {
        $address = Mage::getModel('customer/address');
        if (!$address instanceof Mage_Customer_Model_Address) {
            throw new Mage_Core_Exception('Customer address model is unavailable.');
        }
        $raw = $this->getData('shipping_address');
        $data = is_string($raw) && $raw !== ''
            ? unserialize($raw, ['allowed_classes' => false])
            : [];
        $address->setData(is_array($data) ? $data : []);
        return $address;
    }

    /**
     * Sets up address data to the GiftRegistry entity object
     */
    public function importAddress(Mage_Customer_Model_Address $address): static
    {
        $skip = ['increment_id', 'entity_type_id', 'parent_id', 'entity_id', 'attribute_set_id'];
        $data = [];
        $attributes = $address->getAttributes();
        foreach ($attributes as $attribute) {
            $attributeCode = (string) $attribute->getAttributeCode();
            if (!in_array($attributeCode, $skip, true)) {
                $data[$attributeCode] = $address->getData($attributeCode);
            }
        }
        $this->setData('shipping_address', serialize($data));
        return $this;
    }

    /**
     * Set type for Model using typeId
     */
    public function setTypeById(int|string $typeId): static|false
    {
        $this->_typeId = (int) $typeId;
        $type = Mage::getSingleton('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            $type = Mage::getModel('enterprise_giftregistry/type');
        }
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            return false;
        }
        $this->_type = $type;
        $this->_type->setStoreId(Mage::app()->getStore()->getStoreId());
        $this->setData('type_id', $this->_typeId);
        $this->_type->load($this->_typeId);
        if ($this->_type->getId()) {
            $attributes = $this->_type->getAttributes();
            $this->_attributes = is_array($attributes) ? $attributes : [];
            return $this;
        }
        return false;
    }

    /**
     * Get Entity type id
     */
    public function getTypeId(): ?int
    {
        return $this->_typeId;
    }

    /**
     * Get Entity type Name
     */
    public function getTypeLabel(): ?string
    {
        if ($this->_type !== null) {
            return (string) $this->_type->getLabel();
        }
        return null;
    }

    /**
     * Getter, returns all type custom attributes
     *
     * @return array<string, mixed>|null
     */
    public function getCustomAttributes(): ?array
    {
        return $this->_attributes;
    }

    /**
     * Getter, returns all ids for type custom attributes
     *
     * @return list<string>
     */
    public function getStaticTypeIds(): array
    {
        /** @var Enterprise_GiftRegistry_Model_Attribute_Config $config */
        $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
        return $config->getStaticTypesCodes();
    }

    /**
     * Getter, returns registrants custom attributes
     *
     * @return array<string, mixed>
     */
    public function getRegistrantAttributes(): array
    {
        $attributes = $this->getCustomAttributes();
        return is_array($attributes) && !empty($attributes['registrant']) && is_array($attributes['registrant'])
            ? $attributes['registrant']
            : [];
    }

    /**
     * Getter, return registry attributes
     *
     * @return array<string, mixed>
     */
    public function getRegistryAttributes(): array
    {
        $attributes = $this->getCustomAttributes();
        return is_array($attributes) && !empty($attributes['registry']) && is_array($attributes['registry'])
            ? $attributes['registry']
            : [];
    }

    /**
     * Getter, return array of valid values for privacy field
     *
     * @return array<int|string, string>
     */
    public function getOptionsIsPublic(): array
    {
        $this->_optionsIsPublic ??= [
            '0' => Mage::helper('enterprise_giftregistry')->__('Private'),
            '1' => Mage::helper('enterprise_giftregistry')->__('Public'),
        ];
        return $this->_optionsIsPublic;
    }

    /**
     * Getter, return array of valid values for status field
     *
     * @return array<int|string, string>
     */
    public function getOptionsStatus(): array
    {
        $this->_optionsStatus ??= [
            '0' => Mage::helper('enterprise_giftregistry')->__('Inactive'),
            '1' => Mage::helper('enterprise_giftregistry')->__('Active'),
        ];
        return $this->_optionsStatus;
    }

    /**
     * Validate entity attribute values
     *
     * @return true|list<string>
     */
    public function validate(): true|array
    {
        $errors = [];

        if (!Mage::helper('core')->isValidNotBlank($this->getTitle())) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter the title.');
        }

        if (!Mage::helper('core')->isValidNotBlank($this->getMessage())) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter the message.');
        }

        $isPublic = $this->getIsPublic();
        if (!Mage::helper('core')->isValidNotBlank($isPublic)) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter correct Privacy setting.');
        } elseif (!array_key_exists((string) $isPublic, $this->getOptionsIsPublic())
            && !array_key_exists((int) $isPublic, $this->getOptionsIsPublic())
        ) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter correct Privacy setting.');
        }

        $allCustomValues = $this->getCustomValues();
        if (!is_array($allCustomValues)) {
            $allCustomValues = [];
        }
        foreach ($this->getStaticTypeIds() as $static) {
            if ($this->hasData($static)) {
                $allCustomValues[$static] = $this->getData($static);
            }
        }

        $errorsCustom = Mage::helper('enterprise_giftregistry')->validateCustomAttributes(
            $allCustomValues,
            $this->getRegistryAttributes(),
        );
        if ($errorsCustom !== true) {
            $errors = empty($errors) ? $errorsCustom : array_merge($errors, $errorsCustom);
        }
        if (empty($errors)) {
            return true;
        }
        return $errors;
    }

    /**
     * Retrieve item product instance
     *
     * @throws Mage_Core_Exception
     */
    public function getProduct(int|string|null $productId): Mage_Catalog_Model_Product
    {
        $product = $this->_getData('product');
        if ($product instanceof Mage_Catalog_Model_Product) {
            return $product;
        }
        if (!$productId) {
            Mage::throwException(Mage::helper('enterprise_giftregistry')->__('Cannot specify product.'));
        }

        $product = Mage::getModel('catalog/product')->load($productId);
        if (!$product instanceof Mage_Catalog_Model_Product) {
            throw new Mage_Core_Exception('Product model is unavailable.');
        }

        $this->setData('product', $product);
        return $product;
    }

    /**
     * Import POST data to entity model
     *
     * @param array<string, mixed> $data
     */
    public function importData(array $data, bool $isAddAction = true): static
    {
        foreach ($this->getStaticTypeIds() as $code) {
            if (isset($data[$code])) {
                $this->setData($code, $data[$code]);
            }
        }

        $this->addData([
            'is_public' => isset($data['is_public']) ? (int) $data['is_public'] : null,
            'title' => !empty($data['title']) ? $data['title'] : null,
            'message' => !empty($data['message']) ? $data['message'] : null,
            'custom_values' => !empty($data['registry']) ? $data['registry'] : null,
            'is_active' => !empty($data['is_active']) ? $data['is_active'] : 0,
        ]);

        if ($isAddAction) {
            $customerSession = Mage::getSingleton('customer/session');
            $this->addData([
                'customer_id' => $customerSession->getCustomerId(),
                'website_id' => Mage::app()->getStore()->getWebsiteId(),
                'url_key' => $this->getGenerateKeyId(),
                'created_at' => Mage::app()->getLocale()->formatDateForDb('now'),
                'is_add_action' => true,
            ]);
        }
        return $this;
    }

    /**
     * Fetches field value from Entity object
     */
    public function getFieldValue(string $field): mixed
    {
        $data = $this->getData();
        if (isset($data[$field])) {
            return $data[$field];
        }
        if (isset($data['custom_values']) && is_array($data['custom_values'])
            && isset($data['custom_values'][$field])
        ) {
            return $data['custom_values'][$field];
        }
        return null;
    }

    /**
     * Generate unique url key
     */
    public function getGenerateKeyId(): string
    {
        return Mage::helper('core')->uniqHash();
    }

    /**
     * Fetch array of custom date types fields id and their format
     *
     * @return array<string, string>
     */
    public function getDateFieldArray(): array
    {
        if ($this->_dateFields === null) {
            $dateFields = [];
            $attributes = $this->getRegistryAttributes();
            foreach ($attributes as $id => $attribute) {
                if (is_array($attribute)
                    && isset($attribute['type'])
                    && ($attribute['type'] == 'date')
                    && isset($attribute['date_format'])
                ) {
                    $dateFields[(string) $id] = (string) $attribute['date_format'];
                }
            }
            $this->_dateFields = $dateFields;
        }
        return $this->_dateFields;
    }

    /**
     * Custom handler for giftregistry share email action
     */
    public function postDispatchShare(mixed $config, mixed $eventModel, mixed $processor): mixed
    {
        if (!is_object($processor) || !method_exists($processor, 'addEventChanges')) {
            return $eventModel;
        }
        $request = Mage::app()->getRequest();
        // Enterprise_Logging is an optional module and is not shipped by Maho.
        $changeClass = 'Enterprise_Logging_Model_Event_Changes';
        if (!class_exists($changeClass)) {
            return $eventModel;
        }
        $change = new $changeClass();
        if (!is_object($change) || !method_exists($change, 'setSourceName')) {
            return $eventModel;
        }

        $emails = $request->getParam('emails', '');
        if ($emails) {
            $change->setSourceName('share')->setOriginalData([])->setResultData(['emails' => $emails]);
            $processor->addEventChanges($change);
        }

        $message = $request->getParam('message', '');
        if ($emails) {
            $change->setSourceName('share')->setOriginalData([])->setResultData(['message' => $message]);
            $processor->addEventChanges($change);
        }

        return $eventModel;
    }

    /**
     * Load entity model by url key
     */
    public function loadByUrlKey(string $urlKey): static
    {
        /** @var Enterprise_GiftRegistry_Model_Resource_Entity $resource */
        $resource = $this->_getResource();
        $resource->loadByUrlKey($this, $urlKey);
        return $this;
    }

    /**
     * Validate gift registry items
     *
     * @param array<int|string, array<string, mixed>> $items
     */
    protected function _validateItems(array $items): void
    {
        foreach ($items as $id => $item) {
            $model = Mage::getSingleton('enterprise_giftregistry/item')->load($id);
            if ($model instanceof Enterprise_GiftRegistry_Model_Item
                && $model->getId()
                && $model->getEntityId() == $this->getId()
            ) {
                if (!isset($item['delete'])) {
                    /** @var Mage_CatalogInventory_Model_Stock_Item $stockItem */
                    $stockItem = Mage::getSingleton('cataloginventory/stock_item');
                    $stockItem->loadByProduct($model->getProductId());
                    // not Mage_Core_Exception intentionally
                    if ($stockItem->getIsQtyDecimal() == 0
                        && ($item['qty'] ?? null) != (int) ($item['qty'] ?? 0)
                    ) {
                        throw new Maho\Exception(
                            Mage::helper('enterprise_giftregistry')
                                ->__('Wrong gift registry item quantity specified.'),
                        );
                    }
                }
            } else {
                Mage::throwException(
                    Mage::helper('enterprise_giftregistry')->__('Wrong gift registry item ID specified.'),
                );
            }
        }
    }

    /**
     * Update gift registry items
     *
     * @param array<int|string, array<string, mixed>> $items
     */
    public function updateItems(array $items): static
    {
        $this->_validateItems($items);
        foreach ($items as $id => $item) {
            $model = Mage::getSingleton('enterprise_giftregistry/item')->load($id);
            if (!$model instanceof Enterprise_GiftRegistry_Model_Item) {
                continue;
            }
            if (isset($item['delete'])) {
                $model->delete();
            } else {
                $model->setQty($item['qty'] ?? 0);
                $model->setNote((string) ($item['note'] ?? ''));
                $model->save();
            }
        }
        return $this;
    }
}
