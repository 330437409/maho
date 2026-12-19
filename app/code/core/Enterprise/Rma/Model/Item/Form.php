<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Form Model
 */
class Enterprise_Rma_Model_Item_Form extends Mage_Eav_Model_Form
{
    /**
     * Current module pathname
     */
    #[\Override]
    protected string $_moduleName = 'enterprise_rma';

    /**
     * Current EAV entity type code
     */
    #[\Override]
    protected string $_entityTypeCode = 'rma_item';

    /**
     * Get EAV Entity Form Attribute Collection
     */
    #[\Override]
    protected function _getFormAttributeCollection(): Mage_Eav_Model_Resource_Form_Attribute_Collection
    {
        $collection = Mage::getResourceModel($this->_moduleName . '/item_form_attribute_collection');
        if (!$collection instanceof Mage_Eav_Model_Resource_Form_Attribute_Collection) {
            throw new RuntimeException('The form attribute collection must extend Mage_Eav_Model_Resource_Form_Attribute_Collection.');
        }
        return $collection;
    }

    /**
     * Validate data array and return true or array of errors
     *
     * @param array<string, mixed> $data
     * @return true|list<string>
     */
    #[\Override]
    public function validateData(array $data): true|array
    {
        $errors = [];
        foreach ($this->getAttributes() as $attribute) {
            if ($attribute->getAttributeCode() === 'reason_other') {
                continue;
            }
            if ($this->_isAttributeOmitted($attribute)) {
                continue;
            }
            $dataModel = $this->_getAttributeDataModel($attribute);
            $dataModel->setExtractedData($data);
            $data[$attribute->getAttributeCode()] ??= null;
            $result = $dataModel->validateValue($data[$attribute->getAttributeCode()]);
            if ($result !== true) {
                $errors = array_merge($errors, $result);
            }
        }

        if (count($errors) === 0) {
            return true;
        }

        return $errors;
    }
}
