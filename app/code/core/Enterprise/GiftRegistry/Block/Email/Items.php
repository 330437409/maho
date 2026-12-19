<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Update email template gift registry items block
 */
class Enterprise_GiftRegistry_Block_Email_Items extends Mage_Core_Block_Template
{
    /**
     * Return current gift registry entity
     */
    public function getEntity(): ?Enterprise_GiftRegistry_Model_Entity
    {
        $entity = $this->getData('entity');
        return $entity instanceof Enterprise_GiftRegistry_Model_Entity ? $entity : null;
    }

    /**
     * Return list of gift registry items
     *
     * @return list<Enterprise_GiftRegistry_Model_Item>
     */
    public function getItems(): array
    {
        $entity = $this->getEntity();
        if (!$entity) {
            return [];
        }
        $items = [];
        foreach ($entity->getItemsCollection() as $item) {
            if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * Count gift registry items in last order
     */
    public function getQtyOrdered(Enterprise_GiftRegistry_Model_Item $item): float
    {
        $entity = $this->getEntity();
        if (!$entity) {
            return 0.0;
        }
        $updatedQty = $entity->getUpdatedQty();
        if (is_array($updatedQty) && !empty($updatedQty[$item->getId()]['ordered'])) {
            return (float) $updatedQty[$item->getId()]['ordered'];
        }
        return 0.0;
    }

    /**
     * Return gift registry entity remained item qty
     */
    public function getRemainedQty(Enterprise_GiftRegistry_Model_Item $item): float
    {
        $qty = ((float) $item->getQty() - $this->getQtyFulfilled($item));
        return $qty > 0 ? $qty : 0.0;
    }

    /**
     * Return gift registry entity item qty
     */
    public function getQty(Enterprise_GiftRegistry_Model_Item $item): float
    {
        return (float) $item->getQty();
    }

    /**
     * Return gift registry entity item fulfilled qty
     */
    public function getQtyFulfilled(Enterprise_GiftRegistry_Model_Item $item): float
    {
        $entity = $this->getEntity();
        $updatedQty = $entity?->getUpdatedQty();
        if (is_array($updatedQty) && !empty($updatedQty[$item->getId()]['fulfilled'])) {
            return (float) $updatedQty[$item->getId()]['fulfilled'];
        }
        return (float) $item->getQtyFulfilled();
    }
}
