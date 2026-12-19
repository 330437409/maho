<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry frontend search controller
 */
class Enterprise_GiftRegistry_SearchController extends Mage_Core_Controller_Front_Action
{
    /**
     * Check if gift registry is enabled on current store before all other actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::helper('enterprise_giftregistry')->isEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Get current customer session
     */
    protected function _getSession(): Mage_Customer_Model_Session
    {
        $session = Mage::getSingleton('customer/session');
        if (!$session instanceof Mage_Customer_Model_Session) {
            throw new Mage_Core_Exception('Customer session is unavailable.');
        }
        return $session;
    }

    /**
     * Initialize gift registry type model
     */
    protected function _initType(int|string $typeId): Enterprise_GiftRegistry_Model_Type
    {
        $type = Mage::getModel('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            throw new Mage_Core_Exception('Gift registry type model is unavailable.');
        }
        $type->setStoreId((int) Mage::app()->getStore()->getId())->load((int) $typeId);

        Mage::register('current_giftregistry_type', $type);
        return $type;
    }

    /**
     * Filter input form data
     *
     * @return array<string, mixed>
     */
    protected function _filterInputParams(mixed $params): array
    {
        if (!is_array($params)) {
            return [];
        }
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = $this->_filterInputParams($value);
            } elseif (is_scalar($value)) {
                $params[$key] = htmlspecialchars((string) $value);
            }
        }
        if (isset($params['type_id'])) {
            $type = $this->_initType((int) $params['type_id']);
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            $dateType = $config instanceof Enterprise_GiftRegistry_Model_Attribute_Config
                ? $config->getStaticDateType()
                : null;
            if ($dateType !== null) {
                $attribute = $type->getAttributeByCode($dateType);
                $format = is_array($attribute) && isset($attribute['date_format'])
                    ? (string) $attribute['date_format']
                    : null;

                $dateFields = [];
                $fromDate = $dateType . '_from';
                $toDate = $dateType . '_to';

                if (isset($params[$fromDate])) {
                    $dateFields[] = $fromDate;
                }
                if (isset($params[$toDate])) {
                    $dateFields[] = $toDate;
                }
                $params = $this->_filterInputDates($params, $dateFields, $format);
            }
        }
        return $params;
    }

    /**
     * Validate input search params
     */
    protected function _validateSearchParams(mixed $params): bool
    {
        if (empty($params) || !is_array($params) || empty($params['search'])) {
            $this->_getSession()->addNotice(
                Mage::helper('enterprise_giftregistry')->__('Please specify correct search options.'),
            );
            return false;
        }

        switch ($params['search']) {
            case 'type':
                if (empty($params['firstname']) || strlen((string) $params['firstname']) < 2) {
                    $this->_getSession()->addNotice(
                        Mage::helper('enterprise_giftregistry')
                            ->__('Please enter at least 2 letters of the first name.'),
                    );
                    return false;
                }
                if (empty($params['lastname']) || strlen((string) $params['lastname']) < 2) {
                    $this->_getSession()->addNotice(
                        Mage::helper('enterprise_giftregistry')
                            ->__('Please enter at least 2 letters of the last name.'),
                    );
                    return false;
                }
                break;

            case 'email':
                if (empty($params['email']) || !Mage::helper('core')->isValidEmail($params['email'])) {
                    $this->_getSession()->addNotice(
                        Mage::helper('enterprise_giftregistry')->__('Please input a valid email address.'),
                    );
                    return false;
                }
                break;

            case 'id':
                if (empty($params['id'])) {
                    $this->_getSession()->addNotice(
                        Mage::helper('enterprise_giftregistry')->__('Please specify gift registry ID.'),
                    );
                    return false;
                }
                break;

            default:
                $this->_getSession()->addNotice(
                    Mage::helper('enterprise_giftregistry')->__('Please specify correct search options.'),
                );
                return false;
        }
        return true;
    }

    /**
     * Convert dates in array from localized to internal format
     *
     * @param list<string> $dateFields
     * @return array<string, mixed>
     */
    protected function _filterInputDates(mixed $array, array $dateFields, ?string $format = null): array
    {
        if (empty($dateFields) || !is_array($array)) {
            return is_array($array) ? $array : [];
        }
        $format ??= Mage_Core_Model_Locale::FORMAT_TYPE_SHORT;

        $helper = Mage::helper('enterprise_giftregistry');
        foreach ($dateFields as $dateField) {
            if (array_key_exists($dateField, $array) && !empty($array[$dateField])) {
                $value = $array[$dateField];
                if (is_scalar($value)) {
                    $array[$dateField] = $helper->_filterDate((string) $value, $format);
                }
            }
        }
        return $array;
    }

    /**
     * Search index action
     */
    #[Maho\Config\Route('/giftregistry/search', name: 'enterprise.giftregistry.search.indexAlias', methods: ['GET'])]
    #[Maho\Config\Route('/giftregistry/search/index', name: 'enterprise.giftregistry.search.index', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry Search'));
        }
        $this->renderLayout();
    }

    /**
     * Search results action
     */
    #[Maho\Config\Route('/giftregistry/search/results', name: 'enterprise.giftregistry.search.results', methods: ['GET', 'POST'])]
    public function resultsAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');

        $params = $this->getRequest()->getParam('params');
        if (is_array($params) && $params !== []) {
            $this->_getSession()->setRegistrySearchData($params);
        } else {
            $params = $this->_getSession()->getRegistrySearchData();
        }

        if ($this->_validateSearchParams($params) && is_array($params)) {
            $entity = Mage::getModel('enterprise_giftregistry/entity');
            if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
                throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
            }
            $collection = $entity->getCollection();
            if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Entity_Collection) {
                throw new Mage_Core_Exception('Gift registry entity collection is unavailable.');
            }
            $results = $collection->applySearchFilters($this->_filterInputParams($params));

            $resultsBlock = $this->getLayout()->getBlock('giftregistry.search.results');
            if ($resultsBlock instanceof Enterprise_GiftRegistry_Block_Search_Results) {
                $resultsBlock->setSearchResults($results);
            }
        } else {
            $this->_redirect('*/*/index', ['_current' => true]);
            return;
        }
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry Search'));
        }
        $this->renderLayout();
    }

    /**
     * Load type specific advanced search attributes
     */
    #[Maho\Config\Route('/giftregistry/search/advanced', name: 'enterprise.giftregistry.search.advanced', methods: ['GET', 'POST'])]
    public function advancedAction(): void
    {
        $this->_initType((int) $this->getRequest()->getParam('type_id'));
        $this->loadLayout();
        $this->renderLayout();
    }
}
