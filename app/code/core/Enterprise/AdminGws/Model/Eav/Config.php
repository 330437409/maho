<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Role-aware EAV config cache and product attribute filtering.
 */
class Enterprise_AdminGws_Model_Eav_Config extends Mage_Eav_Model_Config
{
    private ?string $_enterpriseRoleSignature = null;

    private bool $_catalogAttributeFilterBypass = false;

    /**
     * Temporarily expose restricted product attributes while core grids build joins
     * (e.g. status, visibility, price, name) and remove the columns afterwards.
     */
    public function setCatalogAttributeFilterBypass(bool $bypass): static
    {
        $this->_catalogAttributeFilterBypass = $bypass;
        return $this;
    }

    private const array MANAGED_ENTITY_TYPES = [
        'catalog_product',
        'cms_page',
        'blog_post',
        'blog_category',
    ];

    private function _getRole(): ?Enterprise_AdminGws_Model_Role
    {
        try {
            $role = Mage::getSingleton('enterprise_admingws/role');
        } catch (Throwable) {
            return null;
        }
        return $role instanceof Enterprise_AdminGws_Model_Role ? $role : null;
    }

    /**
     * @return ?Enterprise_AdminGws_Model_Role
     */
    private function _getRestrictedRoleForEntity(
        Mage_Eav_Model_Entity_Type|string|int $entityType,
    ): ?Enterprise_AdminGws_Model_Role {
        $role = $this->_getRole();
        if (!$role) {
            return null;
        }
        $code = $this->_resolveEntityTypeCode($entityType);
        if ($code === null || !in_array($code, self::MANAGED_ENTITY_TYPES, true)) {
            return null;
        }
        return $role->getAttributeModeForEntity($code) === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            ? $role
            : null;
    }

    private function _resolveEntityTypeCode(Mage_Eav_Model_Entity_Type|string|int|null $entityType): ?string
    {
        if ($entityType === null) {
            return null;
        }
        if (is_string($entityType) && in_array($entityType, self::MANAGED_ENTITY_TYPES, true)) {
            return $entityType;
        }
        try {
            return (string) $this->getEntityType($entityType)->getEntityTypeCode();
        } catch (Throwable) {
            return is_string($entityType) ? $entityType : null;
        }
    }

    private function _getRoleSignature(): string
    {
        $role = $this->_getRole();
        if (!$role) {
            return '';
        }
        $signature = [];
        $hasRestriction = false;
        foreach (self::MANAGED_ENTITY_TYPES as $entityType) {
            $mode = $role->getAttributeModeForEntity($entityType);
            $ids = $role->getSelectedAttributeIdsForEntity($entityType);
            sort($ids);
            if ($mode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED) {
                $hasRestriction = true;
            } else {
                $ids = [];
            }
            $signature[$entityType] = [$mode, $ids];
        }
        if (!$hasRestriction) {
            return '';
        }
        $encoded = json_encode($signature);
        return 'admin_' . md5($encoded === false ? serialize($signature) : $encoded);
    }

    private function _ensureRoleState(): void
    {
        $signature = $this->_getRoleSignature();
        if ($this->_enterpriseRoleSignature === $signature) {
            return;
        }
        $this->_storeInitialized = [];
        $this->_entityTypes = null;
        $this->_entityTypeByCode = null;
        $this->_entityTypeAttributes = null;
        $this->_entityTypeAttributeIdByCode = null;
        $this->_attributeSetInfo = null;
        $this->_defaultAttributes = [];
        $this->_enterpriseRoleSignature = $signature;
        // Entity resources cache loaded attribute metadata; reset them so role-specific
        // attribute filtering also applies to subsequent model/form loads.
        foreach (['catalog/product', 'catalog/category', 'cms/page_entity', 'blog/post', 'blog/category'] as $resourceName) {
            Mage::unregister('_resource_singleton/' . $resourceName);
        }
    }

    private function _getEntitiesCacheKey(int $storeId): string
    {
        $signature = $this->_getRoleSignature();
        return self::ENTITIES_CACHE_ID . '_' . $storeId . ($signature !== '' ? '_' . $signature : '');
    }

    #[\Override]
    protected function _loadFromCache(?int $storeId): bool
    {
        $this->_ensureRoleState();
        $cacheData = Mage::app()->loadCache($this->_getEntitiesCacheKey((int) $storeId));
        if ($cacheData === false) {
            return false;
        }
        $cacheData = unserialize($cacheData, ['allowed_classes' => false]);
        if (!is_array($cacheData)) {
            return false;
        }

        $this->_entityTypes = [];
        $this->_entityTypeByCode = [];
        foreach ($cacheData['_entityTypes'] as $entityTypeData) {
            $entityType = Mage::getModel('eav/entity_type')->setData($entityTypeData);
            $this->_entityTypes[$entityType->getId()] = $entityType;
            $this->_entityTypeByCode[$entityType->getEntityTypeCode()] = $entityType;
        }

        $this->_entityTypeAttributes ??= [];
        $this->_entityTypeAttributeIdByCode ??= [];
        $this->_entityTypeAttributes[(int) $storeId] = [];
        foreach ($cacheData['_entityTypeAttributes'] as $entityTypeId => $entityTypeAttributes) {
            foreach ($entityTypeAttributes as $attributeData) {
                $attributeId = $attributeData['attribute_id'];
                $attributeCode = (string) ($attributeData['attribute_code'] ?? '');
                if ($attributeCode === '') {
                    continue;
                }
                $this->_entityTypeAttributes[(int) $storeId][$entityTypeId][$attributeId] = $attributeData;
                $this->_entityTypeAttributeIdByCode[(int) $storeId][$entityTypeId][$attributeCode] = $attributeId;
            }
        }
        $this->_attributeSetInfo = $cacheData['_attributeSetInfo'];
        return true;
    }

    #[\Override]
    protected function _saveToCache(?int $storeId): void
    {
        $this->_ensureRoleState();
        $cacheData = [
            '_entityTypes' => [],
            '_entityTypeAttributes' => [],
            '_attributeSetInfo' => $this->_attributeSetInfo,
        ];
        foreach ($this->_entityTypes ?? [] as $entityType) {
            $cacheData['_entityTypes'][$entityType->getId()] = $entityType->getData();
        }
        foreach ($this->_entityTypeAttributes[(int) $storeId] ?? [] as $entityTypeId => $attributes) {
            $cacheData['_entityTypeAttributes'][$entityTypeId] = [];
            foreach ($attributes as $attribute) {
                $attributeId = is_array($attribute) ? $attribute['attribute_id'] : $attribute->getId();
                $attributeData = is_array($attribute) ? $attribute : $attribute->getData();
                $cacheData['_entityTypeAttributes'][$entityTypeId][$attributeId] = $attributeData;
            }
        }
        Mage::app()->saveCache(
            serialize($cacheData),
            $this->_getEntitiesCacheKey((int) $storeId),
            ['eav', self::ENTITIES_CACHE_ID, Mage_Eav_Model_Entity_Attribute::CACHE_TAG],
        );
    }

    #[\Override]
    public function getEntityAttributeCodes(
        Mage_Eav_Model_Entity_Type|string|int $entityType,
        ?Maho\DataObject $object = null,
    ): array {
        $this->_ensureRoleState();
        $codes = parent::getEntityAttributeCodes($entityType, $object);
        $role = $this->_getRestrictedRoleForEntity($entityType);
        $entityCode = $this->_resolveEntityTypeCode($entityType);
        if ($role && $entityCode !== null) {
            $codes = array_values(array_filter(
                $codes,
                static fn(string $code): bool => $role->isAttributeAllowedForEntity($entityCode, $code),
            ));
        }
        return $codes;
    }

    #[\Override]
    public function getAttributes(Mage_Eav_Model_Entity_Type|string $entityType): array
    {
        $this->_ensureRoleState();
        $attributes = parent::getAttributes($entityType);
        $role = $this->_getRestrictedRoleForEntity($entityType);
        $entityCode = $this->_resolveEntityTypeCode($entityType);
        if ($role && $entityCode !== null) {
            $attributes = array_values(array_filter(
                $attributes,
                static function ($attribute) use ($role, $entityCode): bool {
                    if (!is_object($attribute) || !is_callable([$attribute, 'getAttributeCode'])) {
                        return true;
                    }
                    $code = (string) $attribute->getAttributeCode();
                    return $code !== '' && $role->isAttributeAllowedForEntity($entityCode, $code);
                },
            ));
        }
        return $attributes;
    }

    #[\Override]
    public function getAttribute(
        Mage_Eav_Model_Entity_Type|int|string|null $entityType,
        Mage_Eav_Model_Entity_Attribute_Abstract|int|string|false|null $code,
        ?int $storeId = null,
    ): Mage_Eav_Model_Entity_Attribute_Abstract|false {
        $this->_ensureRoleState();
        $attribute = parent::getAttribute($entityType, $code, $storeId);
        $role = $this->_getRestrictedRoleForEntity($entityType ?? '');
        $entityCode = $this->_resolveEntityTypeCode($entityType);
        if (!$role || !$attribute || $entityCode === null) {
            return $attribute;
        }
        $attributeCode = (string) $attribute->getAttributeCode();
        $bypass = $entityCode === 'catalog_product' && $this->_catalogAttributeFilterBypass;
        if ($attributeCode === ''
            || $role->isAttributeAllowedForEntity($entityCode, $attributeCode)
            || $bypass
        ) {
            return $attribute;
        }
        $resolvedType = $this->getEntityType($entityType ?? '');
        return $this->_hydrateAttribute(['entity_type_id' => $resolvedType->getId()]);
    }
}
