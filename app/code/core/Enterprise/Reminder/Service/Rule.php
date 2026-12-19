<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rule matching and notification service
 */
class Enterprise_Reminder_Service_Rule
{
    /**
     * Match customers for the rule(s), refresh active coupon associations and send due reminders.
     */
    public function sendReminderEmails(?Enterprise_Reminder_Model_Rule $rule = null): int
    {
        $ruleId = $rule?->getId() !== null ? (int) $rule->getId() : null;
        $this->matchCustomers($rule);

        return $this->sendDueNotifications(null, $ruleId);
    }

    /**
     * Recalculate the matched customers for active rules, or for one specific rule.
     */
    public function matchCustomers(?Enterprise_Reminder_Model_Rule $rule = null): void
    {
        $helper = Mage::helper('enterprise_reminder');
        if (!$helper instanceof Enterprise_Reminder_Helper_Data) {
            return;
        }

        $threshold = $helper->getSendFailureThreshold();
        $currentDate = Mage::app()->getLocale()->formatDateForDb('now', false);
        $ruleId = $rule?->getId() !== null ? (int) $rule->getId() : null;

        $ruleModel = Mage::getModel('enterprise_reminder/rule');
        if (!$ruleModel instanceof Enterprise_Reminder_Model_Rule) {
            throw new Mage_Core_Exception('Reminder rule model is unavailable.');
        }

        $collection = $ruleModel->getCollection();
        if (!$collection instanceof Enterprise_Reminder_Model_Resource_Rule_Collection) {
            throw new Mage_Core_Exception('Reminder rule collection is unavailable.');
        }

        $collection->addDateFilter($currentDate)->addIsActiveFilter(1);
        if ($ruleId !== null) {
            $collection->addRuleFilter($ruleId);
        }

        $resource = $this->_getResource();

        foreach ($collection as $ruleItem) {
            if (!$ruleItem instanceof Enterprise_Reminder_Model_Rule) {
                continue;
            }

            $itemRuleId = (int) $ruleItem->getId();
            $resource->deactivateMatchedCustomers($itemRuleId);

            $websiteIds = array_map(intval(...), $ruleItem->getWebsiteIds());
            $salesRule = null;

            if ($ruleItem->getSalesruleId()) {
                $salesRule = Mage::getModel('salesrule/rule');
                if (!$salesRule instanceof Mage_SalesRule_Model_Rule) {
                    $salesRule = null;
                } else {
                    $salesRule->load((int) $ruleItem->getSalesruleId());
                    if (!$salesRule->getId()) {
                        $salesRule = null;
                        $websiteIds = [];
                    } else {
                        $salesRuleWebsiteIds = array_map(intval(...), $salesRule->getWebsiteIds());
                        $websiteIds = array_values(array_intersect($websiteIds, $salesRuleWebsiteIds));
                    }
                }
            }

            foreach ($websiteIds as $websiteId) {
                $ruleForWebsite = clone $ruleItem;
                $resource->saveMatchedCustomers(
                    $ruleForWebsite,
                    $salesRule,
                    (int) $websiteId,
                    $threshold > 0 ? $threshold : null,
                );
            }
        }
    }

    /**
     * Send due reminder emails and return the number sent.
     */
    public function sendDueNotifications(?int $limit = null, ?int $ruleId = null): int
    {
        $helper = Mage::helper('enterprise_reminder');
        if (!$helper instanceof Enterprise_Reminder_Helper_Data) {
            return 0;
        }

        $limit ??= $helper->getOneRunLimit();
        $identity = $helper->getEmailIdentity();
        $resource = $this->_getResource();
        $recipients = $resource->getCustomersForNotification($limit > 0 ? $limit : null, $ruleId);

        $ruleModel = Mage::getModel('enterprise_reminder/rule');
        if (!$ruleModel instanceof Enterprise_Reminder_Model_Rule) {
            return 0;
        }

        $sent = 0;
        foreach ($recipients as $recipient) {
            $customerId = (int) ($recipient['customer_id'] ?? 0);
            $recipientRuleId = (int) ($recipient['rule_id'] ?? 0);
            $couponId = isset($recipient['coupon_id']) ? (int) $recipient['coupon_id'] : null;

            if ($customerId <= 0 || $recipientRuleId <= 0) {
                continue;
            }

            try {
                $customer = Mage::getModel('customer/customer');
                if (!$customer instanceof Mage_Customer_Model_Customer) {
                    continue;
                }
                $customer->load($customerId);
                if (!$customer->getId()) {
                    continue;
                }

                $customerStoreId = (int) $customer->getStoreId();
                if ($customerStoreId > 0) {
                    $store = Mage::app()->getStore($customerStoreId);
                } else {
                    $website = Mage::app()->getWebsite((int) $customer->getWebsiteId());
                    $store = $website ? $website->getDefaultStore() : null;
                }
                if (!$store instanceof Mage_Core_Model_Store) {
                    continue;
                }

                $storeData = $ruleModel->getStoreData($recipientRuleId, (int) $store->getId());
                if ($storeData === false) {
                    continue;
                }

                $templateId = $storeData['template_id'] ?? '';
                if ($templateId === '') {
                    $templateId = Enterprise_Reminder_Model_Rule::XML_PATH_EMAIL_TEMPLATE;
                } elseif (is_numeric($templateId)) {
                    $templateId = (int) $templateId;
                } else {
                    $templateId = (string) $templateId;
                }

                $coupon = Mage::getModel('salesrule/coupon');
                if (!$coupon instanceof Mage_SalesRule_Model_Coupon) {
                    continue;
                }
                if ($couponId !== null) {
                    $coupon->load($couponId);
                }

                $templateVars = [
                    'store' => $store,
                    'coupon' => $coupon,
                    'customer' => $customer,
                    'promotion_name' => (string) ($storeData['label'] ?? ''),
                    'promotion_description' => (string) ($storeData['description'] ?? ''),
                ];

                $mail = Mage::getModel('core/email_template');
                if (!$mail instanceof Mage_Core_Model_Email_Template) {
                    continue;
                }
                $mail->setDesignConfig([
                    'area' => 'frontend',
                    'store' => (int) $store->getId(),
                ]);
                $mail->sendTransactional(
                    $templateId,
                    $identity,
                    (string) $customer->getEmail(),
                    null,
                    $templateVars,
                    (int) $store->getId(),
                );

                if ($mail->getSentSuccess()) {
                    $resource->addNotificationLog($recipientRuleId, $customerId);
                    $sent++;
                } else {
                    $resource->updateFailedEmailsCounter($recipientRuleId, $customerId);
                }
            } catch (Throwable $e) {
                Mage::logException($e);
                try {
                    $resource->updateFailedEmailsCounter($recipientRuleId, $customerId);
                } catch (Throwable) {
                    // Ignore secondary failure while recording the send error.
                }
            }
        }

        return $sent;
    }

    protected function _getResource(): Enterprise_Reminder_Model_Resource_Rule
    {
        $resource = Mage::getResourceSingleton('enterprise_reminder/rule');
        if (!$resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
            throw new Mage_Core_Exception('Reminder rule resource model is unavailable.');
        }
        return $resource;
    }
}
