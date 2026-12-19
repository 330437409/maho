<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner chooser controller for CMS WYSIWYG
 */
class Enterprise_Banner_Adminhtml_Banner_WidgetController extends Mage_Adminhtml_Controller_Action
{
    #[Maho\Config\Route('/admin/banner_widget/chooser')]
    public function chooserAction(): void
    {
        $request = $this->getRequest();
        $uniqId = $request ? (string) $request->getParam('uniq_id') : '';
        $bannersGrid = $this->getLayout()->createBlock(
            'enterprise_banner/adminhtml_widget_chooser',
            '',
            ['id' => $uniqId],
        );
        if ($bannersGrid instanceof Enterprise_Banner_Block_Adminhtml_Widget_Chooser) {
            $this->getResponse()->setBody($bannersGrid->toHtml());
        }
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('cms/widget_instance');
    }
}
