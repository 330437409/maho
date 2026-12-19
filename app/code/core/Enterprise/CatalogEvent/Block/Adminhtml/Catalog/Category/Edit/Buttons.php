<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events edit form category selector
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Catalog_Category_Edit_Buttons extends Mage_Adminhtml_Block_Catalog_Category_Abstract
{
    /**
     * Retrieve category event
     */
    public function getEvent(): ?Enterprise_CatalogEvent_Model_Event
    {
        if (!$this->hasData('event')) {
            $collection = Mage::getModel('enterprise_catalogevent/event')->getCollection()
                ->addFieldToFilter('category_id', $this->getCategoryId());

            $event = $collection->getFirstItem();
            $this->setData('event', $event);
        }

        $event = $this->getData('event');
        return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
    }

    /**
     * Add buttons on category edit page
     */
    public function addButtons(): static
    {
        $category = $this->getCategory();
        if (Mage::helper('enterprise_catalogevent')->isEnabled()
            && Mage::getSingleton('admin/session')->isAllowed('catalog/events')
            && $this->getCategoryId()
            && $category
            && $category->getLevel() > 1
        ) {
            $parentBlock = $this->getParentBlock();
            $formBlock = $parentBlock?->getChild('form');
            $event = $this->getEvent();
            if ($event && $event->getId()) {
                $url = $this->helper('adminhtml')->getUrl('*/catalog_event/edit', [
                    'id' => $event->getId(),
                    'category' => 1,
                ]);
                if ($formBlock instanceof Mage_Adminhtml_Block_Catalog_Category_Edit_Form && $url) {
                    $formBlock->addAdditionalButton('edit_event', [
                        'label' => Mage::helper('enterprise_catalogevent')->__('Edit Event...'),
                        'class' => 'save',
                        'onclick' => 'setLocation(\'' . $url . '\')',
                    ]);
                }
            } else {
                $url = $this->helper('adminhtml')->getUrl('*/catalog_event/new', [
                    'category_id' => $this->getCategoryId(),
                    'category' => 1,
                ]);
                if ($formBlock instanceof Mage_Adminhtml_Block_Catalog_Category_Edit_Form && $url) {
                    $formBlock->addAdditionalButton('add_event', [
                        'label' => Mage::helper('enterprise_catalogevent')->__('Add Event...'),
                        'class' => 'add',
                        'onclick' => 'setLocation(\'' . $url . '\')',
                    ]);
                }
            }
        }
        return $this;
    }
}
