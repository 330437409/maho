<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping model
 */
class Enterprise_GiftWrapping_Model_Wrapping extends Mage_Core_Model_Abstract
{
    public const string IMAGE_PATH = 'wrapping';
    public const string TMP_IMAGE_PATH = 'tmp/wrapping';

    protected ?Mage_Core_Model_Store $_store = null;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftwrapping/wrapping');
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        if (Mage::app()->isSingleStoreMode()) {
            $this->setData('website_ids', array_keys(
                Mage::getSingleton('adminhtml/system_store')->getWebsiteOptionHash(),
            ));
        }
        if ($this->hasTmpImage()) {
            $baseImageName = (string) $this->getTmpImage();
            $sourcePath = $this->_getTmpImageFolderAbsolutePath() . DS . $baseImageName;
            $destPath = $this->_getImageFolderAbsolutePath() . DS . $baseImageName;
            if (file_exists($sourcePath) && is_file($sourcePath)) {
                copy($sourcePath, $destPath);
                @unlink($sourcePath);
                $this->setData('image', $baseImageName);
            }
        }
        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        $resource = $this->_getResource();
        if ($resource instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping) {
            $resource->saveWrappingStoreData($this);
            $resource->saveWrappingWebsiteData($this);
        }
        return parent::_afterSave();
    }

    /**
     * Get wrapping associated website ids
     *
     * @return array<int, int|string>
     */
    public function getWebsiteIds(): array
    {
        if (!$this->hasData('website_ids')) {
            $resource = $this->_getResource();
            $websiteIds = $resource instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping
                ? $resource->getWebsiteIds($this->getId())
                : [];
            $this->setData('website_ids', $websiteIds);
        }
        $websiteIds = $this->getData('website_ids');
        return is_array($websiteIds) ? $websiteIds : [];
    }

    public function setStoreId(Mage_Core_Model_Store|int|string|null $storeId = null): static
    {
        $this->_store = Mage::app()->getStore($storeId);
        return $this;
    }

    public function getStore(): Mage_Core_Model_Store
    {
        if ($this->_store === null) {
            $this->setStoreId();
        }
        return $this->_store ?? Mage::app()->getStore();
    }

    public function getStoreId(): int
    {
        return (int) $this->getStore()->getId();
    }

    /**
     * Set wrapping image
     */
    public function setImage(mixed $value): static
    {
        if ($value instanceof Maho\File\Uploader) {
            $value->save($this->_getImageFolderAbsolutePath());
            $value = $value->getUploadedFileName();
        }
        $this->setData('image', $value);
        return $this;
    }

    /**
     * Attach uploaded image to wrapping
     */
    public function attachUploadedImage(string $imageFieldName, bool $isTemporary = false): static
    {
        $isUploaded = true;
        try {
            $uploader = new Mage_Core_Model_File_Uploader($imageFieldName);
            $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png']);
            $uploader->setAllowRenameFiles(true);
            $uploader->setAllowCreateFolders(true);
            $uploader->setFilesDispersion(false);
            $validator = Mage::getModel('core/file_validator_image');
            if (!$validator instanceof Mage_Core_Model_File_Validator_Image) {
                $validator = Mage::getSingleton('core/file_validator_image');
            }
            if ($validator instanceof Mage_Core_Model_File_Validator_Image) {
                $uploader->addValidateCallback(
                    Mage_Core_Model_File_Validator_Image::NAME,
                    $validator,
                    'validate',
                );
            }
        } catch (Exception) {
            $isUploaded = false;
        }
        if ($isUploaded) {
            if ($isTemporary) {
                $this->setTmpImage($uploader);
            } else {
                $this->setImage($uploader);
            }
        }
        return $this;
    }

    /**
     * Set temporary wrapping image
     */
    public function setTmpImage(mixed $value): static
    {
        if ($value instanceof Maho\File\Uploader) {
            // Delete previous temporary image if exists
            $this->unsTmpImage();
            $value->save($this->_getTmpImageFolderAbsolutePath());
            $value = $value->getUploadedFileName();
        }
        $this->setData('tmp_image', $value);
        // Override gift wrapping image name
        $this->setData('image', $value);
        return $this;
    }

    /**
     * Delete temporary wrapping image
     */
    public function unsTmpImage(): static
    {
        if ($this->hasTmpImage()) {
            $tmpImagePath = $this->_getTmpImageFolderAbsolutePath() . DS . (string) $this->getTmpImage();
            if (file_exists($tmpImagePath) && is_file($tmpImagePath)) {
                @unlink($tmpImagePath);
            }
            $this->unsetData('tmp_image');
        }
        return $this;
    }

    /**
     * Retrieve wrapping image url
     * Function returns url of a temporary wrapping image if it exists
     */
    public function getImageUrl(): string|false
    {
        if ($this->getTmpImage()) {
            return Mage::getBaseUrl('media') . self::TMP_IMAGE_PATH . '/' . $this->getTmpImage();
        }
        if ($this->getImage()) {
            return Mage::getBaseUrl('media') . self::IMAGE_PATH . '/' . $this->getImage();
        }

        return false;
    }

    /**
     * Retrieve absolute path to folder to store wrapping image to
     */
    protected function _getImageFolderAbsolutePath(): string
    {
        $path = Mage::getBaseDir('media') . DS . strtr(self::IMAGE_PATH, '/', DS);
        if (!is_dir($path)) {
            $ioAdapter = new Maho\Io\File();
            $ioAdapter->checkAndCreateFolder($path);
        }
        return $path;
    }

    /**
     * Retrieve absolute path to folder to store temporary wrapping image to
     */
    protected function _getTmpImageFolderAbsolutePath(): string
    {
        return Mage::getBaseDir('media') . DS . strtr(self::TMP_IMAGE_PATH, '/', DS);
    }
}
