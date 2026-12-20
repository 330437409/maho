<?php

/**
 * Adminhtml manage CMS Hierarchy controller.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Adminhtml_Cms_HierarchyController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'cms/hierarchy';

    protected string $_scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT;

    protected int $_scopeId = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT_ID;

    protected string $_website = '';

    protected string $_store = '';

    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        $helper = Mage::helper('enterprise_cms/hierarchy');
        if ((!$helper instanceof Enterprise_Cms_Helper_Hierarchy || !$helper->isEnabled())) {
            $request = $this->getRequest();
            if ($request && $request->getActionName() !== 'noroute') {
                $this->_forward('noroute');
            }
        }
        return $this;
    }

    protected function _initScope(): void
    {
        $request = $this->getRequest();
        $websiteParam = $request?->getParam('website');
        $storeParam = $request?->getParam('store');

        if ($websiteParam !== null && is_scalar($websiteParam)) {
            $this->_scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE;
            $website = Mage::app()->getWebsite((string) $websiteParam);
            if ($website) {
                $this->_scopeId = (int) $website->getId();
                $this->_website = (string) $website->getCode();
            }
        }

        if ($storeParam !== null && is_scalar($storeParam)) {
            $this->_scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE;
            $store = Mage::app()->getStore((string) $storeParam);
            $this->_scopeId = (int) $store->getId();
            $this->_store = (string) $store->getCode();
        }
    }

    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_cms');
        $this->loadLayout()
            ->_setActiveMenu('cms/hierarchy')
            ->_addBreadcrumb($helper->__('CMS'), $helper->__('CMS'))
            ->_addBreadcrumb($helper->__('CMS Page Trees'), $helper->__('CMS Page Trees'));
        return $this;
    }

    /**
     * @return array{0: string, 1: int}
     */
    protected function _getScopeData(string $value): array
    {
        $scopeId = false;
        $scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT;
        if (str_starts_with($value, Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_WEBSITE)) {
            $scopeId = (int) substr($value, strlen(Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_WEBSITE));
            $scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE;
        } elseif (str_starts_with($value, Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_STORE)) {
            $scopeId = (int) substr($value, strlen(Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_STORE));
            $scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE;
        }
        if (!$scopeId) {
            $scopeId = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT_ID;
            $scope = Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT;
        }
        return [$scope, $scopeId];
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('CMS'))
            ->_title($this->__('Pages'))
            ->_title($this->__('Manage Hierarchy'));

        $this->_initScope();

        $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node', [
            'scope' => $this->_scope,
            'scope_id' => $this->_scopeId,
        ]);
        if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            Mage::throwException(Mage::helper('enterprise_cms')->__('Invalid node data.'));
        }

        $formData = $this->_getSession()->getFormData(true);
        if (is_array($formData) && !empty($formData)) {
            $nodeModel->addData($formData);
        }

        Mage::register('current_hierarchy_node', $nodeModel);

        $this->_initAction()->renderLayout();
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/delete')]
    public function deleteAction(): void
    {
        $this->_initScope();
        $request = $this->getRequest();
        $scopes = $request?->getParam('scopes');
        $isPost = $request?->isPost() ?? false;
        $isGet = $request?->isGet() ?? false;
        if (empty($scopes) || ($isPost && !is_array($scopes)) || ($isGet && !is_string($scopes))) {
            $this->_getSession()->addError($this->__('Invalid Scope.'));
        } else {
            if (!is_array($scopes)) {
                $scopes = [$scopes];
            }
            try {
                $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
                if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                    throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
                }
                foreach (array_unique($scopes) as $value) {
                    [$scope, $scopeId] = $this->_getScopeData((string) $value);
                    $nodeModel->setScope($scope);
                    $nodeModel->setScopeId($scopeId);
                    $nodeModel->deleteByScope($scope, $scopeId);
                    $nodeModel->collectTree([], []);
                }
                $this->_invalidatePageCache();
                $this->_getSession()->addSuccess(
                    $this->__('Pages hierarchy has been deleted from the selected scopes.'),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_cms')->__('There has been an error deleting hierarchy.'),
                );
            }
        }

        $this->_redirect('*/*/index', ['website' => $this->_website, 'store' => $this->_store]);
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/copy')]
    public function copyAction(): void
    {
        $this->_initScope();
        $request = $this->getRequest();
        $scopes = $request?->getParam('scopes');
        if ($request && $request->isPost() && is_array($scopes) && !empty($scopes)) {
            $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node', [
                'scope' => $this->_scope,
                'scope_id' => $this->_scopeId,
            ]);
            if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                Mage::throwException('Hierarchy node model is unavailable.');
            }
            $nodeHeritageModel = $nodeModel->getHeritage();
            try {
                foreach (array_unique($scopes) as $value) {
                    [$scope, $scopeId] = $this->_getScopeData((string) $value);
                    $nodeHeritageModel->copyTo($scope, $scopeId);
                }
                $this->_invalidatePageCache();
                $this->_getSession()->addSuccess(
                    $this->__('Pages hierarchy has been copied to the selected scopes.'),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_cms')->__('There has been an error copying hierarchy.'),
                );
            }
        }

        $this->_redirect('*/*/index', ['website' => $this->_website, 'store' => $this->_store]);
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/lock')]
    public function lockAction(): void
    {
        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/save')]
    public function saveAction(): void
    {
        $this->_initScope();
        $request = $this->getRequest();
        if ($request && $request->isPost()) {
            $node = Mage::getModel('enterprise_cms/hierarchy_node', [
                'scope' => $this->_scope,
                'scope_id' => $this->_scopeId,
            ]);
            if (!$node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                Mage::throwException('Hierarchy node model is unavailable.');
            }
            $data = $request->getPost();
            if (!is_array($data)) {
                $data = [];
            }
            $hasError = true;

            try {
                if (!empty($data['use_default_scope_property'])) {
                    $node->deleteByScope($this->_scope, $this->_scopeId);
                } else {
                    $nodesData = [];
                    if (!empty($data['nodes_data']) && is_string($data['nodes_data'])) {
                        try {
                            $decoded = Mage::helper('core')->jsonDecode($data['nodes_data']);
                            if (is_array($decoded)) {
                                $nodesData = $decoded;
                            }
                        } catch (\JsonException) {
                            // Keep empty nodes data.
                        }
                    }
                    $removedNodes = [];
                    if (!empty($data['removed_nodes']) && is_string($data['removed_nodes'])) {
                        $removedNodes = explode(',', $data['removed_nodes']);
                    }

                    foreach ($nodesData as &$n) {
                        if (!is_array($n)) {
                            continue;
                        }
                        $n['meta_chapter'] = 0;
                        $n['meta_section'] = 0;
                        if (!isset($n['meta_chapter_section'])) {
                            continue;
                        }
                        if ($n['meta_chapter_section'] === 'both' || $n['meta_chapter_section'] === 'chapter') {
                            $n['meta_chapter'] = 1;
                        }
                        if ($n['meta_chapter_section'] === 'both' || $n['meta_chapter_section'] === 'section') {
                            $n['meta_section'] = 1;
                        }
                    }
                    unset($n);

                    $node->collectTree($nodesData, $removedNodes);
                }

                $hasError = false;
                $this->_invalidatePageCache();
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_cms')->__('The hierarchy has been saved.'),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_cms')->__('There has been an error saving hierarchy.'),
                );
            }

            if ($hasError) {
                $this->_getSession()->setFormData($data);
            }
        }

        $this->_redirect('*/*/index', ['website' => $this->_website, 'store' => $this->_store]);
    }

    #[Maho\Config\Route('/admin/cms_hierarchy/pageGrid')]
    public function pageGridAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    protected function _invalidatePageCache(): void
    {
        try {
            $invalidator = Mage::getService('page_cache/invalidator');
            if ($invalidator instanceof Enterprise_PageCache_Service_Invalidator) {
                $invalidator->invalidateAll('cms_hierarchy');
                return;
            }
        } catch (Throwable $e) {
            Mage::logException($e);
        }
        try {
            Mage::app()->cleanCache();
        } catch (Throwable $e) {
            Mage::logException($e);
        }
    }

    protected function _getLockModel(): Enterprise_Cms_Model_Hierarchy_Lock
    {
        $model = Mage::getSingleton('enterprise_cms/hierarchy_lock');
        if (!$model instanceof Enterprise_Cms_Model_Hierarchy_Lock) {
            throw new Mage_Core_Exception('Hierarchy lock model is unavailable.');
        }
        return $model;
    }
}
