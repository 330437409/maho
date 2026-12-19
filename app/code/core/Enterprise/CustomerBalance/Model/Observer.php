<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance observer
 */
class Enterprise_CustomerBalance_Model_Observer
{
    /**
     * Prepare customer balance POST data.
     */
    #[Maho\Config\Observer(
        'adminhtml_customer_prepare_save',
        area: 'adminhtml',
        id: 'enterprise_customerbalance_prepare_customer_save',
    )]
    public function prepareCustomerBalanceSave(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return;
        }
        $event = $observer->getEvent();
        $customer = $event?->getData('customer');
        $request = $event?->getData('request');
        if (!$customer instanceof Mage_Customer_Model_Customer
            || !$request instanceof Mage_Core_Controller_Request_Http
        ) {
            return;
        }
        $data = $request->getPost('customerbalance');
        if (is_array($data) && $data !== []) {
            $customer->setCustomerBalanceData($data);
        }
    }

    /**
     * Customer balance update after save.
     */
    #[Maho\Config\Observer(
        'adminhtml_customer_save_after',
        id: 'enterprise_customerbalance_customer_save_after',
    )]
    public function customerSaveAfter(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return;
        }
        $customer = $observer->getEvent()?->getData('customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return;
        }
        $data = $customer->getData('customer_balance_data');
        if (!is_array($data) || empty($data['amount_delta'])) {
            return;
        }

        $balance = $this->_getBalanceModel();
        $websiteId = isset($data['website_id']) && $data['website_id'] !== ''
            ? (int) $data['website_id']
            : (int) $customer->getWebsiteId();
        $balance
            ->setCustomer($customer)
            ->setWebsiteId($websiteId)
            ->setAmountDelta((float) $data['amount_delta'])
            ->setComment(isset($data['comment']) && is_string($data['comment']) ? $data['comment'] : null);
        if (!empty($data['notify_by_email']) && !empty($data['store_id'])) {
            $balance->setNotifyByEmail(true, (int) $data['store_id']);
        }
        $balance->save();
    }

    /**
     * Check for customer balance use switch and update payment info.
     */
    #[Maho\Config\Observer(
        'sales_quote_payment_import_data_before',
        id: 'enterprise_customerbalance_payment_data_import',
    )]
    public function paymentDataImport(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return;
        }

        $event = $observer->getEvent();
        $input = $event?->getData('input');
        $payment = $event?->getData('payment');
        if (!$input instanceof Maho\DataObject || !$payment instanceof Mage_Sales_Model_Quote_Payment) {
            return;
        }
        $quote = $payment->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }
        $this->_importPaymentData($quote, $input, (bool) $input->getData('use_customer_balance'));
    }

    /**
     * Check store credit balance.
     */
    protected function _checkStoreCreditBalance(Mage_Sales_Model_Order $order): static
    {
        $orderBalance = (float) $order->getBaseCustomerBalanceAmount();
        if ($orderBalance > 0) {
            $balanceModel = Mage::helper('enterprise_customerbalance')
                ->getCustomerBalanceModelFromSalesEntity($order);
            $baseBalance = $balanceModel ? $balanceModel->getAmount() : 0.0;

            if (($orderBalance - $baseBalance) >= Mage_Sales_Helper_Data::PRECISION_VALUE) {
                $onepage = Mage::getSingleton('checkout/type_onepage');
                if ($onepage instanceof Mage_Checkout_Model_Type_Onepage) {
                    $checkout = $onepage->getCheckout();
                    if ($checkout instanceof Mage_Checkout_Model_Session) {
                        $checkout->setUpdateSection('payment-method')->setGotoSection('payment');
                    }
                }

                Mage::throwException(
                    Mage::helper('enterprise_customerbalance')->__(
                        'Not enough Store Credit Amount to complete this Order.',
                    ),
                );
            }
        }

        return $this;
    }

    /**
     * Validate balance just before placing an order.
     */
    public function processBeforeOrderPlace(Maho\Event\Observer $observer): static
    {
        if (Mage::helper('enterprise_customerbalance')->isEnabled()) {
            $order = $observer->getEvent()?->getData('order');
            if ($order instanceof Mage_Sales_Model_Order) {
                $this->_checkStoreCreditBalance($order);
            }
        }

        return $this;
    }

    /**
     * Check if customer balance was used in quote and reduce balance if so.
     */
    #[Maho\Config\Observer(
        'sales_model_service_quote_submit_before',
        id: 'enterprise_customerbalance_process_order_place',
    )]
    #[Maho\Config\Observer(
        'checkout_type_multishipping_create_orders_single',
        id: 'enterprise_customerbalance_process_order_place_multishipping',
    )]
    public function processOrderPlace(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return $this;
        }

        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        $orderBalance = (float) $order->getBaseCustomerBalanceAmount();
        if ($orderBalance > 0) {
            $this->_checkStoreCreditBalance($order);

            $websiteId = (int) Mage::app()->getStore($order->getStoreId())->getWebsiteId();
            $this->_getBalanceModel()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId($websiteId)
                ->setAmountDelta(-$orderBalance)
                ->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_USED)
                ->setOrder($order)
                ->save();
        }

        return $this;
    }

    /**
     * Revert authorized store credit amount for order.
     */
    protected function _revertStoreCreditForOrder(Mage_Sales_Model_Order $order): static
    {
        $orderBalance = (float) $order->getBaseCustomerBalanceAmount();
        if (!$order->getCustomerId() || !$orderBalance) {
            return $this;
        }

        $this->_getBalanceModel()
            ->setCustomerId((int) $order->getCustomerId())
            ->setWebsiteId((int) Mage::app()->getStore($order->getStoreId())->getWebsiteId())
            ->setAmountDelta($orderBalance)
            ->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_REVERTED)
            ->setOrder($order)
            ->save();

        return $this;
    }

    /**
     * Revert store credit if order was not placed.
     */
    #[Maho\Config\Observer(
        'sales_model_service_quote_submit_failure',
        id: 'enterprise_customerbalance_revert_store_credit',
    )]
    public function revertStoreCredit(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if ($order instanceof Mage_Sales_Model_Order) {
            $this->_revertStoreCreditForOrder($order);
        }

        return $this;
    }

    /**
     * Revert authorized store credit amounts for all orders.
     */
    #[Maho\Config\Observer(
        'checkout_multishipping_refund_all',
        id: 'enterprise_customerbalance_revert_store_credit_all',
    )]
    public function revertStoreCreditForAllOrders(Maho\Event\Observer $observer): static
    {
        $orders = $observer->getEvent()?->getData('orders');
        if (is_iterable($orders)) {
            foreach ($orders as $order) {
                if ($order instanceof Mage_Sales_Model_Order) {
                    $this->_revertStoreCreditForOrder($order);
                }
            }
        }

        return $this;
    }

    /**
     * Disable entire customerbalance layout.
     */
    #[Maho\Config\Observer(
        'core_layout_update_updates_get_after',
        id: 'enterprise_customerbalance_disable_layout',
    )]
    public function disableLayout(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            $updates = $observer->getEvent()?->getData('updates');
            if ($updates instanceof SimpleXMLElement && isset($updates->enterprise_customerbalance)) {
                unset($updates->enterprise_customerbalance);
            }
        }
    }

    /**
     * The same as paymentDataImport(), but for admin checkout.
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_create_process_data',
        id: 'enterprise_customerbalance_process_order_creation_data',
    )]
    public function processOrderCreationData(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return;
        }
        $event = $observer->getEvent();
        $orderCreateModel = $event?->getData('order_create_model');
        $request = $event?->getData('request');
        if (!$orderCreateModel instanceof Mage_Adminhtml_Model_Sales_Order_Create
            || !is_array($request)
        ) {
            return;
        }
        $quote = $orderCreateModel->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }
        $payment = $request['payment'] ?? null;
        if (is_array($payment) && isset($payment['use_customer_balance'])) {
            $quotePayment = $quote->getPayment();
            if ($quotePayment instanceof Mage_Sales_Model_Quote_Payment) {
                $this->_importPaymentData(
                    $quote,
                    $quotePayment,
                    (bool) (int) $payment['use_customer_balance'],
                );
            }
        }
    }

    /**
     * Analyze payment data for quote and set free payment method if grand total is covered by balance.
     */
    protected function _importPaymentData(
        Mage_Sales_Model_Quote $quote,
        Maho\DataObject $payment,
        bool $shouldUseBalance,
    ): void {
        if (!$quote->getCustomerId()) {
            return;
        }
        $store = Mage::app()->getStore($quote->getStoreId());
        $quote->setUseCustomerBalance($shouldUseBalance);
        if ($shouldUseBalance) {
            $balance = $this->_getBalanceModel()
                ->setCustomerId((int) $quote->getCustomerId())
                ->setWebsiteId((int) $store->getWebsiteId())
                ->loadByCustomer();
            if ($balance->getId()) {
                $quote->setCustomerBalanceInstance($balance);
                if (!$payment->getMethod()) {
                    $payment->setMethod('free');
                }
            } else {
                $quote->setUseCustomerBalance(false);
            }
        }
    }

    /**
     * Make only Zero Subtotal Checkout enabled if store credit covers the entire balance.
     */
    #[Maho\Config\Observer('payment_method_is_active', id: 'enterprise_customerbalance_toggle_payment_methods')]
    public function togglePaymentMethods(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return;
        }

        $event = $observer->getEvent();
        $quote = $event?->getData('quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }

        $balance = $quote->getCustomerBalanceInstance();
        if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance) {
            return;
        }

        // disable all payment methods and enable only Zero Subtotal Checkout
        if ($balance->isFullAmountCovered($quote)) {
            $methodInstance = $event?->getData('method_instance');
            $result = $event?->getData('result');
            if (!$methodInstance instanceof Mage_Payment_Model_Method_Abstract
                || !$result instanceof stdClass
            ) {
                return;
            }
            $result->isAvailable = $methodInstance->getCode() === 'free' && empty($result->isDeniedInConfig);
        }
    }

    /**
     * Set the flag that we need to collect overall totals.
     */
    #[Maho\Config\Observer(
        'sales_quote_collect_totals_before',
        id: 'enterprise_customerbalance_quote_collect_totals_before',
    )]
    public function quoteCollectTotalsBefore(Maho\Event\Observer $observer): void
    {
        $quote = $observer->getEvent()?->getData('quote');
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->setCustomerBalanceCollected(false);
        }
    }

    /**
     * Set the source customer balance usage flag into new quote.
     */
    #[Maho\Config\Observer('sales_quote_merge_after', id: 'enterprise_customerbalance_quote_merge_after')]
    public function quoteMergeAfter(Maho\Event\Observer $observer): void
    {
        $quote = $observer->getEvent()?->getData('quote');
        $source = $observer->getEvent()?->getData('source');
        if ($quote instanceof Mage_Sales_Model_Quote
            && $source instanceof Mage_Sales_Model_Quote
            && $source->getUseCustomerBalance()
        ) {
            $quote->setUseCustomerBalance($source->getUseCustomerBalance());
        }
    }

    /**
     * Increase order customer_balance_invoiced attribute based on created invoice.
     */
    #[Maho\Config\Observer(
        'sales_order_invoice_save_after',
        id: 'enterprise_customerbalance_increase_order_invoiced_amount',
    )]
    public function increaseOrderInvoicedAmount(Maho\Event\Observer $observer): static
    {
        $invoice = $observer->getEvent()?->getData('invoice');
        if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
            return $this;
        }
        $order = $invoice->getOrder();

        // Update customer balance only if invoice is just created
        if ($invoice->getOrigData() === null && $invoice->getBaseCustomerBalanceAmount()) {
            $order->setBaseCustomerBalanceInvoiced(
                (float) $order->getBaseCustomerBalanceInvoiced() + (float) $invoice->getBaseCustomerBalanceAmount(),
            );
            $order->setCustomerBalanceInvoiced(
                (float) $order->getCustomerBalanceInvoiced() + (float) $invoice->getCustomerBalanceAmount(),
            );
        }
        // Because the order does not save a second time, force saving below attributes
        $resource = $order->getResource();
        if ($resource instanceof Mage_Sales_Model_Resource_Order_Abstract) {
            $resource->saveAttribute($order, 'base_customer_balance_invoiced');
            $resource->saveAttribute($order, 'customer_balance_invoiced');
        }
        return $this;
    }

    /**
     * Refund process.
     */
    #[Maho\Config\Observer(
        'sales_order_creditmemo_save_after',
        id: 'enterprise_customerbalance_creditmemo_save_after',
    )]
    public function creditmemoSaveAfter(Maho\Event\Observer $observer): static
    {
        $creditmemo = $observer->getEvent()?->getData('creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            return $this;
        }
        $order = $creditmemo->getOrder();

        if ($creditmemo->getAutomaticallyCreated()) {
            if (Mage::helper('enterprise_customerbalance')->isAutoRefundEnabled()) {
                $creditmemo->setCustomerBalanceRefundFlag(true)
                    ->setCustomerBalTotalRefunded($creditmemo->getCustomerBalanceAmount())
                    ->setBsCustomerBalTotalRefunded($creditmemo->getBaseCustomerBalanceAmount());
            } else {
                return $this;
            }
        }
        $customerBalanceReturnMax = (float) ($creditmemo->getCustomerBalanceReturnMax() ?? 0);

        if ((float) $creditmemo->getCustomerBalTotalRefunded() > $customerBalanceReturnMax) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__('Store credit amount cannot exceed order amount.'),
            );
        }
        // doing actual refund to customer balance if user has submitted refund form
        if ($creditmemo->getCustomerBalanceRefundFlag() && $creditmemo->getBsCustomerBalTotalRefunded()) {
            $order->setBsCustomerBalTotalRefunded(
                (float) $order->getBsCustomerBalTotalRefunded() + (float) $creditmemo->getBsCustomerBalTotalRefunded(),
            );
            $order->setCustomerBalTotalRefunded(
                (float) $order->getCustomerBalTotalRefunded() + (float) $creditmemo->getCustomerBalTotalRefunded(),
            );

            $websiteId = (int) Mage::app()->getStore($order->getStoreId())->getWebsiteId();

            $this->_getBalanceModel()
                ->setCustomerId((int) $order->getCustomerId())
                ->setWebsiteId($websiteId)
                ->setAmountDelta((float) $creditmemo->getBsCustomerBalTotalRefunded())
                ->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_REFUNDED)
                ->setOrder($order)
                ->setCreditMemo($creditmemo)
                ->save();
        }

        return $this;
    }

    /**
     * Set refund flag to creditmemo based on user input.
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_creditmemo_register_before',
        id: 'enterprise_customerbalance_creditmemo_data_import',
    )]
    public function creditmemoDataImport(Maho\Event\Observer $observer): static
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

        if (isset($input['refund_customerbalance_return'])
            && isset($input['refund_customerbalance_return_enable'])
        ) {
            $enable = $input['refund_customerbalance_return_enable'];
            $amount = $input['refund_customerbalance_return'];
            if ($enable && is_numeric($amount)) {
                $max = (float) $creditmemo->getBaseCustomerBalanceReturnMax();
                $amount = max(0.0, min($max, (float) $amount));
                if ($amount) {
                    $amount = $creditmemo->getStore()->roundPrice($amount);
                    $creditmemo->setBsCustomerBalTotalRefunded($amount);

                    $amount = $creditmemo->getStore()->roundPrice(
                        $amount * (float) $creditmemo->getOrder()->getStoreToOrderRate(),
                    );
                    $creditmemo->setCustomerBalTotalRefunded($amount);
                    // setting flag to make actual refund to customer balance after creditmemo save
                    $creditmemo->setCustomerBalanceRefundFlag(true);
                    // allow online refund
                    $creditmemo->setPaymentRefundDisallowed(false);
                }
            }
        }

        if (!empty($input['refund_customerbalance'])) {
            $creditmemo->setRefundCustomerBalance(true);
        }

        if (!empty($input['refund_real_customerbalance'])) {
            $creditmemo->setRefundRealCustomerBalance(true);
            $creditmemo->setPaymentRefundDisallowed(true);
        }

        return $this;
    }

    /**
     * Set forced canCreditmemo flag.
     */
    #[Maho\Config\Observer(
        'sales_order_load_after',
        id: 'enterprise_customerbalance_sales_order_load_after',
    )]
    public function salesOrderLoadAfter(Maho\Event\Observer $observer): static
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

        if ((float) $order->getCustomerBalanceInvoiced() - (float) $order->getCustomerBalanceRefunded() > 0) {
            $order->setForcedCanCreditmemo(true);
        }

        return $this;
    }

    /**
     * Set refund amount to creditmemo.
     */
    #[Maho\Config\Observer('sales_order_creditmemo_refund', id: 'enterprise_customerbalance_creditmemo_refund')]
    public function refund(Maho\Event\Observer $observer): static
    {
        $creditmemo = $observer->getEvent()?->getData('creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            return $this;
        }
        $order = $creditmemo->getOrder();

        if ($creditmemo->getRefundRealCustomerBalance() && $creditmemo->getBaseGrandTotal()) {
            $baseAmount = (float) $creditmemo->getBaseGrandTotal();
            $amount = (float) $creditmemo->getGrandTotal();

            $creditmemo->setBsCustomerBalTotalRefunded(
                (float) $creditmemo->getBsCustomerBalTotalRefunded() + $baseAmount,
            );
            $creditmemo->setCustomerBalTotalRefunded(
                (float) $creditmemo->getCustomerBalTotalRefunded() + $amount,
            );
        }

        if ($creditmemo->getBaseCustomerBalanceAmount()) {
            if ($creditmemo->getRefundCustomerBalance()) {
                $baseAmount = (float) $creditmemo->getBaseCustomerBalanceAmount();
                $amount = (float) $creditmemo->getCustomerBalanceAmount();

                $creditmemo->setBsCustomerBalTotalRefunded(
                    (float) $creditmemo->getBsCustomerBalTotalRefunded() + $baseAmount,
                );
                $creditmemo->setCustomerBalTotalRefunded(
                    (float) $creditmemo->getCustomerBalTotalRefunded() + $amount,
                );
            }

            $order->setBaseCustomerBalanceRefunded(
                (float) $order->getBaseCustomerBalanceRefunded() + (float) $creditmemo->getBaseCustomerBalanceAmount(),
            );
            $order->setCustomerBalanceRefunded(
                (float) $order->getCustomerBalanceRefunded() + (float) $creditmemo->getCustomerBalanceAmount(),
            );

            // we need to update flag after credit memo was refunded and order's properties changed
            if ($order->getCustomerBalanceInvoiced() > 0
                && $order->getCustomerBalanceInvoiced() == $order->getCustomerBalanceRefunded()
            ) {
                $order->setForcedCanCreditmemo(false);
            }
        }

        return $this;
    }

    /**
     * Modify the amount of invoiced funds for which reward points should not be voided after refund.
     */
    #[Maho\Config\Observer(
        'rewarded_amount_after_refund_calculation',
        id: 'enterprise_customerbalance_modify_rewarded_amount_on_refund',
    )]
    public function modifyRewardedAmountOnRefund(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        $creditmemo = $event?->getData('creditmemo');
        $result = $event?->getData('result');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo || !$result instanceof Maho\DataObject) {
            return;
        }
        $order = $creditmemo->getOrder();

        $rewardedAmountAfterRefund = (float) $result->getData('rewarded_amount_after_refund');
        $customerBalanceTotalRefunded = (float) $order->getBsCustomerBalTotalRefunded();
        $rewardedAmountRefunded = (float) $order->getBaseTotalRefunded()
            - (float) $order->getBaseTaxRefunded()
            - (float) $order->getBaseShippingRefunded();
        if ($customerBalanceTotalRefunded > $rewardedAmountRefunded) {
            $rewardedAmountAfterRefund += $rewardedAmountRefunded;
        } else {
            $rewardedAmountAfterRefund += $customerBalanceTotalRefunded;
        }

        $result->setData('rewarded_amount_after_refund', $rewardedAmountAfterRefund);
    }

    /**
     * Special handler for setting a second action for customer balance change.
     */
    public function predispatchPrepareLogging(string $action): void
    {
        $request = Mage::app()->getRequest();
        $data = $request->getParam('customerbalance');
        if (is_array($data) && isset($data['amount_delta']) && $data['amount_delta'] != '') {
            $actions = Mage::registry('enterprise_logged_actions');
            if (!is_array($actions)) {
                $actions = [$actions];
            }
            $actions[] = 'adminhtml_customerbalance_save';
            Mage::unregister('enterprise_logged_actions');
            Mage::register('enterprise_logged_actions', $actions);
        }
    }

    /**
     * Set customers balance currency code to website base currency code on website deletion.
     */
    #[Maho\Config\Observer(
        'website_delete_before',
        id: 'enterprise_customerbalance_set_currency_on_website_delete',
    )]
    public function setCustomersBalanceCurrencyToWebsiteBaseCurrency(Maho\Event\Observer $observer): static
    {
        $website = $observer->getEvent()?->getData('website');
        if ($website instanceof Mage_Core_Model_Website) {
            $this->_getBalanceModel()->setCustomersBalanceCurrencyTo(
                (int) $website->getWebsiteId(),
                (string) $website->getBaseCurrencyCode(),
            );
        }
        return $this;
    }

    /**
     * Extend sales amount expression with customer balance refunded value.
     */
    #[Maho\Config\Observer(
        'sales_prepare_amount_expression',
        area: 'adminhtml',
        id: 'enterprise_customerbalance_extend_sales_amount_expression',
    )]
    public function extendSalesAmountExpression(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        $expressionObject = $event?->getData('expression_object');
        $collection = $event?->getData('collection');
        if (!$expressionObject instanceof Maho\DataObject
            || !$collection instanceof Mage_Core_Model_Resource_Db_Collection_Abstract
        ) {
            return;
        }
        $adapter = $collection->getConnection();
        if (!$adapter instanceof Maho\Db\Adapter\AdapterInterface) {
            return;
        }

        $expressionObject->setData(
            'expression',
            (string) $expressionObject->getData('expression') . ' + (%s)',
        );
        $arguments = $expressionObject->getData('arguments');
        if (!is_array($arguments)) {
            $arguments = [];
        }
        $arguments[] = $adapter->getCheckSql(
            $adapter->prepareSqlCondition('main_table.bs_customer_bal_total_refunded', ['null' => null]),
            '0',
            sprintf(
                'main_table.bs_customer_bal_total_refunded - %s - %s',
                $adapter->getIfNullSql('main_table.base_tax_refunded', 0),
                $adapter->getIfNullSql('main_table.base_shipping_refunded', 0),
            ),
        );
        $expressionObject->setData('arguments', $arguments);
    }

    /**
     * Return funds to store credit.
     */
    #[Maho\Config\Observer(
        'order_cancel_after',
        area: 'adminhtml',
        id: 'enterprise_customerbalance_return_funds_to_store_credit',
    )]
    public function returnFundsToStoreCredit(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }

        $balance = (float) $order->getBaseCustomerBalanceAmount();
        $customerId = (int) $order->getCustomerId();
        if ($customerId && $balance > 0) {
            $this->_getBalanceModel()
                ->setCustomerId($customerId)
                ->setWebsiteId((int) Mage::app()->getStore($order->getStoreId())->getWebsiteId())
                ->setAmountDelta($balance)
                ->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_REVERTED)
                ->setOrder($order)
                ->save();
        }

        return $this;
    }

    /**
     * Set virtual store credit amount to quote when editing an order.
     */
    #[Maho\Config\Observer(
        'sales_convert_order_to_quote',
        id: 'enterprise_customerbalance_set_virtual_amount_to_quote',
    )]
    public function setBaseCustomerBalanceVirtualAmountToQuote(Maho\Event\Observer $observer): static
    {
        $event = $observer->getEvent();
        $order = $event?->getData('order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        if (!$order->getReordered()
            && (float) $order->getBaseCustomerBalanceAmount() >= Mage_Sales_Helper_Data::PRECISION_VALUE
        ) {
            $quote = $event?->getData('quote');
            if (!$quote instanceof Mage_Sales_Model_Quote) {
                return $this;
            }

            $quote->setUseCustomerBalance(true);
            $quote->setBaseCustomerBalanceVirtualAmount(
                (float) $quote->getBaseCustomerBalanceVirtualAmount()
                + (float) $order->getBaseCustomerBalanceAmount(),
            );
        }

        return $this;
    }

    protected function _getBalanceModel(): Enterprise_CustomerBalance_Model_Balance
    {
        $balance = Mage::getModel('enterprise_customerbalance/balance');
        if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance) {
            throw new Mage_Core_Exception('Customer balance model is unavailable.');
        }
        return $balance;
    }
}
