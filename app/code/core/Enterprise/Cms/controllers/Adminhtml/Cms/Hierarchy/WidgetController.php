<?php

/**
 * Adminhtml widget controller for hierarchy node link plugin.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Adminhtml_Cms_Hierarchy_WidgetController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'cms/widget_instance';

    #[Maho\Config\Route('/admin/cms_hierarchy_widget/chooser')]
    public function chooserAction(): void
    {
        $request = $this->getRequest();
        $uniqId = $request?->getParam('uniq_id');
        $block = $this->getLayout()->createBlock(
            'enterprise_cms/adminhtml_cms_hierarchy_widget_chooser',
            '',
            ['id' => is_scalar($uniqId) ? (string) $uniqId : ''],
        );
        if (!$block instanceof Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Widget_Chooser) {
            return;
        }
        $scope = $request?->getParam('scope');
        $block->setScope(is_string($scope) ? $scope : null);
        $block->setScopeId((int) $request?->getParam('scope_id'));
        $this->getResponse()->setBody($block->getTreeHtml());
    }
}
