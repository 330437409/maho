<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Entity registrants data model
 *
 * @method Enterprise_GiftRegistry_Model_Resource_Person _getResource()
 * @method Enterprise_GiftRegistry_Model_Resource_Person getResource()
 * @method Enterprise_GiftRegistry_Model_Person setEntityId(int $value)
 * @method int getEntityId()
 * @method string getFirstname()
 * @method Enterprise_GiftRegistry_Model_Person setFirstname(string $value)
 * @method string getMiddlename()
 * @method Enterprise_GiftRegistry_Model_Person setMiddlename(string $value)
 * @method string getLastname()
 * @method Enterprise_GiftRegistry_Model_Person setLastname(string $value)
 * @method string getEmail()
 * @method Enterprise_GiftRegistry_Model_Person setEmail(string $value)
 * @method string getRole()
 * @method Enterprise_GiftRegistry_Model_Person setRole(string $value)
 * @method string getCustomValues()
 * @method Enterprise_GiftRegistry_Model_Person setCustomValues(string $value)
 * @method mixed getCustom()
 * @method Enterprise_GiftRegistry_Model_Person setCustom(mixed $value)
 */
class Enterprise_GiftRegistry_Model_Person extends Mage_Core_Model_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/person');
    }

    /**
     * Validate registrant attribute values
     *
     * @return true|list<string>
     */
    public function validate(): true|array
    {
        // not checking entityId
        $errors = [];

        if (!Mage::helper('core')->isValidNotBlank($this->getFirstname())) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter the first name.');
        }

        if (!Mage::helper('core')->isValidNotBlank($this->getLastname())) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('Please enter the last name.');
        }

        if (!Mage::helper('core')->isValidEmail($this->getEmail())) {
            $errors[] = Mage::helper('enterprise_giftregistry')->__('"Email" is not a valid email address.');
        }

        $customValues = $this->getCustom();
        $entity = Mage::getSingleton('enterprise_giftregistry/entity');
        $attributes = $entity instanceof Enterprise_GiftRegistry_Model_Entity
            ? $entity->getRegistrantAttributes()
            : [];

        $errorsCustom = Mage::helper('enterprise_giftregistry')->validateCustomAttributes($customValues, $attributes);
        if ($errorsCustom !== true) {
            $errors = empty($errors) ? $errorsCustom : array_merge($errors, $errorsCustom);
        }
        if (empty($errors)) {
            return true;
        }
        return $errors;
    }

    /**
     * Unpack "custom" value array
     */
    public function unserialiseCustom(): static
    {
        if (is_string($this->getCustomValues())) {
            $custom = unserialize($this->getCustomValues(), ['allowed_classes' => false]);
            $this->setCustom($custom);
        }
        return $this;
    }
}
