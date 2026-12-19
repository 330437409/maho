<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Import data from an uploaded SKU file
 */
class Enterprise_Checkout_Model_Import extends Maho\DataObject
{
    /**
     * Form field name
     */
    public const string FIELD_NAME_SOURCE_FILE = 'sku_file';

    /**
     * Uploaded file name
     */
    protected string $_uploadedFile = '';

    /**
     * Allowed file name extensions to upload
     *
     * @var list<string>
     */
    protected array $_allowedExtensions = ['csv'];

    public function __construct()
    {
        register_shutdown_function([$this, 'destruct']);
        parent::__construct();
    }

    /**
     * Removes uploaded file on shutdown
     */
    public function destruct(): void
    {
        if ($this->_uploadedFile !== '' && is_file($this->_uploadedFile)) {
            unlink($this->_uploadedFile);
        }
    }

    /**
     * Upload file
     */
    public function uploadFile(): void
    {
        /** @var Mage_Core_Model_File_Uploader $uploader */
        $uploader = Mage::getModel('core/file_uploader', self::FIELD_NAME_SOURCE_FILE);
        if (!$uploader instanceof Mage_Core_Model_File_Uploader) {
            Mage::throwException(Mage::helper('enterprise_checkout')->getFileGeneralErrorText());
        }
        $uploader->setAllowedExtensions($this->_allowedExtensions);
        $uploader->skipDbProcessing(true);
        if (!$uploader->checkAllowedExtension($uploader->getFileExtension())) {
            Mage::throwException($this->_getFileTypeMessageText());
        }

        try {
            $result = $uploader->save($this->_getWorkingDir());
            if (!is_array($result)) {
                Mage::throwException(Mage::helper('enterprise_checkout')->getFileGeneralErrorText());
            }
            $this->_uploadedFile = $result['path'] . $result['file'];
        } catch (Exception) {
            Mage::throwException(Mage::helper('enterprise_checkout')->getFileGeneralErrorText());
        }
    }

    /**
     * Get rows from file
     *
     * @return array<int, array<string, string>>
     */
    public function getRows(): array
    {
        $extension = pathinfo($this->_uploadedFile, PATHINFO_EXTENSION);
        $method = $this->_getMethodByExtension(strtolower($extension));
        if ($method !== '' && method_exists($this, $method)) {
            $rows = $this->$method();
            if (is_array($rows)) {
                return $rows;
            }
        }

        Mage::throwException($this->_getFileTypeMessageText());
    }

    /**
     * Get rows from CSV file
     *
     * @return array<int, array<string, string>>
     */
    public function getDataFromCsv(): array
    {
        if ($this->_uploadedFile === '' || !file_exists($this->_uploadedFile)) {
            Mage::throwException(Mage::helper('enterprise_checkout')->getFileGeneralErrorText());
        }

        $csvData = [];

        try {
            $fileHandler = fopen($this->_uploadedFile, 'r');
            if ($fileHandler) {
                $colNames = fgetcsv($fileHandler, escape: '\\');
                if (!is_array($colNames)) {
                    fclose($fileHandler);
                    Mage::throwException(Mage::helper('enterprise_checkout')->getSkuEmptyDataMessageText());
                }

                foreach ($colNames as &$colName) {
                    $colName = trim((string) $colName);
                }
                unset($colName);

                $requiredColumns = ['sku', 'qty'];
                $requiredColumnsPositions = [];

                foreach ($requiredColumns as $columnName) {
                    $found = array_search($columnName, $colNames, true);
                    if ($found !== false) {
                        $requiredColumnsPositions[] = $found;
                    } else {
                        fclose($fileHandler);
                        Mage::throwException(Mage::helper('enterprise_checkout')->getSkuEmptyDataMessageText());
                    }
                }

                while (($currentRow = fgetcsv($fileHandler, escape: '\\')) !== false) {
                    $csvDataRow = ['qty' => ''];
                    foreach ($requiredColumnsPositions as $index) {
                        if (isset($currentRow[$index])) {
                            $csvDataRow[$colNames[$index]] = trim((string) $currentRow[$index]);
                        }
                    }
                    if (isset($csvDataRow['sku']) && $csvDataRow['sku'] !== '') {
                        $csvData[] = $csvDataRow;
                    }
                }
                fclose($fileHandler);
            }
        } catch (Mage_Core_Exception $e) {
            throw $e;
        } catch (Exception) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('File is corrupt.'));
        }
        return $csvData;
    }

    /**
     * Import SKU working directory
     */
    protected function _getWorkingDir(): string
    {
        return Mage::getBaseDir('var') . DS . 'import_sku' . DS;
    }

    /**
     * Get method to load data by file extension
     */
    protected function _getMethodByExtension(string $extension): string
    {
        foreach ($this->_allowedExtensions as $allowedExtension) {
            if ($allowedExtension === $extension) {
                return 'getDataFrom' . ucfirst($allowedExtension);
            }
        }

        Mage::throwException($this->_getFileTypeMessageText());
    }

    /**
     * Get message text of wrong file type error
     */
    protected function _getFileTypeMessageText(): string
    {
        return Mage::helper('enterprise_checkout')->__('Only .csv file format is supported.');
    }
}
