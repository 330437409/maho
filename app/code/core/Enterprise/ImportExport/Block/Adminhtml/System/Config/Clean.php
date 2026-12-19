<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Clean now import/export file history button renderer
 */
class Enterprise_ImportExport_Block_Adminhtml_System_Config_Clean extends Mage_Adminhtml_Block_System_Config_Form_Field
{
    #[\Override]
    public function render(Maho\Data\Form\Element\AbstractElement $element): string
    {
        $element->unsetData('scope');
        $element->unsetData('can_use_website_value');
        $element->unsetData('can_use_default_value');
        return parent::render($element);
    }

    #[\Override]
    protected function _getElementHtml(Maho\Data\Form\Element\AbstractElement $element): string
    {
        $request = $this->getRequest();
        $url = $this->getUrl('*/scheduled_operation/logClean', [
            'section' => $request ? $request->getParam('section') : null,
        ]);
        $button = $this->getLayout()->createBlock('adminhtml/widget_button');
        if (!$button instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        $button->setData([
            'id' => 'clean_now',
            'label' => Mage::helper('enterprise_importexport')->__('Clean Now'),
            'onclick' => 'setLocation(\'' . $url . '\')',
        ]);
        return $button->toHtml();
    }
}
