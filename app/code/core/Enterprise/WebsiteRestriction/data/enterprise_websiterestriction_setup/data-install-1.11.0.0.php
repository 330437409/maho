<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

$cmsPages = [
    [
        'title' => '503 Service Unavailable',
        'identifier' => 'service-unavailable',
        'content' => '<div class="page-title"><h1>We\'re Offline...</h1></div>
<p>...but only for just a bit. We\'re working to make the Magento Enterprise Demo a better place for you!</p>',
        'is_active' => '1',
        'stores' => [0],
        'sort_order' => 0,
        'root_template' => 'one_column',
    ],
    [
        'title' => 'Welcome to our Exclusive Online Store',
        'identifier' => 'private-sales',
        'content' => '<div class="private-sales-index">
<div class="box">
<div class="content">
<h1>Welcome to our Exclusive Online Store</h1>
<p>If you are a registered member, please <a href="{{store url="customer/account/login"}}">log in here</a>.</p>
<p class="description">Magento is the leading hub for exclusive specialty items for all your home, apparel and entertainment needs!</p>
</div>
</div>
</div>',
        'is_active' => '1',
        'stores' => [0],
        'sort_order' => 0,
        'root_template' => 'one_column',
    ],
];

foreach ($cmsPages as $data) {
    $page = Mage::getModel('cms/page');
    $page->load($data['identifier'], 'identifier');
    if (!$page->getId()) {
        $page->setData($data);
        $page->save();
    }
}
