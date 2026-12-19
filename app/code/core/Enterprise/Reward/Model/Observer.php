<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward observer
 */
class Enterprise_Reward_Model_Observer
{
    /**
     * Update reward points for customer, send notification.
     */
    #[Maho\Config\Observer(
        'adminhtml_customer_save_after',
        area: 'adminhtml',
        id: 'enterprise_reward_adminhtml_customer_save_after',
    )]
    public function saveRewardPoints(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        $request = $event?->getData('request');
        $customer = $event?->getData('customer');
        if (!$request instanceof Mage_Core_Controller_Request_Http
            || !$customer instanceof Mage_Customer_Model_Customer
        ) {
            return $this;
        }
        $data = $request->getPost('reward');
        if (is_array($data) && $data !== []) {
            if (!isset($data['store_id'])) {
                if ($customer->getStoreId() == 0) {
                    $data['store_id'] = Mage::app()->getAnyStoreView()?->getStoreId();
                } else {
                    $data['store_id'] = $customer->getStoreId();
                }
            }
            $storeId = (int) ($data['store_id'] ?? $customer->getStoreId());
            $reward = $this->_createReward()
                ->setCustomer($customer)
                ->setWebsiteId((int) Mage::app()->getStore($storeId)->getWebsiteId())
                ->loadByCustomer();
            if (!empty($data['points_delta'])) {
                $reward->addData($data)
                    ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_ADMIN)
                    ->setActionEntity($customer)
                    ->updateRewardPoints();
            } else {
                $reward->save();
            }
        }
        return $this;
    }

    /**
     * Update reward notifications for customer.
     */
    #[Maho\Config\Observer(
        'adminhtml_customer_prepare_save',
        area: 'adminhtml',
        id: 'enterprise_reward_adminhtml_customer_prepare_save',
    )]
    public function saveRewardNotifications(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        $request = $event?->getData('request');
        $customer = $event?->getData('customer');
        if (!$request instanceof Mage_Core_Controller_Request_Http
            || !$customer instanceof Mage_Customer_Model_Customer
        ) {
            return $this;
        }

        $data = $request->getPost('reward');
        if (!is_array($data)) {
            $data = [];
        }
        $subscribeByDefault = (int) Mage::helper('enterprise_reward')
            ->getNotificationConfig('subscribe_by_default', (int) $customer->getWebsiteId());
        if ($customer->isObjectNew()) {
            $data['reward_update_notification'] = $subscribeByDefault;
            $data['reward_warning_notification'] = $subscribeByDefault;
        }

        $customer->setRewardUpdateNotification(!empty($data['reward_update_notification']) ? 1 : 0);
        $customer->setRewardWarningNotification(!empty($data['reward_warning_notification']) ? 1 : 0);

        return $this;
    }

    /**
     * Update reward points after customer register.
     */
    #[Maho\Config\Observer(
        'customer_save_after',
        area: 'frontend',
        id: 'enterprise_reward_customer_save_after',
    )]
    public function customerRegister(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            return $this;
        }
        $customer = $observer->getEvent()?->getData('customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return $this;
        }
        $customerOrigData = $customer->getOrigData();
        if (empty($customerOrigData)) {
            try {
                $subscribeByDefault = Mage::helper('enterprise_reward')
                    ->getNotificationConfig(
                        'subscribe_by_default',
                        (int) Mage::app()->getStore()->getWebsiteId(),
                    );
                $this->_createReward()
                    ->setCustomer($customer)
                    ->setActionEntity($customer)
                    ->setStore((int) Mage::app()->getStore()->getId())
                    ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_REGISTER)
                    ->updateRewardPoints();

                $customer->setRewardUpdateNotification((int) $subscribeByDefault)
                    ->setRewardWarningNotification((int) $subscribeByDefault);
                $resource = $customer->getResource();
                if ($resource instanceof Mage_Eav_Model_Entity_Abstract) {
                    $resource->saveAttribute($customer, 'reward_update_notification');
                    $resource->saveAttribute($customer, 'reward_warning_notification');
                }
            } catch (Throwable $e) {
                // save exception if something went wrong during saving reward and allow to register customer
                Mage::logException($e);
            }
        }
        return $this;
    }

    /**
     * Update points balance after review submit.
     */
    #[Maho\Config\Observer('review_save_commit_after', area: 'adminhtml', id: 'enterprise_reward_review_save_commit_after')]
    public function reviewSubmit(Maho\Event\Observer $observer): static
    {
        $review = $observer->getEvent()?->getData('object');
        if (!$review instanceof Mage_Review_Model_Review) {
            return $this;
        }
        $websiteId = (int) Mage::app()->getStore($review->getStoreId())->getWebsiteId();
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront($websiteId)) {
            return $this;
        }
        if ($review->isApproved() && $review->getCustomerId()) {
            $this->_createReward()
                ->setCustomerId((int) $review->getCustomerId())
                ->setStore($review->getStoreId())
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_REVIEW)
                ->setActionEntity($review)
                ->updateRewardPoints();
        }
        return $this;
    }

    /**
     * Update points balance after tag submit.
     */
    #[Maho\Config\Observer('tag_save_commit_after', area: 'adminhtml', id: 'enterprise_reward_tag_save_commit_after')]
    public function tagSubmit(Maho\Event\Observer $observer): static
    {
        $tag = $observer->getEvent()?->getData('object');
        if (!$tag instanceof Mage_Tag_Model_Tag) {
            return $this;
        }
        $websiteId = (int) Mage::app()->getStore($tag->getFirstStoreId())->getWebsiteId();
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront($websiteId)) {
            return $this;
        }
        if ($tag->getApprovedStatus() == $tag->getStatus() && $tag->getFirstCustomerId()) {
            $this->_createReward()
                ->setCustomerId((int) $tag->getFirstCustomerId())
                ->setStore($tag->getFirstStoreId())
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_TAG)
                ->setActionEntity($tag)
                ->updateRewardPoints();
        }
        return $this;
    }

    /**
     * Update points balance after first successful subscription.
     */
    #[Maho\Config\Observer(
        'newsletter_subscriber_save_commit_after',
        id: 'enterprise_reward_newsletter_subscriber_save_commit_after',
    )]
    public function customerSubscribed(Maho\Event\Observer $observer): static
    {
        $subscriber = $observer->getEvent()?->getData('subscriber');
        if (!$subscriber instanceof Mage_Newsletter_Model_Subscriber) {
            return $this;
        }
        // reward only new subscriptions
        if (!$subscriber->isObjectNew() || !$subscriber->getCustomerId()) {
            return $this;
        }
        $websiteId = (int) Mage::app()->getStore($subscriber->getStoreId())->getWebsiteId();
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront($websiteId)) {
            return $this;
        }

        $this->_createReward()
            ->setCustomerId((int) $subscriber->getCustomerId())
            ->setStore($subscriber->getStoreId())
            ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_NEWSLETTER)
            ->setActionEntity($subscriber)
            ->updateRewardPoints();

        return $this;
    }

    /**
     * Update points balance after customer registered by invitation.
     */
    #[Maho\Config\Observer(
        'enterprise_invitation_save_commit_after',
        area: 'frontend',
        id: 'enterprise_reward_invitation_save_commit_after',
    )]
    public function invitationToCustomer(Maho\Event\Observer $observer): static
    {
        $invitation = $observer->getEvent()?->getData('invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            return $this;
        }
        $websiteId = (int) Mage::app()->getStore($invitation->getStoreId())->getWebsiteId();
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront($websiteId)) {
            return $this;
        }

        if ($invitation->getCustomerId() && $invitation->getReferralId()) {
            $this->_createReward()
                ->setCustomerId((int) $invitation->getCustomerId())
                ->setWebsiteId($websiteId)
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_INVITATION_CUSTOMER)
                ->setActionEntity($invitation)
                ->updateRewardPoints();
        }

        return $this;
    }

    /**
     * Update points balance after order becomes completed.
     */
    #[Maho\Config\Observer('sales_order_save_after', id: 'enterprise_reward_sales_order_save_after')]
    public function orderCompleted(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        if ($order->getCustomerIsGuest()
            || !Mage::helper('enterprise_reward')->isEnabledOnFront((int) $order->getStore()->getWebsiteId())
        ) {
            return $this;
        }

        if ($order->getCustomerId() && $this->_isOrderPaidNow($order)) {
            $reward = $this->_createReward()
                ->setActionEntity($order)
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId((int) $order->getStore()->getWebsiteId())
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_ORDER_EXTRA)
                ->updateRewardPoints();
            if ($reward->getRewardPointsUpdated() && $reward->getPointsDelta()) {
                $order->addStatusHistoryComment(
                    Mage::helper('enterprise_reward')->__(
                        'Customer earned %s for the order.',
                        Mage::helper('enterprise_reward')->formatReward((int) $reward->getPointsDelta()),
                    ),
                )->save();
            }
        }

        return $this;
    }

    /**
     * Check if order is paid exactly now.
     */
    protected function _isOrderPaidNow(Mage_Sales_Model_Order $order): bool
    {
        $isOrderPaid = (float) $order->getData('base_total_paid') > 0
            && ((float) $order->getData('base_grand_total')
                - (float) $order->getData('base_subtotal_canceled')
                - (float) $order->getData('base_total_paid')) < 0.0001;

        if (!$order->getOrigData('base_grand_total')) {
            return $isOrderPaid;
        }

        return $isOrderPaid && ((float) $order->getOrigData('base_grand_total')
            - (float) $order->getOrigData('base_subtotal_canceled')
            - (float) $order->getOrigData('base_total_paid')) >= 0.0001;
    }

    /**
     * Update inviter points balance after referral's order completed.
     */
    protected function _invitationToOrder(Maho\Event\Observer $observer): static
    {
        if (Mage::helper('core')->isModuleEnabled('Enterprise_Invitation')) {
            $invoice = $observer->getEvent()?->getData('invoice');
            if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
                return $this;
            }
            $order = $invoice->getOrder();
            if ($order->getBaseTotalDue() > 0) {
                return $this;
            }
            $invitation = Mage::getModel('enterprise_invitation/invitation');
            if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                return $this;
            }
            $invitation->load((int) $order->getCustomerId(), 'referral_id');
            if (!$invitation->getId() || !$invitation->getCustomerId()) {
                return $this;
            }
            $this->_createReward()
                ->setActionEntity($invitation)
                ->setCustomerId((int) $invitation->getCustomerId())
                ->setStore($order->getStoreId())
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_INVITATION_ORDER)
                ->updateRewardPoints();
        }

        return $this;
    }

    /**
     * Set flag to reset reward points totals.
     */
    #[Maho\Config\Observer(
        'sales_quote_collect_totals_before',
        id: 'enterprise_reward_quote_collect_totals_before',
    )]
    public function quoteCollectTotalsBefore(Maho\Event\Observer $observer): static
    {
        $quote = $observer->getEvent()?->getData('quote');
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->setData('reward_points_total_reseted', false);
        }
        return $this;
    }

    /**
     * Set use reward points flag to new quote.
     */
    #[Maho\Config\Observer('sales_quote_merge_after', id: 'enterprise_reward_quote_merge_after')]
    public function quoteMergeAfter(Maho\Event\Observer $observer): static
    {
        $quote = $observer->getEvent()?->getData('quote');
        $source = $observer->getEvent()?->getData('source');
        if ($quote instanceof Mage_Sales_Model_Quote
            && $source instanceof Mage_Sales_Model_Quote
            && $source->getData('use_reward_points')
        ) {
            $quote->setData('use_reward_points', $source->getData('use_reward_points'));
        }
        return $this;
    }

    /**
     * Payment data import in checkout process.
     */
    #[Maho\Config\Observer(
        'sales_quote_payment_import_data_before',
        area: 'frontend',
        id: 'enterprise_reward_payment_data_import',
    )]
    public function paymentDataImport(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            return $this;
        }
        $event = $observer->getEvent();
        $input = $event?->getData('input');
        $payment = $event?->getData('payment');
        if (!$input instanceof Maho\DataObject || !$payment instanceof Mage_Sales_Model_Quote_Payment) {
            return $this;
        }
        $quote = $payment->getQuote();
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $this->_paymentDataImport($quote, $input, (bool) $input->getData('use_reward_points'));
        }
        return $this;
    }

    /**
     * Enable Zero Subtotal Checkout payment method if customer has enough points to cover grand total.
     */
    #[Maho\Config\Observer('payment_method_is_active', area: 'frontend,adminhtml', id: 'enterprise_reward_payment_method_is_active')]
    public function preparePaymentMethod(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            return $this;
        }

        $event = $observer->getEvent();
        $quote = $event?->getData('quote');
        if (!$quote instanceof Mage_Sales_Model_Quote || !$quote->getId()) {
            return $this;
        }

        $reward = $quote->getData('reward_instance');
        if (!$reward instanceof Enterprise_Reward_Model_Reward || !$reward->getId()) {
            return $this;
        }

        $baseQuoteGrandTotal = (float) $quote->getData('base_grand_total')
            + (float) $quote->getData('base_reward_currency_amount');
        if ($reward->isEnoughPointsToCoverAmount($baseQuoteGrandTotal)) {
            $methodInstance = $event?->getData('method_instance');
            $result = $event?->getData('result');
            if (!$methodInstance instanceof Mage_Payment_Model_Method_Abstract
                || !$result instanceof stdClass
            ) {
                return $this;
            }
            $result->isAvailable = $methodInstance->getCode() === 'free' && empty($result->isDeniedInConfig);
        }
        return $this;
    }

    /**
     * Payment data import in admin order create process.
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_create_process_data',
        area: 'adminhtml',
        id: 'enterprise_reward_adminhtml_sales_order_create_process_data',
    )]
    public function processOrderCreationData(Maho\Event\Observer $observer): static
    {
        $event = $observer->getEvent();
        $orderCreateModel = $event?->getData('order_create_model');
        $request = $event?->getData('request');
        if (!$orderCreateModel instanceof Mage_Adminhtml_Model_Sales_Order_Create || !is_array($request)) {
            return $this;
        }
        $quote = $orderCreateModel->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront((int) $quote->getStore()->getWebsiteId())) {
            return $this;
        }
        $payment = $request['payment'] ?? null;
        if (is_array($payment) && isset($payment['use_reward_points'])) {
            $quotePayment = $quote->getPayment();
            if ($quotePayment instanceof Mage_Sales_Model_Quote_Payment) {
                $this->_paymentDataImport(
                    $quote,
                    $quotePayment,
                    (bool) (int) $payment['use_reward_points'],
                );
            }
        }
        return $this;
    }

    /**
     * Prepare and set quote reward balance instance, set zero subtotal payment if needed.
     */
    protected function _paymentDataImport(
        Mage_Sales_Model_Quote $quote,
        Maho\DataObject $payment,
        bool $useRewardPoints,
    ): static {
        if (!$quote->getCustomerId()) {
            return $this;
        }
        $quote->setData('use_reward_points', $useRewardPoints);
        if ($useRewardPoints) {
            $reward = $this->_createReward()
                ->setCustomer($quote->getCustomer())
                ->setWebsiteId((int) $quote->getStore()->getWebsiteId())
                ->loadByCustomer();
            $minPointsBalance = (int) Mage::getStoreConfig(
                Enterprise_Reward_Model_Reward::XML_PATH_MIN_POINTS_BALANCE,
                $quote->getStoreId(),
            );

            if ($reward->getId() && $reward->getPointsBalance() >= $minPointsBalance) {
                $quote->setData('reward_instance', $reward);
                if (!$payment->getData('method')) {
                    $payment->setData('method', 'free');
                }
            } else {
                $quote->setData('use_reward_points', false);
            }
        }
        return $this;
    }

    /**
     * Check reward points balance.
     */
    protected function _checkRewardPointsBalance(Mage_Sales_Model_Order $order): static
    {
        if ((float) $order->getData('reward_points_balance') > 0) {
            $websiteId = (int) Mage::app()->getStore($order->getStoreId())->getWebsiteId();
            $reward = $this->_createReward()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId($websiteId)
                ->loadByCustomer();
            if (((float) $order->getData('reward_points_balance') - $reward->getPointsBalance()) >= 0.0001) {
                $onepage = Mage::getSingleton('checkout/type_onepage');
                if ($onepage instanceof Mage_Checkout_Model_Type_Onepage) {
                    $checkout = $onepage->getCheckout();
                    if ($checkout instanceof Mage_Checkout_Model_Session) {
                        $checkout->setUpdateSection('payment-method')->setGotoSection('payment');
                    }
                }

                throw new Mage_Core_Exception(
                    Mage::helper('enterprise_reward')->__('Not enough Reward Points to complete this Order.'),
                );
            }
        }

        return $this;
    }

    /**
     * Validate order, check if enough reward points to place order.
     */
    public function processBeforeOrderPlace(Maho\Event\Observer $observer): static
    {
        if (Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            $order = $observer->getEvent()?->getData('order');
            if ($order instanceof Mage_Sales_Model_Order) {
                $this->_checkRewardPointsBalance($order);
            }
        }

        return $this;
    }

    /**
     * Reduce reward points if points were used during checkout.
     */
    #[Maho\Config\Observer(
        'sales_model_service_quote_submit_before',
        id: 'enterprise_reward_process_order_place',
    )]
    #[Maho\Config\Observer(
        'checkout_type_multishipping_create_orders_single',
        id: 'enterprise_reward_process_order_place_multishipping',
    )]
    public function processOrderPlace(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            return $this;
        }
        if (Mage::app()->getStore()->isAdmin()) {
            $adminSession = Mage::getSingleton('admin/session');
            if (!$adminSession instanceof Mage_Admin_Model_Session
                || !$adminSession->isAllowed(Enterprise_Reward_Helper_Data::XML_PATH_PERMISSION_AFFECT)
            ) {
                return $this;
            }
        }
        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        if ((float) $order->getData('base_reward_currency_amount') > 0) {
            $this->_checkRewardPointsBalance($order);

            $this->_createReward()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId((int) Mage::app()->getStore($order->getStoreId())->getWebsiteId())
                ->setPointsDelta(-(int) $order->getData('reward_points_balance'))
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_ORDER)
                ->setActionEntity($order)
                ->updateRewardPoints();
        }
        $ruleIds = explode(',', (string) $order->getAppliedRuleIds());
        $ruleIds = array_values(array_unique(array_filter($ruleIds, static fn(string $id): bool => $id !== '')));
        $rewardResource = Mage::getResourceModel('enterprise_reward/reward');
        if (!$rewardResource instanceof Enterprise_Reward_Model_Resource_Reward) {
            return $this;
        }
        $data = $rewardResource->getRewardSalesrule($ruleIds);
        $pointsDelta = 0;
        foreach ($data as $rule) {
            if (is_array($rule)) {
                $pointsDelta += (int) ($rule['points_delta'] ?? 0);
            }
        }
        if ($pointsDelta) {
            $order->setData('reward_salesrule_points', $pointsDelta);
        }
        return $this;
    }

    /**
     * Revert authorized reward points amount for order.
     */
    protected function _revertRewardPointsForOrder(Mage_Sales_Model_Order $order): static
    {
        $customer = $order->getCustomer();
        $customerId = $customer instanceof Mage_Customer_Model_Customer && $customer->getId()
            ? (int) $customer->getId()
            : (int) $order->getCustomerId();
        if (!$customerId) {
            return $this;
        }
        $this->_createReward()
            ->setCustomerId($customerId)
            ->setWebsiteId((int) Mage::app()->getStore($order->getStoreId())->getWebsiteId())
            ->setPointsDelta((int) $order->getData('reward_points_balance'))
            ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_REVERT)
            ->setActionEntity($order)
            ->updateRewardPoints();

        return $this;
    }

    /**
     * Revert reward points if order was not placed.
     */
    #[Maho\Config\Observer(
        'sales_model_service_quote_submit_failure',
        id: 'enterprise_reward_revert_reward_points',
    )]
    public function revertRewardPoints(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if ($order instanceof Mage_Sales_Model_Order) {
            $this->_revertRewardPointsForOrder($order);
        }

        return $this;
    }

    /**
     * Revert authorized reward points amounts for all orders.
     */
    #[Maho\Config\Observer(
        'checkout_multishipping_refund_all',
        id: 'enterprise_reward_revert_reward_points_all',
    )]
    public function revertRewardPointsForAllOrders(Maho\Event\Observer $observer): static
    {
        $orders = $observer->getEvent()?->getData('orders');
        if (is_iterable($orders)) {
            foreach ($orders as $order) {
                if ($order instanceof Mage_Sales_Model_Order) {
                    $this->_revertRewardPointsForOrder($order);
                }
            }
        }

        return $this;
    }

    /**
     * Set forced can creditmemo flag if refunded amount less than invoiced amount of reward points.
     */
    #[Maho\Config\Observer('sales_order_load_after', id: 'enterprise_reward_sales_order_load_after')]
    public function orderLoadAfter(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        if ($order->canUnhold()) {
            return $this;
        }
        if ($order->isCanceled() || $order->getState() === Mage_Sales_Model_Order::STATE_CLOSED) {
            return $this;
        }
        if (((float) $order->getData('base_rwrd_crrncy_amt_invoiced')
            - (float) $order->getData('base_rwrd_crrncy_amnt_refnded')) > 0
        ) {
            $order->setForcedCanCreditmemo(true);
        }
        return $this;
    }

    /**
     * Set invoiced reward amount to order.
     *
     * @deprecated after 1.9.0.0
     */
    public function invoiceSaveAfter(Maho\Event\Observer $observer): static
    {
        $this->invoiceRegister($observer);
        return $this;
    }

    /**
     * Set invoiced reward amount to order after invoice register.
     */
    #[Maho\Config\Observer(
        'sales_order_invoice_register',
        id: 'enterprise_reward_sales_order_invoice_register',
    )]
    public function invoiceRegister(Maho\Event\Observer $observer): static
    {
        $invoice = $observer->getEvent()?->getData('invoice');
        if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
            return $this;
        }
        if ($invoice->getData('base_reward_currency_amount')) {
            $order = $invoice->getOrder();
            $order->setData(
                'rwrd_currency_amount_invoiced',
                (float) $order->getData('rwrd_currency_amount_invoiced')
                + (float) $invoice->getData('reward_currency_amount'),
            );
            $order->setData(
                'base_rwrd_crrncy_amt_invoiced',
                (float) $order->getData('base_rwrd_crrncy_amt_invoiced')
                + (float) $invoice->getData('base_reward_currency_amount'),
            );
        }

        return $this;
    }

    /**
     * Update inviter balance if possible.
     */
    #[Maho\Config\Observer('sales_order_invoice_pay', id: 'enterprise_reward_sales_order_invoice_pay')]
    public function invoicePay(Maho\Event\Observer $observer): static
    {
        $invoice = $observer->getEvent()?->getData('invoice');
        if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
            return $this;
        }
        $resource = $invoice->getResource();
        $field = $resource instanceof Mage_Core_Model_Resource_Db_Abstract
            ? $resource->getIdFieldName()
            : 'entity_id';
        if (!$invoice->getOrigData($field)) {
            $this->_invitationToOrder($observer);
        }

        return $this;
    }

    /**
     * Set reward points balance to refund before creditmemo register.
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_creditmemo_register_before',
        area: 'adminhtml',
        id: 'enterprise_reward_adminhtml_sales_order_creditmemo_register_before',
    )]
    public function setRewardPointsBalanceToRefund(Maho\Event\Observer $observer): static
    {
        $event = $observer->getEvent();
        $request = $event?->getData('request');
        $creditmemo = $event?->getData('creditmemo');
        if (!$request instanceof Mage_Core_Controller_Request_Http
            || !$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo
        ) {
            return $this;
        }
        $input = $request->getParam('creditmemo');
        if (!is_array($input)) {
            return $this;
        }
        if (isset($input['refund_reward_points'], $input['refund_reward_points_enable'])) {
            $enable = $input['refund_reward_points_enable'];
            $balance = (int) $input['refund_reward_points'];
            $balance = min((int) $creditmemo->getData('reward_points_balance'), $balance);
            if ($enable && $balance) {
                $creditmemo->setData('reward_points_balance_refund', $balance);
            }
        }
        return $this;
    }

    /**
     * Clear forced can creditmemo if whole reward amount was refunded.
     */
    #[Maho\Config\Observer(
        'sales_order_creditmemo_refund',
        id: 'enterprise_reward_sales_order_creditmemo_refund',
    )]
    public function creditmemoRefund(Maho\Event\Observer $observer): static
    {
        $creditmemo = $observer->getEvent()?->getData('creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            return $this;
        }
        $order = $creditmemo->getOrder();
        $refundedAmount = (float) $order->getData('base_rwrd_crrncy_amnt_refnded')
            + (float) $creditmemo->getData('base_reward_currency_amount');
        $rewardAmount = (float) $order->getData('base_rwrd_crrncy_amt_invoiced');
        if ($rewardAmount > 0 && abs($rewardAmount - $refundedAmount) < 0.0001) {
            $order->setForcedCanCreditmemo(false);
        }

        return $this;
    }

    /**
     * Set refunded reward amount to order and update reward points balance if needed.
     */
    #[Maho\Config\Observer(
        'sales_order_creditmemo_save_after',
        id: 'enterprise_reward_sales_order_creditmemo_save_after',
    )]
    public function creditmemoSaveAfter(Maho\Event\Observer $observer): static
    {
        $creditmemo = $observer->getEvent()?->getData('creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            return $this;
        }
        $order = $creditmemo->getOrder();

        $helper = Mage::helper('enterprise_reward');
        $allowRewardPointsRefund = true;
        if ($creditmemo->getAutomaticallyCreated()) {
            if ($helper->isAutoRefundEnabled()) {
                $creditmemo->setData('reward_points_balance_refund', (int) $creditmemo->getData('reward_points_balance'));
            } else {
                $allowRewardPointsRefund = false;
            }
        }

        if ($creditmemo->getData('base_reward_currency_amount') && $allowRewardPointsRefund) {
            $order->setData(
                'reward_points_balance_refunded',
                (int) $order->getData('reward_points_balance_refunded')
                + (int) $creditmemo->getData('reward_points_balance'),
            );
            $order->setData(
                'rwrd_crrncy_amnt_refunded',
                (float) $order->getData('rwrd_crrncy_amnt_refunded')
                + (float) $creditmemo->getData('reward_currency_amount'),
            );
            $order->setData(
                'base_rwrd_crrncy_amnt_refnded',
                (float) $order->getData('base_rwrd_crrncy_amnt_refnded')
                + (float) $creditmemo->getData('base_reward_currency_amount'),
            );
            $order->setData(
                'reward_points_balance_refund',
                (int) $order->getData('reward_points_balance_refund')
                + (int) $creditmemo->getData('reward_points_balance_refund'),
            );

            if ((int) $creditmemo->getData('reward_points_balance_refund') > 0) {
                $this->_createReward()
                    ->setCustomerId((int) $order->getCustomerId())
                    ->setStore($order->getStoreId())
                    ->setPointsDelta((int) $creditmemo->getData('reward_points_balance_refund'))
                    ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_CREDITMEMO)
                    ->setActionEntity($order)
                    ->save();
            }
        }

        // Void reward points granted for refunded amount if there was any
        $customerId = (int) $order->getCustomerId();
        $websiteId = (int) Mage::app()->getStore($order->getStoreId())->getWebsiteId();

        $historyModel = Mage::getModel('enterprise_reward/reward_history');
        if (!$historyModel instanceof Enterprise_Reward_Model_Reward_History) {
            return $this;
        }
        $rewardHistoryCollection = $historyModel->getCollection();
        if (!$rewardHistoryCollection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
            return $this;
        }
        $rewardHistoryCollection->addCustomerFilter($customerId)
            ->addWebsiteFilter($websiteId)
            // nothing to void if reward points are expired already
            ->addFieldToFilter('main_table.is_expired', 0)
            // void points acquired for purchase only
            ->addFieldToFilter('main_table.action', Enterprise_Reward_Model_Reward::REWARD_ACTION_ORDER_EXTRA);

        $isOrderRewardedWithPoints = false;
        $additionalData = [];
        $rewardHistoryRecord = null;
        foreach ($rewardHistoryCollection as $record) {
            if (!$record instanceof Enterprise_Reward_Model_Reward_History) {
                continue;
            }
            $recordData = $record->getAdditionalData();
            if (isset($recordData['increment_id'], $recordData['rate']['direction'], $recordData['rate']['points'], $recordData['rate']['currency_amount'])
                && (string) $recordData['increment_id'] === (string) $order->getIncrementId()
                && $recordData['rate']['direction'] == Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_POINTS
            ) {
                $isOrderRewardedWithPoints = true;
                $additionalData = $recordData;
                $rewardHistoryRecord = $record;
                break;
            }
        }
        unset($rewardHistoryCollection);

        if ($isOrderRewardedWithPoints && $rewardHistoryRecord instanceof Enterprise_Reward_Model_Reward_History) {
            /*
             * Calculating amount of funds from total refunded amount for which reward points were acquired
             * @see Enterprise_Reward_Model_Action_OrderExtra::getPoints()
             */
            $rewardedAmountForWholeOrder = (float) $order->getData('base_grand_total')
                - (float) $order->getData('base_tax_amount')
                - (float) $order->getData('base_shipping_amount');
            $rewardedAmountRefunded = (float) $order->getData('base_total_refunded')
                - (float) $order->getData('base_tax_refunded')
                - (float) $order->getData('base_shipping_refunded');
            $rewardedAmountAfterRefund = $rewardedAmountForWholeOrder - $rewardedAmountRefunded;

            /**
             * Modify amount for which reward points should not be voided at refund
             */
            $result = new Maho\DataObject();
            $result->setData('rewarded_amount_after_refund', $rewardedAmountAfterRefund);
            Mage::dispatchEvent('rewarded_amount_after_refund_calculation', [
                'creditmemo' => $creditmemo,
                'result' => $result,
            ]);
            $rewardedAmountAfterRefund = (float) $result->getData('rewarded_amount_after_refund');

            /**
             * Calculating amount of points to void considering reward points exchange rate when they were granted
             * @see Enterprise_Reward_Model_Reward_Rate::calculateToPoints()
             */
            $currencyAmount = (float) $additionalData['rate']['currency_amount'];
            $estimatedRewardPointsAfterRefund = $currencyAmount > 0
                ? (int) ($rewardedAmountAfterRefund / $currencyAmount)
                    * (int) $additionalData['rate']['points']
                : 0;

            $rewardPointsVoided = $rewardHistoryRecord->getPointsVoided();
            $acquiredRewardPointsAvailableForVoid = $rewardHistoryRecord->getPointsDelta() - $rewardPointsVoided;

            /*
             * It's not allowed to void more points than were granted per this order.
             */
            if ($acquiredRewardPointsAvailableForVoid > $estimatedRewardPointsAfterRefund) {
                $rewardPointsAmountToVoid = $acquiredRewardPointsAvailableForVoid - $estimatedRewardPointsAfterRefund;
            } else {
                $rewardPointsAmountToVoid = 0;
            }

            if ($rewardPointsAmountToVoid > 0) {
                $reward = $this->_createReward()
                    ->setWebsiteId($websiteId)
                    ->setCustomerId($customerId)
                    ->loadByCustomer();

                $rewardPointsBalance = $reward->getPointsBalance();
                if ($rewardPointsBalance > 0) {
                    // It's not allowed to void more points than is available for current customer
                    if ($rewardPointsAmountToVoid > $rewardPointsBalance) {
                        $rewardPointsAmountToVoid = $rewardPointsBalance;
                    }

                    if ($helper->getGeneralConfig('deduct_automatically')) {
                        $reward->setPointsDelta(-$rewardPointsAmountToVoid)
                            ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_CREDITMEMO_VOID)
                            ->setActionEntity($order)
                            ->updateRewardPoints();

                        if ($reward->getRewardPointsUpdated()) {
                            $order->addStatusHistoryComment(
                                $helper->__(
                                    '%s was deducted because of refund.',
                                    $helper->formatReward($rewardPointsAmountToVoid),
                                ),
                            );
                        }
                    }

                    /*
                     * Config option deduct_automatically is not considered here because points for refunded amount that
                     * were not voided automatically need to be counted in possible future automatic deductions.
                     */
                    $rewardHistoryRecord->getResource()->updateHistoryRow($rewardHistoryRecord, [
                        'points_voided' => $rewardPointsVoided + $rewardPointsAmountToVoid,
                    ]);
                }
            }
        }

        return $this;
    }

    /**
     * Disable entire reward layout.
     */
    #[Maho\Config\Observer(
        'core_layout_update_updates_get_after',
        area: 'adminhtml',
        id: 'enterprise_reward_disable_layout',
    )]
    public function disableLayout(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            $updates = $observer->getEvent()?->getData('updates');
            if ($updates instanceof SimpleXMLElement && isset($updates->enterprise_reward)) {
                unset($updates->enterprise_reward);
            }
        }
        return $this;
    }

    /**
     * Send scheduled low balance warning notifications.
     */
    #[Maho\Config\CronJob(
        'enterprise_reward_balance_warning_notification',
        schedule: '1 * * * *',
    )]
    public function scheduledBalanceExpireNotification(): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }

        foreach (Mage::app()->getWebsites() as $website) {
            if (!Mage::helper('enterprise_reward')->isEnabledOnFront((int) $website->getId())) {
                continue;
            }
            $inDays = (int) Mage::helper('enterprise_reward')->getNotificationConfig('expiry_day_before');
            if (!$inDays) {
                continue;
            }
            $collection = Mage::getResourceModel('enterprise_reward/reward_history_collection');
            if (!$collection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
                continue;
            }
            $collection->setExpiryConfig(Mage::helper('enterprise_reward')->getExpiryConfig())
                ->loadExpiredSoonPoints((int) $website->getId(), true)
                ->addNotificationSentFlag(false)
                ->addCustomerInfo()
                ->setPageSize(20)
                ->setCurPage(1)
                ->load();

            foreach ($collection as $item) {
                if (!$item instanceof Enterprise_Reward_Model_Reward_History) {
                    continue;
                }
                $reward = Mage::getSingleton('enterprise_reward/reward');
                if ($reward instanceof Enterprise_Reward_Model_Reward) {
                    $reward->sendBalanceWarningNotification($item, (int) $website->getId());
                }
            }

            // mark records as sent
            $historyIds = $collection->getExpiredSoonIds();
            $historyResource = Mage::getResourceModel('enterprise_reward/reward_history');
            if ($historyResource instanceof Enterprise_Reward_Model_Resource_Reward_History) {
                $historyResource->markAsNotified($historyIds);
            }
        }

        return $this;
    }

    /**
     * Make points expired.
     */
    #[Maho\Config\CronJob('enterprise_reward_expire_points', schedule: '1 * * * *')]
    public function scheduledPointsExpiration(): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }
        foreach (Mage::app()->getWebsites() as $website) {
            if (!Mage::helper('enterprise_reward')->isEnabledOnFront((int) $website->getId())) {
                continue;
            }
            $expiryType = Mage::helper('enterprise_reward')
                ->getGeneralConfig('expiry_calculation', (int) $website->getId());
            $historyResource = Mage::getResourceModel('enterprise_reward/reward_history');
            if ($historyResource instanceof Enterprise_Reward_Model_Resource_Reward_History) {
                $historyResource->expirePoints((int) $website->getId(), $expiryType, 100);
            }
        }

        return $this;
    }

    /**
     * Prepare orphan points of customers after website was deleted.
     */
    #[Maho\Config\Observer(
        'website_delete_after',
        area: 'adminhtml',
        id: 'enterprise_reward_website_delete_after',
    )]
    public function prepareCustomerOrphanPoints(Maho\Event\Observer $observer): static
    {
        $website = $observer->getEvent()?->getData('website');
        if (!$website instanceof Mage_Core_Model_Website) {
            return $this;
        }
        $this->_createReward()->prepareOrphanPoints(
            (int) $website->getId(),
            (string) $website->getBaseCurrencyCode(),
        );
        return $this;
    }

    /**
     * Prepare salesrule form. Add field to specify reward points delta.
     */
    #[Maho\Config\Observer(
        'adminhtml_block_salesrule_actions_prepareform',
        area: 'adminhtml',
        id: 'enterprise_reward_adminhtml_block_salesrule_actions_prepareform',
    )]
    public function prepareSalesruleForm(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }
        $form = $observer->getEvent()?->getData('form');
        if (!$form instanceof Maho\Data\Form) {
            return $this;
        }
        $fieldset = $form->getElement('action_fieldset');
        if (!$fieldset instanceof Maho\Data\Form\Element\Fieldset) {
            return $this;
        }
        $fieldset->addField('reward_points_delta', 'text', [
            'name' => 'reward_points_delta',
            'label' => Mage::helper('enterprise_reward')->__('Add Reward Points'),
            'title' => Mage::helper('enterprise_reward')->__('Add Reward Points'),
        ], 'stop_rules_processing');
        return $this;
    }

    /**
     * Set reward points delta to salesrule model after it loaded.
     */
    #[Maho\Config\Observer(
        'salesrule_rule_load_after',
        area: 'adminhtml',
        id: 'enterprise_reward_salesrule_rule_load_after',
    )]
    public function loadRewardSalesruleData(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }
        $salesRule = $observer->getEvent()?->getData('rule');
        if (!$salesRule instanceof Mage_SalesRule_Model_Rule) {
            return $this;
        }
        if ($salesRule->getId()) {
            $resource = Mage::getResourceModel('enterprise_reward/reward');
            if ($resource instanceof Enterprise_Reward_Model_Resource_Reward) {
                $data = $resource->getRewardSalesrule((int) $salesRule->getId());
                if (isset($data['points_delta'])) {
                    $salesRule->setData('reward_points_delta', (int) $data['points_delta']);
                }
            }
        }
        return $this;
    }

    /**
     * Save reward points delta for salesrule.
     */
    #[Maho\Config\Observer(
        'salesrule_rule_save_after',
        area: 'adminhtml',
        id: 'enterprise_reward_salesrule_rule_save_after',
    )]
    public function saveRewardSalesruleData(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabled()) {
            return $this;
        }
        $salesRule = $observer->getEvent()?->getData('rule');
        if (!$salesRule instanceof Mage_SalesRule_Model_Rule) {
            return $this;
        }
        $resource = Mage::getResourceModel('enterprise_reward/reward');
        if ($resource instanceof Enterprise_Reward_Model_Resource_Reward) {
            $resource->saveRewardSalesrule(
                (int) $salesRule->getId(),
                (int) $salesRule->getData('reward_points_delta'),
            );
        }
        return $this;
    }

    /**
     * Update customer reward points balance by points from applied sales rules.
     */
    #[Maho\Config\Observer(
        'sales_order_invoice_save_commit_after',
        id: 'enterprise_reward_apply_reward_salesrule_points',
    )]
    public function applyRewardSalesrulePoints(Maho\Event\Observer $observer): static
    {
        $invoice = $observer->getEvent()?->getData('invoice');
        if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
            return $this;
        }
        $order = $invoice->getOrder();
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront((int) $order->getStore()->getWebsiteId())) {
            return $this;
        }
        if ($order->getCustomerId() && !$order->canInvoice() && $order->getData('reward_salesrule_points')) {
            $reward = $this->_createReward()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId((int) $order->getStore()->getWebsiteId())
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_SALESRULE)
                ->setActionEntity($order)
                ->setPointsDelta((int) $order->getData('reward_salesrule_points'))
                ->updateRewardPoints();

            // Set to 0 to prevent further processing
            $order->setData('reward_salesrule_points', 0)->save();

            $order->addStatusHistoryComment(
                Mage::helper('enterprise_reward')->__(
                    'Customer earned promotion extra %s.',
                    Mage::helper('enterprise_reward')->formatReward((int) $reward->getPointsDelta()),
                ),
            )->save();
        }
        return $this;
    }

    /**
     * If not all rates found, we should disable reward points on frontend.
     */
    #[Maho\Config\Observer(
        'customer_session_init',
        area: 'frontend',
        id: 'enterprise_reward_customer_session_init',
    )]
    public function checkRates(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            return $this;
        }

        $customerSession = $observer->getEvent()?->getData('customer_session');
        if (!$customerSession instanceof Mage_Customer_Model_Session) {
            return $this;
        }
        $groupId = $customerSession->getCustomerGroupId();
        $websiteId = (int) Mage::app()->getStore()->getWebsiteId();

        $rate = Mage::getModel('enterprise_reward/reward_rate');
        if (!$rate instanceof Enterprise_Reward_Model_Reward_Rate) {
            return $this;
        }
        $hasRates = $rate->fetch(
            $groupId,
            $websiteId,
            Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY,
        )->getId()
            && $rate->reset()->fetch(
                $groupId,
                $websiteId,
                Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_POINTS,
            )->getId();

        Mage::helper('enterprise_reward')->setHasRates((bool) $hasRates);

        return $this;
    }

    /**
     * Add reward amount to PayPal discount total.
     */
    #[Maho\Config\Observer('paypal_prepare_line_items', id: 'enterprise_reward_paypal_prepare_line_items')]
    public function addPaypalRewardItem(Maho\Event\Observer $observer): static
    {
        $paypalCart = $observer->getEvent()?->getData('paypal_cart');
        if (!$paypalCart instanceof Maho\DataObject) {
            return $this;
        }
        $getSalesEntity = 'getSalesEntity';
        $salesEntity = method_exists($paypalCart, $getSalesEntity)
            ? $paypalCart->{$getSalesEntity}()
            : null;
        if ($salesEntity instanceof Maho\DataObject
            && abs((float) $salesEntity->getData('base_reward_currency_amount')) > 0.0001
        ) {
            $updateTotal = 'updateTotal';
            if (method_exists($paypalCart, $updateTotal)) {
                $paypalCart->{$updateTotal}(
                    'discount',
                    (float) $salesEntity->getData('base_reward_currency_amount'),
                    Mage::helper('enterprise_reward')->formatReward(
                        (int) $salesEntity->getData('reward_points_balance'),
                    ),
                );
            }
        }
        return $this;
    }

    /**
     * Return reward points.
     */
    #[Maho\Config\Observer(
        'order_cancel_after',
        area: 'adminhtml',
        id: 'enterprise_reward_order_cancel_after',
    )]
    public function returnRewardPoints(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }

        if ((float) $order->getData('reward_points_balance') > 0) {
            $this->_createReward()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId((int) Mage::app()->getStore($order->getStoreId())->getWebsiteId())
                ->setPointsDelta((int) $order->getData('reward_points_balance'))
                ->setAction(Enterprise_Reward_Model_Reward::REWARD_ACTION_REVERT)
                ->setActionEntity($order)
                ->updateRewardPoints();
        }

        return $this;
    }

    /**
     * Instantiate reward model.
     */
    protected function _createReward(): Enterprise_Reward_Model_Reward
    {
        $reward = Mage::getModel('enterprise_reward/reward');
        if (!$reward instanceof Enterprise_Reward_Model_Reward) {
            throw new Mage_Core_Exception('Reward model is unavailable.');
        }
        return $reward;
    }
}
