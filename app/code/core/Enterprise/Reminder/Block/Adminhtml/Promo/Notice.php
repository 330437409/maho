<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder adminhtml promo rules notice block
 */
class Enterprise_Reminder_Block_Adminhtml_Promo_Notice extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        $salesRule = Mage::registry('current_promo_quote_rule');
        if ($salesRule instanceof Mage_SalesRule_Model_Rule) {
            $resource = Mage::getResourceModel('enterprise_reminder/rule');
            if ($resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
                $count = $resource->getAssignedRulesCount((int) $salesRule->getId());
                if ($count > 0) {
                    $confirm = Mage::helper('core')->jsQuoteEscape(
                        Mage::helper('enterprise_reminder')->__(
                            'This rule is assigned to %s automated reminder rule(s). Deleting this rule will automatically unassign it.',
                            $count,
                        ),
                    );
                    $block = $this->getLayout()?->getBlock('promo_quote_edit');
                    if ($block instanceof Mage_Adminhtml_Block_Promo_Quote_Edit) {
                        $block->updateButton(
                            'delete',
                            'onclick',
                            'deleteConfirm(\'' . $confirm . '\', \'' . $block->getDeleteUrl() . '\')',
                        );
                    }
                }
            }
        }

        return parent::_prepareLayout();
    }
}
