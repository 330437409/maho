<?php

/**
 * CMS Hierarchy configuration model.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Hierarchy_Config
{
    public const string XML_PATH_CONTEXT_MENU_LAYOUTS = 'global/enterprise_cms/hierarchy/menu/layouts';

    /**
     * @var array<string, Maho\DataObject>|null
     */
    protected ?array $_contextMenuLayouts = null;

    protected ?string $_defaultMenuLayoutCode = null;

    protected function _initContextMenuLayouts(): static
    {
        if ($this->_contextMenuLayouts !== null) {
            return $this;
        }
        $this->_contextMenuLayouts = [];
        $config = Mage::getConfig()->getNode(self::XML_PATH_CONTEXT_MENU_LAYOUTS);
        if (!$config) {
            return $this;
        }
        $helper = Mage::helper('enterprise_cms');
        foreach ($config->children() as $layoutCode => $layoutConfig) {
            $layoutHandles = [];
            if ($layoutConfig->page_layout_handles) {
                foreach ($layoutConfig->page_layout_handles->children() as $handleCode => $handleConfig) {
                    $layoutHandles[$handleCode] = (string) $handleConfig;
                }
            }
            $isDefault = (int) $layoutConfig->is_default;
            $this->_contextMenuLayouts[$layoutCode] = new Maho\DataObject([
                'label' => $helper->__((string) $layoutConfig->label),
                'code' => $layoutCode,
                'layout_handle' => (string) $layoutConfig->layout_handle,
                'is_default' => $isDefault,
                'page_layout_handles' => $layoutHandles,
            ]);
            if ($isDefault) {
                $this->_defaultMenuLayoutCode = $layoutCode;
            }
        }
        return $this;
    }

    /**
     * @return array<string, Maho\DataObject>
     */
    public function getContextMenuLayouts(): array
    {
        $this->_initContextMenuLayouts();
        return $this->_contextMenuLayouts ?? [];
    }

    public function getContextMenuLayout(string $layoutCode): Maho\DataObject|false
    {
        $this->_initContextMenuLayouts();
        return $this->_contextMenuLayouts[$layoutCode] ?? false;
    }

    public function getDefaultMenuLayoutCode(): ?string
    {
        $this->_initContextMenuLayouts();
        return $this->_defaultMenuLayoutCode;
    }
}
