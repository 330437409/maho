<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Order archive observer model
 */
class Enterprise_SalesArchive_Model_Observer
{
    protected Enterprise_SalesArchive_Model_Archive $_archive;
    protected Enterprise_SalesArchive_Model_Config $_config;

    public function __construct()
    {
        $archive = Mage::getModel('enterprise_salesarchive/archive');
        if (!$archive instanceof Enterprise_SalesArchive_Model_Archive) {
            throw new Mage_Core_Exception('Unable to load sales archive model.');
        }
        $this->_archive = $archive;

        $config = Mage::getSingleton('enterprise_salesarchive/config');
        if (!$config instanceof Enterprise_SalesArchive_Model_Config) {
            throw new Mage_Core_Exception('Unable to load sales archive config model.');
        }
        $this->_config = $config;
    }

    /**
     * Archive order by cron
     */
    #[Maho\Config\CronJob('enterprise_salesarchive_archive_orders', schedule: '0 0 * * *')]
    public function archiveOrdersByCron(): void
    {
        if ($this->_config->isArchiveActive()) {
            $this->_archive->archiveOrders();
        }
    }

    /**
     * Mark sales object as archived and set back urls for them
     */
    #[Maho\Config\Observer('sales_order_load_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_salesarchive_sales_object_after_load')]
    #[Maho\Config\Observer('sales_order_invoice_load_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_salesarchive_sales_object_after_load')]
    #[Maho\Config\Observer('sales_order_shipment_load_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_salesarchive_sales_object_after_load')]
    #[Maho\Config\Observer('sales_order_creditmemo_load_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_salesarchive_sales_object_after_load')]
    public function salesObjectAfterLoad(Maho\Event\Observer $observer): void
    {
        if (!$this->_config->isArchiveActive()) {
            return;
        }
        $object = $observer->getEvent()?->getData('data_object');
        if (!$object instanceof Maho\DataObject) {
            return;
        }
        $archiveEntity = $this->_archive->detectArchiveEntity($object);

        if (!$archiveEntity) {
            return;
        }
        $ids = $this->_archive->getIdsInArchive($archiveEntity, (string) $object->getId());
        $object->setData('is_archived', !empty($ids));

        if ($object->getData('is_archived')) {
            $helper = Mage::helper('adminhtml');
            if ($helper instanceof Mage_Adminhtml_Helper_Data) {
                $object->setData('back_url', $helper->getUrl('adminhtml/sales_archive/' . $archiveEntity . 's'));
            }
        } elseif ($object->getData('is_moveable') !== false) {
            $object->setData(
                'is_moveable',
                in_array($object->getData('status'), $this->_config->getArchiveOrderStatuses(), true),
            );
        }
    }

    /**
     * Observes grid records update and depends on data updates records in grid too
     */
    #[Maho\Config\Observer('sales_order_resource_update_grid_records', type: 'singleton', id: 'enterprise_salesarchive_grid_records')]
    #[Maho\Config\Observer('sales_order_invoice_resource_update_grid_records', type: 'singleton', id: 'enterprise_salesarchive_grid_records')]
    #[Maho\Config\Observer('sales_order_shipment_resource_update_grid_records', type: 'singleton', id: 'enterprise_salesarchive_grid_records')]
    #[Maho\Config\Observer('sales_order_creditmemo_resource_update_grid_records', type: 'singleton', id: 'enterprise_salesarchive_grid_records')]
    public function salesUpdateGridRecords(Maho\Event\Observer $observer): void
    {
        if (!$this->_config->isArchiveActive()) {
            return;
        }

        $proxy = $observer->getEvent()?->getData('proxy');
        if (!$proxy instanceof Maho\DataObject) {
            return;
        }

        $resource = $proxy->getData('resource');
        if (!is_object($resource)) {
            return;
        }
        $archiveEntity = $this->_archive->detectArchiveEntity($resource);

        if (!$archiveEntity) {
            return;
        }

        $ids = $proxy->getData('ids');
        if (!is_array($ids)) {
            $ids = $ids === null ? [] : [$ids];
        }
        $idsInArchive = $this->_archive->getIdsInArchive($archiveEntity, $ids);
        // Exclude archive records from default grid rows update
        $ids = array_diff($ids, $idsInArchive);
        // Check for newly created shipments, creditmemos, invoices
        if ($archiveEntity != Enterprise_SalesArchive_Model_Archive::ORDER && !empty($ids)) {
            $relatedIds = $this->_archive->getRelatedIds($archiveEntity, $ids);
            $ids = array_diff($ids, $relatedIds);
            $idsInArchive = array_merge($idsInArchive, $relatedIds);
        }

        $proxy->setData('ids', $ids);

        if (!empty($idsInArchive)) {
            $this->_archive->updateGridRecords($archiveEntity, $idsInArchive);
        }
    }

    /**
     * Add archived orders to order grid collection select
     */
    #[Maho\Config\Observer('sales_order_grid_collection_load_before', area: 'adminhtml', type: 'singleton', id: 'enterprise_salesarchive_append_grid_collection')]
    public function appendGridCollection(Maho\Event\Observer $observer): void
    {
        $collection = $observer->getEvent()?->getData('order_grid_collection');
        if (!$collection instanceof Mage_Sales_Model_Resource_Order_Grid_Collection) {
            return;
        }
        if ($collection instanceof Enterprise_SalesArchive_Model_Resource_Order_Collection
            || !$collection->getIsCustomerMode()
        ) {
            return;
        }

        $collectionSelect = $collection->getSelect();
        if (!$collectionSelect instanceof Maho\Db\Select) {
            return;
        }
        $cloneSelect = clone $collectionSelect;

        $resource = Mage::getResourceModel('enterprise_salesarchive/order_collection');
        if (!$resource instanceof Enterprise_SalesArchive_Model_Resource_Order_Collection) {
            return;
        }
        $union = $resource->getOrderGridArchiveSelect($cloneSelect);

        $unionParts = [$cloneSelect, $union];

        $collectionSelect->reset();
        $collectionSelect->union($unionParts, Maho\Db\Select::SQL_UNION_ALL);
    }

    /**
     * Replaces redirects to orders list page onto archive orders list page redirects when mass action performed from
     * archive orders list page
     */
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_shipment_massprintshippinglabel', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_pdfshipments', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_pdfinvoices', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_pdfcreditmemos', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_pdfdocs', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_masshold', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_massunhold', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    #[Maho\Config\Observer('controller_action_postdispatch_adminhtml_sales_order_masscancel', type: 'singleton', id: 'enterprise_salesarchive_replace_sales_order_redirect')]
    public function replaceSalesOrderRedirect(Maho\Event\Observer $observer): void
    {
        $controller = $observer->getEvent()?->getData('controller_action');
        if (!$controller instanceof Mage_Adminhtml_Controller_Action) {
            return;
        }
        $response = $controller->getResponse();
        $request = $controller->getRequest();

        if (!$response || !$request || !$response->isRedirect()
            || (string) $request->getParam('origin') !== 'archive'
        ) {
            return;
        }

        $response->setRedirect($controller->getUrl('*/sales_archive/orders'));
    }
}
