<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Permissions observer
 */
class Enterprise_AdminGws_Model_Observer extends Enterprise_AdminGws_Model_Observer_Abstract
{
    public const string XML_PATH_ACL_DENY_RULES = 'adminhtml/enterprise/admingws/acl_deny';
    public const string XML_PATH_VALIDATE_CALLBACK = 'adminhtml/enterprise/admingws/';

    public const string ACL_WEBSITE_LEVEL = 'website_level';
    public const string ACL_STORE_LEVEL = 'store_level';

    protected ?Mage_Core_Model_Resource_Store_Group_Collection $_storeGroupCollection = null;

    /**
     * @var array<string, array<string, string|array{0: string, 1: string}>>
     */
    protected array $_callbacks = [];

    /**
     * @var array{full: array<string, array<string, array<string, string|array{0: string, 1: string}>>>, partial: array<string, array<string, string|array{0: string, 1: string}>>}|null
     */
    protected ?array $_controllersMap = null;

    /**
     * Put websites/stores permissions data after loading admin role
     */
    #[Maho\Config\Observer(
        'admin_roles_load_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_add_data_after_role_load',
    )]
    public function addDataAfterRoleLoad(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        if (!$object instanceof Mage_Admin_Model_Roles) {
            return $this;
        }
        $gwsIsAll = (bool) (int) $object->getData('gws_is_all');
        $object->setData('gws_is_all', $gwsIsAll);

        $storeGroupIds = [];

        // set all websites and store groups
        if ($gwsIsAll) {
            $object->setData('gws_websites', array_map(intval(...), array_keys(Mage::app()->getWebsites())));
            foreach ($this->_getAllStoreGroups() as $storeGroup) {
                $storeGroupIds[] = (int) $storeGroup->getId();
            }
            $object->setData('gws_store_groups', $storeGroupIds);
        } else {
            // set selected website ids
            $rawWebsites = $object->getData('gws_websites');
            if (is_array($rawWebsites)) {
                $websiteIds = array_map(intval(...), $rawWebsites);
            } elseif (is_string($rawWebsites) && $rawWebsites !== '') {
                $websiteIds = array_map(intval(...), explode(',', $rawWebsites));
            } else {
                $websiteIds = [];
            }
            $object->setData('gws_websites', $websiteIds);

            // set either the set store group ids or all of allowed websites
            $rawStoreGroups = $object->getData('gws_store_groups');
            if (is_array($rawStoreGroups)) {
                $storeGroupIds = array_map(intval(...), $rawStoreGroups);
            } elseif (is_string($rawStoreGroups) && $rawStoreGroups !== '') {
                $storeGroupIds = array_map(intval(...), explode(',', $rawStoreGroups));
            } elseif ($websiteIds) {
                foreach ($this->_getAllStoreGroups() as $storeGroup) {
                    if (in_array($storeGroup->getWebsiteId(), $websiteIds)) {
                        $storeGroupIds[] = (int) $storeGroup->getId();
                    }
                }
            }
            $object->setData('gws_store_groups', $storeGroupIds);
        }

        // determine and set store ids
        $storeIds = [];
        foreach (Mage::app()->getStores() as $store) {
            if (in_array($store->getGroupId(), $storeGroupIds)) {
                $storeIds[] = (int) $store->getId();
            }
        }
        $object->setData('gws_stores', $storeIds);

        // set relevant website ids from allowed store group ids
        $relevantWebsites = [];
        foreach ($this->_getAllStoreGroups() as $storeGroup) {
            if (in_array($storeGroup->getId(), $storeGroupIds)) {
                $website = $storeGroup->getWebsite();
                if ($website) {
                    $relevantWebsites[] = (int) $website->getId();
                }
            }
        }
        $object->setData('gws_relevant_websites', array_values(array_unique($relevantWebsites)));

        return $this;
    }

    /**
     * Get all store groups
     */
    protected function _getAllStoreGroups(): Mage_Core_Model_Resource_Store_Group_Collection
    {
        if ($this->_storeGroupCollection === null) {
            $collection = Mage::getResourceSingleton('core/store_group_collection');
            if (!$collection instanceof Mage_Core_Model_Resource_Store_Group_Collection) {
                Mage::throwException('Unable to load store group collection.');
            }
            $this->_storeGroupCollection = $collection;
        }
        return $this->_storeGroupCollection;
    }

    /**
     * Transform array of website ids and array of store group ids into comma-separated strings
     */
    #[Maho\Config\Observer(
        'admin_roles_save_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_set_data_before_role_save',
    )]
    public function setDataBeforeRoleSave(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        if (!$object instanceof Mage_Admin_Model_Roles) {
            return $this;
        }
        $rawWebsiteIds = $object->getData('gws_websites');
        if (empty($rawWebsiteIds)) {
            $websiteIds = [];
        } elseif (is_array($rawWebsiteIds)) {
            $websiteIds = $rawWebsiteIds;
        } else {
            $websiteIds = explode(',', (string) $rawWebsiteIds);
        }

        $rawStoreGroupIds = $object->getData('gws_store_groups');
        if (empty($rawStoreGroupIds)) {
            $storeGroupIds = [];
        } elseif (is_array($rawStoreGroupIds)) {
            $storeGroupIds = $rawStoreGroupIds;
        } else {
            $storeGroupIds = explode(',', (string) $rawStoreGroupIds);
        }

        $gwsIsAll = (bool) (int) $object->getData('gws_is_all');

        // validate specified data
        if (!$gwsIsAll && empty($websiteIds) && empty($storeGroupIds)) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('Please specify at least one website or one store group.'),
            );
        }
        if (!$this->_role->getIsAll() && $gwsIsAll) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('Not enough permissions to set All Scopes to a Role.'),
            );
        }

        if ($websiteIds) {
            $allWebsiteIds = array_keys(Mage::app()->getWebsites());
            foreach ($websiteIds as $websiteId) {
                if (!in_array($websiteId, $allWebsiteIds)) {
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')->__('Wrong website ID: %d', (int) $websiteId),
                    );
                }
                // prevent granting disallowed websites
                if (!$this->_role->getIsAll() && !$this->_role->hasWebsiteAccess($websiteId, true)) {
                    $website = Mage::app()->getWebsite($websiteId);
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')->__(
                            'Website "%s" is not allowed in your current permission scope.',
                            $website ? $website->getName() : '',
                        ),
                    );
                }
            }
        }

        if ($storeGroupIds) {
            $allStoreGroups = [];
            foreach (Mage::app()->getWebsites() as $website) {
                $allStoreGroups = array_merge($allStoreGroups, $website->getGroupIds());
            }
            foreach ($storeGroupIds as $storeGroupId) {
                if (!in_array($storeGroupId, $allStoreGroups)) {
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')->__('Wrong store ID: %d', (int) $storeGroupId),
                    );
                }
                // prevent granting disallowed store group
                if (count(array_diff($storeGroupIds, $this->_role->getStoreGroupIds()))
                    && !$this->_role->getIsAll()
                ) {
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')
                            ->__('Not enough permissions to save specified Combination of Store Scopes.'),
                    );
                }
            }
        }

        $object->setData('gws_websites', implode(',', $websiteIds));
        $object->setData('gws_store_groups', implode(',', $storeGroupIds));

        return $this;
    }

    /**
     * Prepare role object permissions data before saving
     */
    #[Maho\Config\Observer(
        'admin_permissions_role_prepare_save',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_prepare_role_save',
    )]
    public function prepareRoleSave(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        $request = $observer->getEvent()?->getRequest();
        if (!$object instanceof Mage_Admin_Model_Roles || !$request instanceof Mage_Core_Controller_Request_Http) {
            return $this;
        }

        $isAll = (int) $request->getPost('gws_is_all');
        $websiteIds = $request->getPost('gws_websites');
        if (!is_array($websiteIds)) {
            $websiteIds = [];
        }
        $storeGroupIds = $request->getPost('gws_store_groups');
        if (!is_array($storeGroupIds)) {
            $storeGroupIds = [];
        }

        $object->setData('gws_is_all', $isAll);
        if (!$isAll) {
            $object->setData('gws_websites', array_values($websiteIds));
            $object->setData('gws_store_groups', array_values($storeGroupIds));
        }
        return $this;
    }

    /**
     * Copy permission scopes to new specified website
     */
    #[Maho\Config\Observer(
        'staging_website_create_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_copy_website_permissions',
    )]
    public function copyWebsiteCopyPermissions(Maho\Event\Observer $observer): void
    {
        $oldWebsiteId = (string) ($observer->getEvent()?->getOldWebsiteId() ?? '');
        $newWebsiteId = (string) ($observer->getEvent()?->getNewWebsiteId() ?? '');
        $roles = Mage::getResourceSingleton('admin/roles_collection');
        if (!$roles instanceof Mage_Admin_Model_Resource_Roles_Collection) {
            return;
        }
        foreach ($roles as $role) {
            if (!$role instanceof Mage_Admin_Model_Roles) {
                continue;
            }
            $shouldRoleBeUpdated = false;
            $rawWebsites = $role->getData('gws_websites');
            $roleWebsites = is_array($rawWebsites)
                ? array_map(strval(...), $rawWebsites)
                : (is_string($rawWebsites) && $rawWebsites !== '' ? explode(',', $rawWebsites) : []);
            if (!$role->getData('gws_is_all') && $roleWebsites) {
                if (in_array($oldWebsiteId, $roleWebsites)) {
                    $roleWebsites[] = $newWebsiteId;
                    $shouldRoleBeUpdated = true;
                }
            }
            if ($shouldRoleBeUpdated) {
                $role->setData('gws_websites', implode(',', $roleWebsites));
                $role->save();
            }
        }
    }

    /**
     * Reinit stores only with allowed scopes
     */
    #[Maho\Config\Observer(
        'controller_action_predispatch',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_admin_controller_predispatch',
    )]
    public function adminControllerPredispatch(Maho\Event\Observer $observer): void
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');

        if ($session->isLoggedIn()) {
            $user = $session->getUser();
            if (!$user) {
                return;
            }
            // load role with true websites and store groups
            $this->_role->setAdminRole($user->getRole());

            if (!$this->_role->getIsAll()) {
                // disable single store mode
                Mage::app()->setIsSingleStoreModeAllowed(false);

                // cleanup Mage::app() from disallowed stores
                Mage::app()->reinitStores();

                // completely block some admin menu items
                $this->_denyAclLevelRules(self::ACL_WEBSITE_LEVEL);
                if (count($this->_role->getWebsiteIds()) === 0) {
                    $this->_denyAclLevelRules(self::ACL_STORE_LEVEL);
                }
                // cleanup dropdowns for forms/grids that are supposed to be built in future
                $systemStore = Mage::getSingleton('adminhtml/system_store');
                if ($systemStore instanceof Mage_Adminhtml_Model_System_Store) {
                    $systemStore->setIsAdminScopeAllowed(false)->reload();
                }
            }

            // inject into request predispatch to block disallowed actions
            $this->validateControllerPredispatch($observer);
        }
    }

    /**
     * Check access to massaction status block
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_grid_prepare_massaction',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_product_prepare_massaction',
    )]
    public function catalogProductPrepareMassAction(Maho\Event\Observer $observer): static
    {
        if ($this->_role->getIsAll()) {
            return $this;
        }

        $request = Mage::app()->getRequest();
        $storeId = $request ? $request->getParam('store', Mage_Core_Model_App::ADMIN_STORE_ID) : Mage_Core_Model_App::ADMIN_STORE_ID;
        if ($this->_role->hasStoreAccess(is_scalar($storeId) ? $storeId : Mage_Core_Model_App::ADMIN_STORE_ID)) {
            return $this;
        }

        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            return $this;
        }
        $massActionBlock = $block->getMassactionBlock();
        $massActionBlock->removeItem('status');
        $massActionBlock->removeItem('attributes');

        return $this;
    }

    /**
     * Deny acl level rules.
     */
    protected function _denyAclLevelRules(string $level): static
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');
        $user = $session->getUser();
        $acl = $session->getAcl();
        if (!$user || !$acl) {
            return $this;
        }

        $node = Mage::getConfig()?->getNode(self::XML_PATH_ACL_DENY_RULES . '/' . $level);
        if (!$node) {
            return $this;
        }
        foreach ($node->children() as $rule) {
            $resource = (string) $rule;
            if ($resource !== '') {
                $acl->deny($user->getAclRole(), $resource);
            }
        }
        return $this;
    }

    /**
     * Limit a collection
     */
    #[Maho\Config\Observer(
        'core_collection_abstract_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_core_collection',
    )]
    #[Maho\Config\Observer(
        'eav_collection_abstract_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_eav_collection',
    )]
    #[Maho\Config\Observer(
        'log_visitor_collection_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_log_visitor_collection',
    )]
    public function limitCollection(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $collection = $observer->getEvent()?->getCollection();
        if (!is_object($collection)) {
            return;
        }
        $callback = $this->_pickCallback('collection_load_before', $collection);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/collections', $collection);
    }

    /**
     * Validate / update a model before saving it
     */
    #[Maho\Config\Observer(
        'model_save_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_save_before',
    )]
    public function validateModelSaveBefore(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        $callback = $this->_pickCallback('model_save_before', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Initialize a model after loading it
     */
    #[Maho\Config\Observer(
        'model_load_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_load_after',
    )]
    public function validateModelLoadAfter(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        $callback = $this->_pickCallback('model_load_after', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Validate a model before delete
     */
    #[Maho\Config\Observer(
        'model_delete_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_delete_before',
    )]
    public function validateModelDeleteBefore(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }

        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        $callback = $this->_pickCallback('model_delete_before', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Validate page by current request (module, controller, action)
     */
    public function validateControllerPredispatch(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }

        // initialize controllers map
        if ($this->_controllersMap === null) {
            $this->_controllersMap = ['full' => [], 'partial' => []];
            $node = Mage::getConfig()?->getNode(self::XML_PATH_VALIDATE_CALLBACK . 'controller_predispatch');
            if (!$node) {
                return;
            }
            foreach ($node->children() as $actionName => $method) {
                [$module, $controller, $action] = array_pad(explode('__', (string) $actionName), 3, '');
                if ($action) {
                    $this->_controllersMap['full'][$module][$controller][$action]
                        = $this->_recognizeCallbackString((string) $method);
                } else {
                    $this->_controllersMap['partial'][$module][$controller]
                        = $this->_recognizeCallbackString((string) $method);
                }
            }
        }

        // map request to validator callback
        $request = Mage::app()->getRequest();
        if (!$request) {
            return;
        }
        $routeName = $request->getRouteName();
        $controllerName = strtolower((string) $request->getControllerName());
        $actionName = (string) $request->getActionName();
        $callback = false;
        if ($routeName !== null
            && isset($this->_controllersMap['full'][$routeName][$controllerName][$actionName])
        ) {
            $callback = $this->_controllersMap['full'][$routeName][$controllerName][$actionName];
        } elseif ($routeName !== null
            && isset($this->_controllersMap['partial'][$routeName][$controllerName])
        ) {
            $callback = $this->_controllersMap['partial'][$routeName][$controllerName];
        }

        if ($callback) {
            $controllerAction = $observer->getEvent()?->getControllerAction();
            if (!$controllerAction instanceof Mage_Core_Controller_Varien_Action) {
                return;
            }
            $this->_invokeCallback($callback, 'enterprise_admingws/controllers', $controllerAction);
        }
    }

    /**
     * Apply restrictions to misc blocks before html
     */
    #[Maho\Config\Observer(
        'adminhtml_block_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_restrict_blocks',
    )]
    public function restrictBlocks(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }
        $callback = $this->_pickCallback('block_html_before', $block);
        if (!$callback) {
            return;
        }
        /* the $observer is used intentionally */
        $this->_invokeCallback($callback, 'enterprise_admingws/blocks', $observer);
    }

    /**
     * Get a limiter callback for an instance from mappers configuration
     *
     * @return string|array{0: string, 1: string}|false
     */
    public function _pickCallback(string $callbackGroup, object $instance): string|array|false
    {
        $instanceClass = $instance::class;

        // gather callbacks from mapper configuration
        if (!isset($this->_callbacks[$callbackGroup])) {
            $this->_callbacks[$callbackGroup] = [];
            $config = Mage::getConfig();
            if (!$config) {
                return false;
            }
            $node = $config->getNode(self::XML_PATH_VALIDATE_CALLBACK . $callbackGroup);
            if (!$node) {
                return false;
            }
            foreach ($node->children() as $className => $callback) {
                $factoryClassName = str_replace('__', '/', (string) $className);
                switch ($callbackGroup) {
                    case 'collection_load_before':
                        if (str_starts_with($factoryClassName, '_')) {
                            $className = $config->getModelClassName(substr($factoryClassName, 1));
                        } else {
                            $className = $config->getResourceModelClassName($factoryClassName);
                        }
                        break;
                    case 'block_html_before':
                        $className = $config->getBlockClassName($factoryClassName);
                        break;
                    default:
                        $className = $config->getModelClassName($factoryClassName);
                }
                if ($className) {
                    $this->_callbacks[$callbackGroup][$className]
                        = $this->_recognizeCallbackString((string) $callback);
                }
            }
        }

        /**
         * Determine callback for current instance
         * Explicit class name has priority before inherited classes
         */
        $result = false;
        if (isset($this->_callbacks[$callbackGroup][$instanceClass])) {
            $result = $this->_callbacks[$callbackGroup][$instanceClass];
        } else {
            foreach ($this->_callbacks[$callbackGroup] as $className => $callback) {
                if ($instance instanceof $className) {
                    $result = $callback;
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * Seek for factory class name in specified callback string
     *
     * @return string|array{0: string, 1: string}
     */
    protected function _recognizeCallbackString(string $callbackString): string|array
    {
        if (preg_match('/^([^:]+?)::([^:]+?)$/', $callbackString, $matches)) {
            return [$matches[1], $matches[2]];
        }
        return $callbackString;
    }

    /**
     * Invoke specified callback depending on whether it is a string or array
     *
     * @param string|array{0: string, 1: string} $callback
     */
    protected function _invokeCallback(
        string|array $callback,
        string $defaultFactoryClassName,
        object $passthroughObject,
    ): void {
        $class = $defaultFactoryClassName;
        $method = $callback;
        if (is_array($callback)) {
            [$class, $method] = $callback;
        }
        $instance = Mage::getSingleton($class);
        if (!is_object($instance)) {
            return;
        }
        $instance->{$method}($passthroughObject);
    }
}
