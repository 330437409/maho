<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/** @var Enterprise_CatalogEvent_Model_Resource_Setup $this */
$installer = $this;

$installer->addAttribute('quote_item', 'event_id', [
    'type' => Maho\Db\Ddl\Table::TYPE_INTEGER,
]);
$installer->addAttribute('order_item', 'event_id', [
    'type' => Maho\Db\Ddl\Table::TYPE_INTEGER,
]);

$cmsBlock = [
    'title'      => 'Catalog Events Lister',
    'identifier' => 'catalog_events_lister',
    'content'    => '{{block type="enterprise_catalogevent/event_lister" name="catalog.event.lister" template="catalogevent/lister.phtml"}}',
    'is_active'  => 1,
    'stores'     => [0],
];

/** @var Mage_Cms_Model_Block $block */
$block = Mage::getModel('cms/block');
$block->load('catalog_events_lister', 'identifier');
if (!$block->getId()) {
    $block->setData($cmsBlock)->save();
}
