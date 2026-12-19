<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Dynamic attributes Form Block
 */
class Enterprise_Rma_Block_Form extends Mage_Core_Block_Template
{
    /**
     * Name of the block in layout update xml file
     */
    protected string $_xmlBlockName = 'enterprise_rma_item_form_template';

    /**
     * Class path of Form Model
     */
    protected string $_formModelPath = 'enterprise_rma/item_form';

    /**
     * Array of attribute renderers data keyed by attribute front-end type
     *
     * @var array<string, array{block: string, template: string}>
     */
    protected array $_renderBlockTypes = [];

    /**
     * Array of renderer blocks keyed by attribute front-end type
     *
     * @var array<string, Enterprise_Rma_Block_Form_Renderer_Abstract|false>
     */
    protected array $_renderBlocks = [];

    /**
     * EAV Form Type code
     */
    protected ?string $_formCode = null;

    /**
     * Entity model class type for new entity object
     */
    protected ?string $_entityModelClass = null;

    /**
     * Entity type instance
     */
    protected ?Mage_Eav_Model_Entity_Type $_entityType = null;

    /**
     * EAV form instance
     */
    protected ?Mage_Eav_Model_Form $_form = null;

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

    public function getStore(): Mage_Core_Model_Store
    {
        $store = $this->getData('store');
        return $store instanceof Mage_Core_Model_Store ? $store : Mage::app()->getStore();
    }

    public function setStore(Mage_Core_Model_Store $store): static
    {
        return $this->setData('store', $store);
    }

    /**
     * Add custom renderer block and template for rendering EAV entity attributes
     */
    public function addRenderer(string $type, string $block, string $template): static
    {
        $this->_renderBlockTypes[$type] = [
            'block'    => $block,
            'template' => $template,
        ];

        return $this;
    }

    /**
     * Try to get EAV Form Template Block and get renderers from it
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        if (empty($this->_xmlBlockName)) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Current module XML block name is undefined'));
        }
        if (empty($this->_formModelPath)) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Current module form model pathname is undefined'));
        }

        $template = $this->getLayout()?->getBlock($this->_xmlBlockName);
        if ($template instanceof Enterprise_Rma_Block_Form_Template) {
            foreach ($template->getRenderers() as $type => $data) {
                $this->addRenderer($type, $data['block'], $data['template']);
            }
        }
        return parent::_prepareLayout();
    }

    /**
     * Return attribute renderer by frontend input type
     */
    public function getRenderer(string $type): Enterprise_Rma_Block_Form_Renderer_Abstract|false
    {
        if (!isset($this->_renderBlocks[$type])) {
            $block = false;
            if (isset($this->_renderBlockTypes[$type])) {
                $data = $this->_renderBlockTypes[$type];
                $created = $this->getLayout()?->createBlock($data['block']);
                if ($created instanceof Enterprise_Rma_Block_Form_Renderer_Abstract) {
                    $created->setTemplate($data['template']);
                    $block = $created;
                }
            }
            $this->_renderBlocks[$type] = $block;
        }
        return $this->_renderBlocks[$type];
    }

    /**
     * Set Entity object
     */
    public function setEntity(Mage_Core_Model_Abstract $entity): static
    {
        $this->_entity = $entity;
        return $this;
    }

    /**
     * Set entity model class for new object
     */
    public function setEntityModelClass(string $model): static
    {
        $this->_entityModelClass = $model;
        return $this;
    }

    /**
     * Set Entity type if entity model entity type is not defined or is different
     */
    public function setEntityType(int|string|Mage_Eav_Model_Entity_Type $entityType): static
    {
        $resolved = $entityType instanceof Mage_Eav_Model_Entity_Type
            ? $entityType
            : Mage::getSingleton('eav/config')->getEntityType($entityType);
        if (!$resolved instanceof Mage_Eav_Model_Entity_Type) {
            throw new Mage_Core_Exception('Unable to resolve entity type.');
        }
        $this->_entityType = $resolved;
        return $this;
    }

    /**
     * Return Entity object
     */
    public function getEntity(): ?Mage_Core_Model_Abstract
    {
        if ($this->_entity === null && $this->_entityModelClass) {
            $entity = Mage::getModel($this->_entityModelClass);
            if ($entity instanceof Mage_Core_Model_Abstract) {
                $this->_entity = $entity;
            }
        }
        return $this->_entity;
    }

    /**
     * Set EAV entity form instance
     */
    public function setForm(Mage_Eav_Model_Form $form): static
    {
        $this->_form = $form;
        return $this;
    }

    /**
     * Set EAV entity Form code
     */
    public function setFormCode(string $code): static
    {
        $this->_formCode = $code;
        return $this;
    }

    /**
     * Return EAV entity Form instance
     */
    public function getForm(): Mage_Eav_Model_Form
    {
        if ($this->_form === null) {
            $form = Mage::getModel($this->_formModelPath);
            if (!$form instanceof Mage_Eav_Model_Form) {
                throw new Mage_Core_Exception('Invalid form model.');
            }
            $form->setFormCode($this->_formCode ?? 'default');
            $entity = $this->getEntity();
            if ($entity) {
                $form->setEntity($entity);
            }
            if ($this->_entityType) {
                $form->setEntityType($this->_entityType);
            }
            $form->initDefaultValues();
            $this->_form = $form;
        }
        return $this->_form;
    }

    /**
     * Check EAV entity form has User defined attributes
     */
    public function hasUserDefinedAttributes(): bool
    {
        return count($this->getUserDefinedAttributes()) > 0;
    }

    /**
     * Return array of user defined attributes
     *
     * @return array<string, Mage_Eav_Model_Attribute>
     */
    public function getUserDefinedAttributes(): array
    {
        $attributes = [];
        $excludeFileAttributes = (bool) $this->getData('exclude_file_attributes');
        foreach ($this->getForm()->getUserAttributes() ?? [] as $attribute) {
            if ($excludeFileAttributes && in_array($attribute->getFrontendInput(), ['image', 'file'])) {
                continue;
            }
            if ($attribute->getIsVisible()) {
                $attributes[(string) $attribute->getAttributeCode()] = $attribute;
            }
        }
        return $attributes;
    }

    /**
     * Render attribute row and return HTML
     */
    public function getAttributeHtml(Mage_Eav_Model_Attribute $attribute): string|false
    {
        $type = (string) $attribute->getFrontendInput();
        $block = $this->getRenderer($type);
        if ($block) {
            $block->setAttributeObject($attribute)
                ->setEntity($this->getEntity())
                ->setFieldIdFormat($this->_fieldIdFormat)
                ->setFieldNameFormat($this->_fieldNameFormat);
            return $block->toHtml();
        }
        return false;
    }

    /**
     * Set format for HTML elements id attribute
     */
    public function setFieldIdFormat(string $format): static
    {
        $this->_fieldIdFormat = $format;
        return $this;
    }

    /**
     * Set format for HTML elements name attribute
     */
    public function setFieldNameFormat(string $format): static
    {
        $this->_fieldNameFormat = $format;
        return $this;
    }

    /**
     * Check is show HTML container
     */
    public function isShowContainer(): bool
    {
        if ($this->hasData('show_container')) {
            return (bool) $this->getData('show_container');
        }
        return true;
    }
}
