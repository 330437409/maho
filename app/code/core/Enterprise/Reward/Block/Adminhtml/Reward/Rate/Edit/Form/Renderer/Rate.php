<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate form field (element) renderer
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate_Edit_Form_Renderer_Rate extends Mage_Adminhtml_Block_Template implements Maho\Data\Form\Element\Renderer\RendererInterface
{
    protected ?Maho\Data\Form\Element\AbstractElement $_element = null;

    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/reward/rate/form/renderer/rate.phtml');
    }

    public function setElement(Maho\Data\Form\Element\AbstractElement $element): static
    {
        $this->_element = $element;
        return $this;
    }

    public function getElement(): ?Maho\Data\Form\Element\AbstractElement
    {
        return $this->_element;
    }

    #[\Override]
    public function render(Maho\Data\Form\Element\AbstractElement $element): string
    {
        $this->setElement($element);
        return $this->toHtml();
    }

    public function getRate(): Enterprise_Reward_Model_Reward_Rate
    {
        $rate = $this->getData('rate');
        if (!$rate instanceof Enterprise_Reward_Model_Reward_Rate) {
            throw new Mage_Core_Exception('Reward rate is unavailable.');
        }
        return $rate;
    }

    public function setRate(Enterprise_Reward_Model_Reward_Rate $rate): static
    {
        return $this->setData('rate', $rate);
    }

    /**
     * Get value index in element object.
     */
    public function getValueIndex(): string
    {
        return (string) $this->getElement()?->getData('value_index');
    }

    /**
     * Return value by given value index in element object.
     */
    public function getValue(): int|float|string|null
    {
        $value = $this->getRate()->getData($this->getValueIndex());
        return is_int($value) || is_float($value) || is_string($value) ? $value : null;
    }

    /**
     * Return equal value index in element object.
     */
    public function getEqualValueIndex(): string
    {
        return (string) $this->getElement()?->getData('equal_value_index');
    }

    /**
     * Return value by given equal value index in element object.
     */
    public function getEqualValue(): int|float|string|null
    {
        $value = $this->getRate()->getData($this->getEqualValueIndex());
        return is_int($value) || is_float($value) || is_string($value) ? $value : null;
    }
}
