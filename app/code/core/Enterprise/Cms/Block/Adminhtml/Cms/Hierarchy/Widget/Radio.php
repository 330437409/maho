<?php

/**
 * CMS Pages hierarchy widget store view radio block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Widget_Radio extends Mage_Adminhtml_Block_Template
{
    protected ?string $_uniqueId = null;

    /**
     * @var array<string, mixed>
     */
    protected array $_params = [];

    /**
     * @var list<array{label: string, value: int|string}>
     */
    protected array $_allStoreViews = [];

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/cms/hierarchy/widget/radio.phtml');
    }

    /**
     * @return list<array{label: string, value: int|string}>
     */
    public function getAllStoreViews(): array
    {
        if ($this->_allStoreViews === []) {
            $storeModel = Mage::getSingleton('adminhtml/system_store');
            $storeValues = $storeModel instanceof Mage_Adminhtml_Model_System_Store
                ? $storeModel->getStoreValuesForForm(false, true)
                : [];
            foreach ($storeValues as $view) {
                $value = $view['value'];
                if (is_array($value)) {
                    if ($value === []) {
                        continue;
                    }
                    foreach ($value as $store) {
                        if (is_array($store) && isset($store['label'], $store['value'])) {
                            $this->_allStoreViews[] = [
                                'label' => (string) $store['label'],
                                'value' => $store['value'],
                            ];
                        }
                    }
                } else {
                    $this->_allStoreViews[] = [
                        'label' => (string) ($view['label'] ?? ''),
                        'value' => $value ?? 0,
                    ];
                }
            }
        }

        return $this->_allStoreViews;
    }

    /**
     * @return list<array{label: string, value: int|string}>
     */
    public function getAllStoreViewsList(): array
    {
        $allStoreViews = $this->getAllStoreViews();
        $storeViews = [];
        if ($allStoreViews !== []) {
            $storeViews[] = $allStoreViews[0];
        }

        $storeModel = Mage::getSingleton('adminhtml/system_store');
        $collections = $storeModel instanceof Mage_Adminhtml_Model_System_Store
            ? $storeModel->getStoreCollection()
            : [];
        foreach ($collections as $store) {
            $storeViews[] = [
                'label' => (string) $store->getName(),
                'value' => (int) $store->getId(),
            ];
        }

        return $storeViews;
    }

    /**
     * @return list<int|string>
     */
    public function getAllStoreViewIds(): array
    {
        $ids = [];
        foreach ($this->getAllStoreViews() as $view) {
            $ids[] = $view['value'];
        }
        return $ids;
    }

    public function getUniqHash(): ?string
    {
        if ($this->getUniqId() !== null) {
            $parts = explode('_', (string) $this->getUniqId());
            return $parts[1] ?? (string) $this->getUniqId();
        }
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getParameters(): array
    {
        if ($this->_params === []) {
            $this->_params = [];
            $widget = Mage::registry('current_widget_instance');
            if ($widget instanceof Mage_Widget_Model_Widget_Instance) {
                $this->_params = $widget->getWidgetParameters();
            } else {
                $layout = $this->getLayout();
                $block = $layout?->getBlock('wysiwyg_widget.options');
                if ($block && method_exists($block, 'getWidgetValues')) {
                    $values = $block->getWidgetValues();
                    if (is_array($values)) {
                        $this->_params = $values;
                    }
                }
            }
        }
        return $this->_params;
    }

    public function getParamValue(string $key): string
    {
        $params = $this->getParameters();
        $value = $params[$key] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }

    public function getLabelByNodeId(mixed $nodeId): string
    {
        if ($nodeId) {
            $node = Mage::getModel('enterprise_cms/hierarchy_node');
            if ($node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $node->load($nodeId);
                if ($node->getId()) {
                    return (string) $node->getLabel();
                }
            }
        }
        return '';
    }
}
