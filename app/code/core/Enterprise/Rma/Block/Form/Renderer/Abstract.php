<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attribute form renderer abstract block
 */
abstract class Enterprise_Rma_Block_Form_Renderer_Abstract extends Mage_Core_Block_Template
{
    /**
     * Attribute instance
     */
    protected ?Mage_Eav_Model_Attribute $_attribute = null;

    /**
     * EAV Entity Model
     */
    protected ?Mage_Core_Model_Abstract $_entity = null;

    /**
     * Format for HTML elements id attribute
     */
    protected string $_fieldIdFormat = '%1$s';

    /**
     * Format for HTML elements name attribute
     */
    protected string $_fieldNameFormat = '%1$s';

    /**
     * Set attribute instance
     */
    public function setAttributeObject(Mage_Eav_Model_Attribute $attribute): static
    {
        $this->_attribute = $attribute;
        return $this;
    }

    /**
     * Return Attribute instance
     */
    public function getAttributeObject(): Mage_Eav_Model_Attribute
    {
        if (!$this->_attribute) {
            throw new Mage_Core_Exception('Attribute object is undefined.');
        }
        return $this->_attribute;
    }

    /**
     * Set Entity object
     */
    public function setEntity(?Mage_Core_Model_Abstract $entity): static
    {
        $this->_entity = $entity;
        return $this;
    }

    /**
     * Return Entity object
     */
    public function getEntity(): Mage_Core_Model_Abstract
    {
        if (!$this->_entity) {
            throw new Mage_Core_Exception('Entity object is undefined.');
        }
        return $this->_entity;
    }

    /**
     * Return Data Form Filter or false
     */
    protected function _getFormFilter(): \Maho\Data\Form\Filter\FilterInterface|false
    {
        $filterCode = $this->getAttributeObject()->getInputFilter();
        if ($filterCode) {
            $filterClass = '\Maho\Data\Form\Filter\\' . ucfirst((string) $filterCode);
            if ($filterCode === 'date') {
                $format = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
                return new $filterClass($format);
            }
            return new $filterClass();
        }
        return false;
    }

    /**
     * Apply output filter to value
     */
    protected function _applyOutputFilter(?string $value): ?string
    {
        $filter = $this->_getFormFilter();
        if ($filter) {
            $value = $filter->outputFilter($value);
        }
        return $value;
    }

    /**
     * Return validate class by attribute input validation rule
     */
    protected function _getInputValidateClass(): string|false
    {
        $validateRules = $this->getAttributeObject()->getValidateRules();
        if (empty($validateRules['input_validation'])) {
            return false;
        }
        return match ($validateRules['input_validation']) {
            'alphanumeric' => 'validate-alphanum',
            'numeric'      => 'validate-digits',
            'alpha'        => 'validate-alpha',
            'email'        => 'validate-email',
            'url'          => 'validate-url',
            default        => false,
        };
    }

    /**
     * Return array of validate classes
     *
     * @return list<string>
     */
    protected function _getValidateClasses(bool $withRequired = true): array
    {
        $classes = [];
        if ($withRequired && $this->isRequired()) {
            $classes[] = 'required-entry';
        }
        $inputRuleClass = $this->_getInputValidateClass();
        if ($inputRuleClass) {
            $classes[] = $inputRuleClass;
        }
        return $classes;
    }

    /**
     * Return original entity value
     */
    public function getValue(): mixed
    {
        return $this->getEntity()->getData((string) $this->getAttributeObject()->getAttributeCode());
    }

    /**
     * Return HTML id for element
     */
    public function getHtmlId(?string $index = null): string
    {
        $format = $this->_fieldIdFormat;
        if ($index !== null) {
            $format .= '_%2$s';
        }
        return sprintf($format, (string) $this->getAttributeObject()->getAttributeCode(), $index);
    }

    /**
     * Return HTML field name for element
     */
    public function getFieldName(?string $index = null): string
    {
        $format = $this->_fieldNameFormat;
        if ($index !== null) {
            $format .= '[%2$s]';
        }
        return sprintf($format, (string) $this->getAttributeObject()->getAttributeCode(), $index);
    }

    /**
     * Return HTML class attribute value
     */
    public function getHtmlClass(): string
    {
        $classes = $this->_getValidateClasses(true);
        return empty($classes) ? '' : ' ' . implode(' ', $classes);
    }

    /**
     * Check is attribute value required
     */
    public function isRequired(): bool
    {
        return (bool) $this->getAttributeObject()->getIsRequired();
    }

    /**
     * Return attribute label
     */
    public function getLabel(): ?string
    {
        return $this->getAttributeObject()->getStoreLabel();
    }

    /**
     * Set format for HTML element(s) id attribute
     */
    public function setFieldIdFormat(string $format): static
    {
        $this->_fieldIdFormat = $format;
        return $this;
    }

    /**
     * Set format for HTML element(s) name attribute
     */
    public function setFieldNameFormat(string $format): static
    {
        $this->_fieldNameFormat = $format;
        return $this;
    }
}
