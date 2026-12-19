<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner admin controller
 */
class Enterprise_Banner_Adminhtml_BannerController extends Mage_Adminhtml_Controller_Action
{
    #[Maho\Config\Route('/admin/banner/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('CMS'))->_title($this->__('Banners'));

        $this->loadLayout();
        $this->_setActiveMenu('cms/enterprise_banner');
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/banner/new')]
    public function newAction(): void
    {
        $this->_renderBannerEdit();
    }

    #[Maho\Config\Route('/admin/banner/edit')]
    public function editAction(): void
    {
        $this->_renderBannerEdit();
    }

    #[Maho\Config\Route('/admin/banner/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        $redirectBack = $request ? $request->getParam('back', false) : false;
        $data = $request ? $request->getPost() : null;
        if (is_array($data)) {
            $id = $request->getParam('id');
            $model = $this->_initBanner();
            if (!$model->getId() && $id) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('enterprise_banner')->__('This banner no longer exists.'),
                );
                $this->_redirect('*/*/');
                return;
            }

            // Filter disallowed data
            $currentStores = array_map(intval(...), array_keys(Mage::app()->getStores(true)));
            if (isset($data['store_contents_not_use']) && is_array($data['store_contents_not_use'])) {
                $data['store_contents_not_use'] = array_intersect(
                    array_map(intval(...), $data['store_contents_not_use']),
                    $currentStores,
                );
            }
            if (isset($data['store_contents']) && is_array($data['store_contents'])) {
                $data['store_contents'] = array_intersect_key(
                    array_map(strval(...), $data['store_contents']),
                    array_flip($currentStores),
                );
            }

            // Prepare post data
            if (isset($data['banner_catalog_rules'])) {
                $related = is_string($data['banner_catalog_rules'])
                    ? Mage::helper('adminhtml/js')->decodeGridSerializedInput($data['banner_catalog_rules'])
                    : $data['banner_catalog_rules'];
                if (is_array($related)) {
                    $data['banner_catalog_rules'] = array_map(intval(...), $related);
                } else {
                    $data['banner_catalog_rules'] = [];
                }
            }
            if (isset($data['banner_sales_rules'])) {
                $related = is_string($data['banner_sales_rules'])
                    ? Mage::helper('adminhtml/js')->decodeGridSerializedInput($data['banner_sales_rules'])
                    : $data['banner_sales_rules'];
                if (is_array($related)) {
                    $data['banner_sales_rules'] = array_map(intval(...), $related);
                } else {
                    $data['banner_sales_rules'] = [];
                }
            }
            if (!isset($data['customer_segment_ids'])) {
                $data['customer_segment_ids'] = [];
            } elseif (is_string($data['customer_segment_ids'])) {
                $data['customer_segment_ids'] = array_map(intval(...), explode(',', $data['customer_segment_ids']));
            } elseif (is_array($data['customer_segment_ids'])) {
                $data['customer_segment_ids'] = array_map(intval(...), $data['customer_segment_ids']);
            } else {
                $data['customer_segment_ids'] = [];
            }

            // Save model
            try {
                $model->addData($data);
                Mage::getSingleton('adminhtml/session')->setFormData($data);
                $model->save();
                Mage::getSingleton('adminhtml/session')->setFormData(null);
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_banner')->__('The banner has been saved.'),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $redirectBack = true;
            } catch (Exception $e) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_banner')->__('Unable to save the banner.'),
                );
                $redirectBack = true;
                Mage::logException($e);
            }
            if ($redirectBack) {
                $this->_redirect('*/*/edit', ['id' => $model->getId()]);
                return;
            }
        }
        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/banner/delete')]
    public function deleteAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam('id') : 0;
        if ($id) {
            try {
                $model = Mage::getModel('enterprise_banner/banner');
                if (!$model instanceof Enterprise_Banner_Model_Banner) {
                    throw new Mage_Core_Exception(
                        Mage::helper('enterprise_banner')->__('Unable to find a banner to delete.'),
                    );
                }
                $model->load($id);
                $model->delete();
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_banner')->__('The banner has been deleted.'),
                );
                $this->_redirect('*/*/');
                return;
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_banner')->__(
                        'An error occurred while deleting banner data. Please review log and try again.',
                    ),
                );
                Mage::logException($e);
                $this->_redirect('*/*/edit', ['id' => $id]);
                return;
            }
        }
        Mage::getSingleton('adminhtml/session')->addError(
            Mage::helper('enterprise_banner')->__('Unable to find a banner to delete.'),
        );
        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/banner/massDelete')]
    public function massDeleteAction(): void
    {
        $request = $this->getRequest();
        $ids = $request ? $request->getParam('banner') : null;
        if (!is_array($ids)) {
            $this->_getSession()->addError($this->__('Please select banner(s).'));
        } else {
            try {
                $ids = array_values(array_filter(
                    array_map(intval(...), $ids),
                    static fn(int $id): bool => $id > 0,
                ));
                foreach ($ids as $id) {
                    $model = Mage::getModel('enterprise_banner/banner');
                    if ($model instanceof Enterprise_Banner_Model_Banner) {
                        $model->load($id);
                        $model->delete();
                    }
                }

                $this->_getSession()->addSuccess(
                    $this->__('Total of %d record(s) have been deleted.', count($ids)),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_banner')->__(
                        'An error occurred while mass deleting banners. Please review log and try again.',
                    ),
                );
                Mage::logException($e);
                return;
            }
        }
        $this->_redirect('*/*/index');
    }

    #[Maho\Config\Route('/admin/banner/grid')]
    public function gridAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/banner/salesRuleGrid')]
    public function salesRuleGridAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? $request->getParam('id') : null;
        $model = $this->_initBanner('id');

        if (!$model->getId() && $id) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('enterprise_banner')->__('This banner no longer exists.'),
            );
            $this->_redirect('*/*/');
            return;
        }

        $this->loadLayout();
        $grid = $this->getLayout()->getBlock('banner_salesrule_grid');
        if ($grid instanceof Enterprise_Banner_Block_Adminhtml_Banner_Edit_Tab_Promotions_Salesrule) {
            $grid->setData('selected_salesrules', $request ? $request->getPost('selected_salesrules') : null);
        }
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/banner/catalogRuleGrid')]
    public function catalogRuleGridAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? $request->getParam('id') : null;
        $model = $this->_initBanner('id');

        if (!$model->getId() && $id) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('enterprise_banner')->__('This banner no longer exists.'),
            );
            $this->_redirect('*/*/');
            return;
        }

        $this->loadLayout();
        $grid = $this->getLayout()->getBlock('banner_catalogrule_grid');
        if ($grid instanceof Enterprise_Banner_Block_Adminhtml_Banner_Edit_Tab_Promotions_Catalogrule) {
            $grid->setData('selected_catalogrules', $request ? $request->getPost('selected_catalogrules') : null);
        }
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/banner/salesRuleBannersGrid')]
    public function salesRuleBannersGridAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam('id') : 0;
        $model = Mage::getModel('salesrule/rule');

        if ($id) {
            $model->load($id);
            if (!$model->getRuleId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('salesrule')->__('This rule no longer exists.'),
                );
                $this->_redirect('*/*');
                return;
            }
        }
        if (!Mage::registry('current_promo_quote_rule')) {
            Mage::register('current_promo_quote_rule', $model);
        }
        $this->loadLayout();
        $grid = $this->getLayout()->getBlock('related_salesrule_banners_grid');
        if ($grid instanceof Enterprise_Banner_Block_Adminhtml_Promo_Salesrule_Edit_Tab_Banners_Grid) {
            $grid->setData('selected_salesrule_banners', $request ? $request->getPost('selected_salesrule_banners') : null);
        }
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/banner/catalogRuleBannersGrid')]
    public function catalogRuleBannersGridAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam('id') : 0;
        $model = Mage::getModel('catalogrule/rule');

        if ($id) {
            $model->load($id);
            if (!$model->getRuleId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('catalogrule')->__('This rule no longer exists.'),
                );
                $this->_redirect('*/*');
                return;
            }
        }
        if (!Mage::registry('current_promo_catalog_rule')) {
            Mage::register('current_promo_catalog_rule', $model);
        }
        $this->loadLayout();
        $grid = $this->getLayout()->getBlock('related_catalogrule_banners_grid');
        if ($grid instanceof Enterprise_Banner_Block_Adminhtml_Promo_Catalogrule_Edit_Tab_Banners_Grid) {
            $grid->setData('selected_catalogrule_banners', $request ? $request->getPost('selected_catalogrule_banners') : null);
        }
        $this->renderLayout();
    }

    protected function _renderBannerEdit(): void
    {
        $request = $this->getRequest();
        $id = $request ? $request->getParam('id') : null;
        $model = $this->_initBanner('id');

        if (!$model->getId() && $id) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('enterprise_banner')->__('This banner no longer exists.'),
            );
            $this->_redirect('*/*/');
            return;
        }

        $this->_title($model->getId() ? $model->getName() : $this->__('New Banner'));

        $session = Mage::getSingleton('adminhtml/session');
        $data = $session->getFormData(true);
        if (is_array($data) && !empty($data)) {
            $model->addData($data);
        }

        $this->loadLayout();
        $this->_setActiveMenu('cms/enterprise_banner');
        $breadcrumbMessage = $id
            ? Mage::helper('enterprise_banner')->__('Edit Banner')
            : Mage::helper('enterprise_banner')->__('New Banner');
        $this->_addBreadcrumb($breadcrumbMessage, $breadcrumbMessage);
        $this->renderLayout();
    }

    protected function _initBanner(string $idFieldName = 'banner_id'): Enterprise_Banner_Model_Banner
    {
        $this->_title($this->__('CMS'))->_title($this->__('Banners'));

        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam($idFieldName) : 0;
        $model = Mage::getModel('enterprise_banner/banner');
        if (!$model instanceof Enterprise_Banner_Model_Banner) {
            Mage::throwException(Mage::helper('enterprise_banner')->__('This banner no longer exists.'));
        }
        if ($id) {
            $model->load($id);
        }
        if (!Mage::registry('current_banner')) {
            Mage::register('current_banner', $model);
        }
        $registered = Mage::registry('current_banner');
        if ($registered instanceof Enterprise_Banner_Model_Banner) {
            return $registered;
        }
        return $model;
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('cms/enterprise_banner');
    }
}
