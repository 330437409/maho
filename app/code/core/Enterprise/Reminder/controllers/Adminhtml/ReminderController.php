<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder grid and edit controller
 */
class Enterprise_Reminder_Adminhtml_ReminderController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'promo/enterprise_reminder';

    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_reminder');
        $this->loadLayout()
            ->_setActiveMenu('promo/reminder')
            ->_addBreadcrumb($helper->__('Reminder Rules'), $helper->__('Reminder Rules'));
        return $this;
    }

    protected function _initRule(string $requestParam = 'id'): Enterprise_Reminder_Model_Rule
    {
        $model = Mage::registry('current_reminder_rule');
        if ($model instanceof Enterprise_Reminder_Model_Rule && $model->getId()) {
            return $model;
        }

        $rule = Mage::getModel('enterprise_reminder/rule');
        if (!$rule instanceof Enterprise_Reminder_Model_Rule) {
            throw new Mage_Core_Exception('Reminder rule model is unavailable.');
        }

        $request = $this->getRequest();
        $ruleIdParam = $request ? $request->getParam($requestParam, 0) : 0;
        $ruleId = is_scalar($ruleIdParam) ? (int) $ruleIdParam : 0;
        if ($ruleId > 0) {
            $rule->load($ruleId);
            if (!$rule->getId()) {
                Mage::throwException($this->__('Wrong reminder rule requested.'));
            }
        }
        Mage::register('current_reminder_rule', $rule);
        return $rule;
    }

    #[Maho\Config\Route('/admin/reminder/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Promotions'))->_title($this->__('Reminder Rules'));
        $this->_initAction();
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/reminder/new')]
    public function newAction(): void
    {
        $this->editAction();
    }

    #[Maho\Config\Route('/admin/reminder/edit')]
    public function editAction(): void
    {
        $helper = Mage::helper('enterprise_reminder');
        $this->_title($this->__('Promotions'))->_title($helper->__('Reminder Rules'));

        try {
            $model = $this->_initRule();
        } catch (Mage_Core_Exception $e) {
            $this->getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }

        $this->_title($model->getId() ? (string) $model->getName() : $this->__('New Rule'));

        $data = $this->getSession()->getFormData(true);
        if (is_array($data)) {
            $model->addData($data);
        }

        $model->getConditions()->setJsFormObject('rule_conditions_fieldset');

        $this->_initAction();
        $layout = $this->getLayout();
        $head = $layout->getBlock('head');
        if ($head instanceof Mage_Page_Block_Html_Head) {
            $head->setCanLoadRulesJs(true);
        }

        $block = $layout->createBlock('enterprise_reminder/adminhtml_reminder_edit', 'adminhtml_reminder_edit');
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->setData('form_action_url', $this->getUrl('*/*/save'));
            $this->_addContent($block);
        }
        $tabs = $layout->createBlock(
            'enterprise_reminder/adminhtml_reminder_edit_tabs',
            'adminhtml_reminder_edit_tabs',
        );
        if ($tabs instanceof Mage_Core_Block_Abstract) {
            $this->_addLeft($tabs);
        }

        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/reminder/newConditionHtml')]
    public function newConditionHtmlAction(): void
    {
        $request = $this->getRequest();
        if (!$request) {
            return;
        }

        $idParam = $request->getParam('id');
        $id = is_scalar($idParam) ? (string) $idParam : '';
        $typeParam = $request->getParam('type');
        $typeArr = explode('|', str_replace('-', '/', is_scalar($typeParam) ? (string) $typeParam : ''), 2);
        $type = $typeArr[0] ?? '';
        $html = '';

        if ($type !== '' && str_starts_with($type, 'enterprise_reminder/rule_condition_')) {
            $className = Mage::getConfig()->getModelClassName($type);
            if (class_exists($className)
                && is_subclass_of($className, Mage_Rule_Model_Condition_Abstract::class)
            ) {
                $model = Mage::getModel($type);
                if ($model instanceof Mage_Rule_Model_Condition_Abstract) {
                    $model->setId($id)
                        ->setType($type)
                        ->setRule(Mage::getModel('enterprise_reminder/rule'))
                        ->setPrefix('conditions');
                    if (!empty($typeArr[1])) {
                        $model->setAttribute($typeArr[1]);
                    }
                    $model->setJsFormObject((string) $request->getParam('form'));
                    $html = $model->asHtmlRecursive();
                }
            }
        }

        $response = $this->getResponse();
        if ($response) {
            $response->setBody($html);
        }
    }

    #[Maho\Config\Route('/admin/reminder/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        if (!$request || !$request->isPost()) {
            $this->_redirect('*/*/');
            return;
        }

        $data = $request->getPost();
        if (!is_array($data)) {
            $this->_redirect('*/*/');
            return;
        }

        $session = $this->getSession();
        $modelId = 0;
        try {
            $redirectBack = (bool) $request->getParam('back', false);
            $model = $this->_initRule('rule_id');
            $modelId = (int) $model->getId();

            $data = $this->_filterDates($data, ['from_date', 'to_date']);
            $validateResult = $model->validateData(new Maho\DataObject($data));
            if ($validateResult !== true) {
                foreach ($validateResult as $errorMessage) {
                    $session->addError($errorMessage);
                }
                $session->setFormData($data);
                $this->_redirect('*/*/edit', ['id' => $model->getId()]);
                return;
            }

            $ruleData = $data['rule'] ?? null;
            if (!is_array($ruleData)) {
                Mage::throwException($this->__('Wrong rule specified'));
            }
            if (Mage::helper('adminhtml')->hasTags($ruleData, ['attribute'], false)) {
                Mage::throwException(Mage::helper('catalogrule')->__('Wrong rule specified'));
            }
            if (!isset($ruleData['conditions']) || !is_array($ruleData['conditions'])) {
                Mage::throwException($this->__('Wrong rule specified'));
            }

            $data['conditions'] = $ruleData['conditions'];
            unset($data['rule']);

            $model->loadPost($data);
            $session->setFormData($model->getData());
            $model->save();
            $modelId = (int) $model->getId();

            $session->addSuccess($this->__('The reminder rule has been saved.'));
            $session->setFormData(false);

            if ($redirectBack) {
                $this->_redirect('*/*/edit', ['id' => $model->getId(), '_current' => true]);
                return;
            }
        } catch (Mage_Core_Exception_Input $e) {
            foreach ($e->getErrors() as $error) {
                $session->addError($error['message']);
            }
            $session->setFormData($data);
            $this->_redirect('*/*/edit', ['id' => $modelId ?: null]);
            return;
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
            $session->setFormData($data);
            $this->_redirect('*/*/edit', ['id' => $modelId ?: null]);
            return;
        } catch (Exception $e) {
            $session->addError($this->__('Failed to save reminder rule.'));
            Mage::logException($e);
            $session->setFormData($data);
            $this->_redirect('*/*/edit', ['id' => $modelId ?: null]);
            return;
        }

        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/reminder/delete')]
    public function deleteAction(): void
    {
        $modelId = 0;
        try {
            $model = $this->_initRule();
            $modelId = (int) $model->getId();
            $model->delete();
            $this->getSession()->addSuccess($this->__('The reminder rule has been deleted.'));
        } catch (Mage_Core_Exception $e) {
            $this->getSession()->addError($e->getMessage());
            $this->_redirect('*/*/edit', ['id' => $modelId]);
            return;
        } catch (Exception $e) {
            $this->getSession()->addError($this->__('Failed to delete reminder rule.'));
            Mage::logException($e);
        }
        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/reminder/run')]
    public function runAction(): void
    {
        $model = null;
        try {
            $model = $this->_initRule();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong reminder rule requested.'));
            }
            $model->sendReminderEmails();
            $this->getSession()->addSuccess($this->__('The reminder rule has been matched.'));
        } catch (Mage_Core_Exception $e) {
            $this->getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->getSession()->addError($this->__('Reminder rule matching error.'));
            Mage::logException($e);
        }
        $ruleId = $model instanceof Enterprise_Reminder_Model_Rule ? $model->getId() : null;
        $this->_redirect('*/*/edit', ['id' => $ruleId, 'active_tab' => 'matched_customers']);
    }

    #[Maho\Config\Route('/admin/reminder/customerGrid')]
    public function customerGridAction(): void
    {
        try {
            $rule = $this->_initRule('rule_id');
            if (!$rule->getId()) {
                Mage::throwException($this->__('Wrong reminder rule requested.'));
            }
        } catch (Mage_Core_Exception $e) {
            $this->getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }

        $block = $this->getLayout()->createBlock(
            'enterprise_reminder/adminhtml_reminder_edit_tab_customers',
        );
        $response = $this->getResponse();
        if ($block instanceof Mage_Core_Block_Abstract && $response) {
            $response->setBody($block->toHtml());
        }
    }

    protected function getSession(): Mage_Core_Model_Session_Abstract
    {
        return $this->_getSession();
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        $helper = Mage::helper('enterprise_reminder');
        return parent::_isAllowed()
            && $helper instanceof Enterprise_Reminder_Helper_Data
            && $helper->isEnabled();
    }
}
