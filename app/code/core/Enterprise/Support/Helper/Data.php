<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support helper
 */
class Enterprise_Support_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Config path to system report supported types
     */
    public const string XML_PATH_SYSREPORT_TYPES = 'global/sysreport/types';

    public const string XML_OUTPUT_PATH  = 'enterprise_support/output_path';
    public const string XML_SCRIPTS_PATH = 'enterprise_support/scripts_path';

    public const string XML_BACKUP_ITEMS = 'enterprise_support/backup_items';

    public const string OS_WIN_CODE = 'WIN';
    public const string OS_OSX_CODE = 'DAR';

    /**
     * System Report Data Limitations
     */
    public const int SYSREPORT_DATA_MAX_ROW_MAXIMUM_COUNT_FOR_OUTPUT = 1000;
    public const int SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT = 20;
    public const int SYSREPORT_DATA_MAX_COLUMN_DATA_LENGTH = 120;
    public const int SYSREPORT_DATA_MAX_NONE_COLLAPSIBLE_ROW_COUNT = 64;
    public const int SYSREPORT_DATA_MAX_NONE_COLLAPSIBLE_CELL_STRING_LENGTH = 1000;

    /**
     * System report type to label map, used to cache map
     *
     * @var array<string, string>|null
     */
    protected ?array $_sysreportTypeToLabelMap = null;

    /**
     * Store system report type list
     *
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $_sysreportTypes = null;

    /**
     * Caching translated system report data titles, labels and values
     *
     * @var array<string, string>|null
     */
    protected ?array $_sysreportTranslatedTitles = null;
    /** @var array<string, string>|null */
    protected ?array $_sysreportTranslatedLabels = null;
    /** @var array<string, string>|null */
    protected ?array $_sysreportTranslatedValues = null;
    /** @var array<string, string>|null */
    protected ?array $_sysreportTranslatedReplaceValues = null;

    /**
     * Get Backup Items from definition on config
     *
     * @return array<string, Enterprise_Support_Model_Backup_Item_Abstract>
     */
    public function getBackupItems(): array
    {
        $objectItems = [];
        $items = (array) Mage::app()->getStore()->getConfig(self::XML_BACKUP_ITEMS);
        foreach ($items as $key => $item) {
            if (!is_array($item) || empty($item['class'])) {
                continue;
            }
            $object = Mage::getModel((string) $item['class'], $item['params'] ?? []);
            if ($object instanceof Enterprise_Support_Model_Backup_Item_Abstract) {
                $objectItems[(string) $key] = $object;
            }
        }

        return $objectItems;
    }

    /**
     * Get output path
     */
    public function getOutputPath(): string
    {
        $path = Mage::getBaseDir() . DIRECTORY_SEPARATOR . Mage::app()->getStore()->getConfig(self::XML_OUTPUT_PATH);
        if (!file_exists($path)) {
            $io = new Maho\Io\File();
            $io->mkdir($path);
        }
        return $path;
    }

    /**
     * Get path where shell scripts placed
     */
    public function getScriptsPath(): string
    {
        $path = Mage::getBaseDir() . DIRECTORY_SEPARATOR . Mage::app()->getStore()->getConfig(self::XML_SCRIPTS_PATH);
        return (string) $path;
    }

    /**
     * Get Item Path
     */
    public function getFilePath(string $itemName): string
    {
        return $this->getOutputPath() . $itemName;
    }

    /**
     * Check file is locked
     */
    public function isFileLocked(string $filePath): bool
    {
        $lsof = Mage::findExecutable('lsof');
        if ($lsof !== null) {
            $output = [];
            $exitCode = 1;
            exec(escapeshellarg($lsof) . ' ' . escapeshellarg($filePath), $output, $exitCode);
            return $exitCode === 0 && $output !== [];
        }

        // Without lsof, assume every output file belongs to the active backup
        // process until its PID file reports that the process has exited.
        return $this->isBackupProcessRunning();
    }

    /**
     * Check whether the background backup process recorded in backup.pid is alive.
     */
    public function isBackupProcessRunning(): bool
    {
        $pidPath = $this->getOutputPath() . Enterprise_Support_Model_Backup::PID_FILENAME;
        if (!is_file($pidPath)) {
            return false;
        }
        $pid = trim((string) file_get_contents($pidPath));
        if ($pid === '' || !ctype_digit($pid)) {
            return false;
        }
        if (is_dir('/proc')) {
            return is_dir('/proc/' . $pid);
        }
        if (function_exists('posix_kill')) {
            return @posix_kill((int) $pid, 0);
        }
        return false;
    }

    /**
     * Get Status Options
     *
     * @return array<int, string>
     */
    public function getStatusOptions(): array
    {
        $_statuses = [
            Enterprise_Support_Model_Backup::STATUS_PROCESSING => $this->__('Incomplete'),
            Enterprise_Support_Model_Backup::STATUS_COMPLETE   => $this->__('Complete'),
            Enterprise_Support_Model_Backup::STATUS_FAILED     => $this->__('Failed'),
        ];

        return $_statuses;
    }

    /**
     * Get Item Status Label
     */
    public function getItemStatusLabel(Enterprise_Support_Model_Backup_Item_Abstract $item): string
    {
        $result = $this->__('Unknown Status');
        $processingStatus = $this->__('Processing ...');
        $_statuses = [
            Enterprise_Support_Model_Backup_Item_Abstract::STATUS_PROCESSING => $processingStatus,
            Enterprise_Support_Model_Backup_Item_Abstract::STATUS_COMPLETE   => $this->getLinkHtml($item),
        ];

        if (isset($_statuses[$item->getStatus()])) {
            $result = $_statuses[$item->getStatus()];
        }

        return $result;
    }

    /**
     * Return Html Link
     */
    public function getLinkHtml(Enterprise_Support_Model_Backup_Item_Abstract $item): string
    {
        $params = ['backup_id' => $item->getBackupId(), 'type' => $item->getType()];
        $linkHref = Mage_Adminhtml_Helper_Data::getUrl('*/*/download', $params);
        $link = sprintf(
            '<a href="%s" title="%s">%s</a> (%s)',
            $linkHref,
            $item->getName(),
            $item->getName(),
            $this->formatBytes($item->getSize()),
        );

        return $link;
    }

    /**
     * Format Bytes to human name
     */
    public function formatBytes(int|float $bytes, int $decimals = 2): string
    {
        $result = (string) $bytes;
        $sizes = ['B', 'Kb', 'Mb', 'Gb', 'Tb', 'Pb'];
        $factor = (int) floor((strlen((string) $bytes) - 1) / 3);
        if (isset($sizes[$factor])) {
            $result = sprintf("%.{$decimals}f", $bytes / (1024 ** $factor)) . $sizes[$factor];
        }

        return $result;
    }

    /**
     * Return Unsupported OS
     */
    public function getUnsupportedOs(): string
    {
        $result = '';
        $os = [
            self::OS_WIN_CODE => $this->__('Windows'),
            self::OS_OSX_CODE => $this->__('OS X'),
        ];

        foreach ($os as $osCode => $osName) {
            if (stristr(PHP_OS, $osCode)) {
                $result = $osName;
            }
        }

        return $result;
    }

    /**
     * Check if php can run bash script
     */
    public function isExecEnabled(): bool
    {
        $result = true;
        $disabledFunctions = explode(',', strtolower((string) ini_get('disable_functions')));

        if (!function_exists('exec')) {
            $result = false;
        }

        if (in_array('exec', array_map(trim(...), $disabledFunctions), true)) {
            $result = false;
        }

        if (ini_get('safe_mode') != false) {
            $result = false;
        }

        return $result;
    }

    /**
     * Retrieve system report types config sorted by priority
     *
     * @return array<string, array<string, mixed>>
     */
    public function getSysReportTypes(): array
    {
        if ($this->_sysreportTypes === null) {
            $typesNode = Mage::getConfig()->getNode(self::XML_PATH_SYSREPORT_TYPES);
            if (!$typesNode) {
                return [];
            }
            $sysReportTypes = $typesNode->asArray();
            foreach ($sysReportTypes as $type => $typeConfig) {
                if (!is_array($typeConfig)) {
                    continue;
                }
                $title = isset($typeConfig['title']) ? (string) $typeConfig['title'] : (string) $type;
                $sysReportTypes[$type]['title'] = $this->__($title);
                $commands = isset($typeConfig['commands']) ? (string) $typeConfig['commands'] : '';
                $sysReportTypes[$type]['commands'] = array_map(trim(...), explode(',', $commands));
                $sysReportTypes[$type]['priority'] = isset($typeConfig['priority'])
                    ? (int) $typeConfig['priority']
                    : 0;
            }
            $this->_sysreportTypes = $sysReportTypes;
            uasort($this->_sysreportTypes, $this->typePriorityCompare(...));
        }

        return $this->_sysreportTypes ?? [];
    }

    /**
     * Compare method used to sort system report types
     *
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    public function typePriorityCompare(array $a, array $b): int
    {
        return (int) ($a['priority'] ?? 0) <=> (int) ($b['priority'] ?? 0);
    }

    /**
     * Generate system report types as options for multiselect form field
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function getSysReportTypeOptions(): array
    {
        $types = $this->getSysReportTypes();
        $options = [];
        foreach ($types as $name => $config) {
            $options[] = [
                'label' => (string) ($config['title'] ?? $name),
                'value' => (string) $name,
            ];
        }

        return $options;
    }

    /**
     * Retrieve supported system report types
     *
     * @return list<string>
     */
    public function getSysReportTypeNames(): array
    {
        return array_map(strval(...), array_keys($this->getSysReportTypes()));
    }

    /**
     * Retrieve system report type to label map
     *
     * @return array<string, string>
     */
    public function getSysReportTypeToLabelMap(): array
    {
        if ($this->_sysreportTypeToLabelMap === null) {
            $this->_sysreportTypeToLabelMap = [];
            foreach ($this->getSysReportTypeOptions() as $option) {
                $this->_sysreportTypeToLabelMap[$option['value']] = $option['label'];
            }
        }

        return $this->_sysreportTypeToLabelMap;
    }

    /**
     * Generate system report commands to run by specified report types
     *
     * @param array<int, string>|string $requestedTypes
     *
     * @return list<string>
     */
    public function getSysReportCommandsListByReportTypes(array|string $requestedTypes): array
    {
        if (!$requestedTypes) {
            return [];
        }
        if (!is_array($requestedTypes)) {
            $requestedTypes = array_map(trim(...), explode(',', $requestedTypes));
        }
        $existingTypes = $this->getSysReportTypes();
        $commands = [];
        foreach ($existingTypes as $name => $config) {
            $configCommands = $config['commands'] ?? [];
            if (!in_array($name, $requestedTypes, true) || !is_array($configCommands) || $configCommands === []) {
                continue;
            }
            $commands = array_merge($commands, array_map(strval(...), $configCommands));
        }
        $commands = array_values(array_unique($commands));

        return $commands;
    }

    /**
     * Prepare system report data for output in CLI or HTML format
     *
     * @param array<int|string, mixed> $data
     * @param array<int|string, mixed> $header
     *
     * @return array{column_sizes: array<int, int>, header: array<int|string, string>, data: array<int, array<int|string, string>>}|null
     */
    public function prepareSysReportTableData(array $data, array $header = []): ?array
    {
        if (empty($data)) {
            return null;
        }

        $_columnSizes = $_preparedHeader = [];
        $_maxColNum = $colNum = 0;

        /**
         * Prepare header if applicable
         * Save header columns sizes
         */
        if (!empty($header)) {
            foreach ($header as $key => $column) {
                $colNum++;
                $_trimmedColumn = trim((string) $column);

                // If maximum column number limit reached then set last column as "And more..." string
                if ($colNum == self::SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT + 1) {
                    $column = $this->__('And more...');
                } elseif (!is_null($column) && !is_bool($column) && $_trimmedColumn === '') {
                    // If column data is not empty string then use it as column title
                    // Otherwise "Column N" string will be used as title
                    $column = $this->__('Column %s', $colNum);
                }

                $column = $this->_prepareSysReportTableColumnData($column);
                // Set initial column sizes
                $_columnSizes[$colNum - 1] = mb_strlen($column, 'UTF-8');
                $_preparedHeader[$key] = $column;

                // If maximum column number limit reached then stop further row data processing
                if ($colNum == self::SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT + 1) {
                    break;
                }
            }
            $_maxColNum = $colNum;
        }

        $_preparedData = [];
        $dataRows = array_values($data);
        $dataRowsCount = count($dataRows);
        $detectedSingleRowDataMode = $detectedNormalRowDataMode = $detectedMaximumDataLimit = false;
        $singleRowColNum = 0;

        /**
         * Data validation and preparation
         * Collect column data sizes
         */
        for ($rowIndex = 0; $rowIndex < $dataRowsCount; $rowIndex++) {
            $origRow = $dataRows[$rowIndex];
            $newRow = [];
            $colNum = 0;

            if (is_array($origRow)) {
                if ($detectedSingleRowDataMode === true) {
                    Mage::throwException(
                        $this->__('Preparing system report data: Detected Single Row Mode but data may be incomplete.'),
                    );
                }

                $detectedNormalRowDataMode = true;

                // If maximum row count limit reached then set last row as "And more..." string
                if ($rowIndex == self::SYSREPORT_DATA_MAX_ROW_MAXIMUM_COUNT_FOR_OUTPUT) {
                    $origRow = [$this->__('And more...')];
                    $detectedMaximumDataLimit = true;
                }

                foreach ($origRow as $key => $column) {
                    $colNum++;
                    // If maximum column number limit reached then set last column as "And more..." string
                    if ($colNum == self::SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT + 1) {
                        $column = $this->__('And more...');
                    }

                    $column = $this->_prepareSysReportTableColumnData($column);
                    $newRow[$key] = $column;

                    // Detect maximum column data length, take into account multi line columns that will be split
                    $length = 0;
                    $_pregSplit = preg_split("~[\n\r]+~", $column) ?: [];
                    foreach ($_pregSplit as $_line) {
                        $_length = mb_strlen($_line, 'UTF-8');
                        if ($_length > $length) {
                            $length = $_length;
                        }
                    }

                    if ((isset($_columnSizes[$colNum - 1]) && $_columnSizes[$colNum - 1] < $length)
                        || !isset($_columnSizes[$colNum - 1])
                    ) {
                        $_columnSizes[$colNum - 1] = $length;
                    }

                    // If maximum column number limit reached then stop further row data processing
                    if ($colNum == self::SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT + 1) {
                        break;
                    }
                }

                // Detect maximum column number in one row
                if ($colNum > $_maxColNum) {
                    $_maxColNum = $colNum;
                }
                $_preparedData[$rowIndex] = $newRow;
            } else {
                if ($detectedNormalRowDataMode) {
                    Mage::throwException(
                        $this->__('Preparing system report data: Detected Single Row Mode but data may be incomplete.'),
                    );
                }

                $detectedSingleRowDataMode = true;

                if ($rowIndex == self::SYSREPORT_DATA_MAX_COLUMN_COUNT_FOR_OUTPUT) {
                    $origRow = $this->__('And more...');
                    $detectedMaximumDataLimit = true;
                }

                $column = $this->_prepareSysReportTableColumnData($origRow);
                $_preparedData[0][] = $column;

                // Detect maximum column data length
                $length = mb_strlen($column, 'UTF-8');
                if ((isset($_columnSizes[$singleRowColNum]) && $_columnSizes[$singleRowColNum] < $length)
                    || !isset($_columnSizes[$singleRowColNum])
                ) {
                    $_columnSizes[$singleRowColNum] = $length;
                }

                $singleRowColNum++;
            }

            // If maximum row count limit reached then stop further data processing
            if ($detectedMaximumDataLimit) {
                break;
            }
        }

        // If data was retrieved as single row then make sure that maximum column number detection has last update
        if ($singleRowColNum > $_maxColNum) {
            $_maxColNum = $singleRowColNum;
        }

        /**
         * Header array normalization
         * Save maximum column sizes
         */
        if (!empty($_preparedHeader)) {
            $_headerColCount = count($_preparedHeader);
            $colNum = $_headerColCount + 1;
            if ($_headerColCount < $_maxColNum) {
                for ($counter = 0; $counter < ($_maxColNum - $_headerColCount); $counter++) {
                    $_column = $this->__('Column %s', $colNum);
                    $_preparedHeader[] = $_column;
                    $length = mb_strlen($_column, 'UTF-8');
                    if ((isset($_columnSizes[$colNum - 1]) && $_columnSizes[$colNum - 1] < $length)
                        || !isset($_columnSizes[$colNum - 1])
                    ) {
                        $_columnSizes[$colNum - 1] = $length;
                    }
                    $colNum++;
                }
            }
        }

        /**
         * Data array normalization
         * Save maximum column sizes
         */
        if ($detectedSingleRowDataMode) {
            if ($singleRowColNum < $_maxColNum) {
                $colNum = $singleRowColNum + 1;
                for ($counter = 0; $counter < ($_maxColNum - $singleRowColNum); $counter++) {
                    $_column = '';
                    $_preparedData[0][] = $_column;

                    // Only if header wasn't normalized/specified
                    if (empty($_preparedHeader)) {
                        $_columnSizes[$colNum - 1] = mb_strlen($_column, 'UTF-8');
                    }

                    $colNum++;
                }
            }
        } else {
            foreach ($_preparedData as &$row) {
                $_dataRowColCount = count($row);
                $colNum = $_dataRowColCount + 1;
                if ($_dataRowColCount < $_maxColNum) {
                    for ($counter = 0; $counter < ($_maxColNum - $_dataRowColCount); $counter++) {
                        $_column = '';
                        $row[] = $_column;

                        // Only if header wasn't normalized/specified
                        if (empty($_preparedHeader)) {
                            // Detect maximum column data length
                            $length = mb_strlen($_column, 'UTF-8');
                            if (isset($_columnSizes[$colNum - 1]) && $_columnSizes[$colNum - 1] < $length) {
                                $_columnSizes[$colNum - 1] = $length;
                            }
                        }

                        $colNum++;
                    }
                }
            }
            unset($row);
        }

        /**
         * Normalization of maximum column sizes
         */
        $maxColWidth = self::SYSREPORT_DATA_MAX_COLUMN_DATA_LENGTH;
        foreach ($_columnSizes as $key => $size) {
            if ($size > $maxColWidth) {
                $_columnSizes[$key] = $maxColWidth;
            }
        }

        return ['column_sizes' => $_columnSizes, 'header' => $_preparedHeader, 'data' => $_preparedData];
    }

    /**
     * Convert table column data into readable format
     */
    protected function _prepareSysReportTableColumnData(mixed $data): string
    {
        if (is_null($data)) {
            return 'null';
        }
        if (is_bool($data)) {
            return $data ? 'true' : 'false';
        }
        if (is_object($data)) {
            return 'Object ' . $data::class;
        }
        if (is_array($data)) {
            return 'array(' . count($data) . ')';
        }
        if (is_string($data)) {
            return $data;
        }
        if (is_numeric($data)) {
            return (string) $data;
        }
        return (string) $data;
    }

    /**
     * Retrieve system report data count
     *
     * @param array<string, mixed> $data
     */
    public function getSysReportDataCount(array $data): int
    {
        $dataNumber = 0;
        if (isset($data['data']) && is_array($data['data'])) {
            if (isset($data['count']) && (int) $data['count'] > 0) {
                $dataNumber = (int) $data['count'];
            } else {
                $dataNumber = count($data['data']);
            }
        }

        return $dataNumber;
    }

    /**
     * Translate report table title
     */
    public function getReportTitle(string $title): string
    {
        $this->_sysreportTranslatedTitles ??= [
            'Modified Core Files'               => $this->__('Modified Core Files'),
            'Missing Core Files'                => $this->__('Missing Core Files'),
            'New Files'                         => $this->__('New Files'),
            'Patch Files List'                  => $this->__('Patch Files List'),
            'Files Permissions'                 => $this->__('Files Permissions'),
            'Modified Core Tables'              => $this->__('Modified Core Tables'),
            'Missing Core Tables'               => $this->__('Missing Core Tables'),
            'New DB Tables'                     => $this->__('New DB Tables'),
            'Custom Admin Events'               => $this->__('Custom Admin Events'),
            'Custom Global Events'              => $this->__('Custom Global Events'),
            'Enterprise Admin Events'           => $this->__('Enterprise Admin Events'),
            'Enterprise Global Events'          => $this->__('Enterprise Global Events'),
            'Core Admin Events'                 => $this->__('Core Admin Events'),
            'Core Global Events'                => $this->__('Core Global Events'),
            'All Admin Events'                  => $this->__('All Admin Events'),
            'All Global Events'                 => $this->__('All Global Events'),
            'Active Class Rewrites'             => $this->__('Active Class Rewrites'),
            'File Rewrites'                     => $this->__('File Rewrites'),
            'Controller Rewrites'               => $this->__('Controller Rewrites'),
            'Router Rewrites'                   => $this->__('Router Rewrites'),
            'Magento Version'                   => $this->__('Magento Version'),
            'All Modules List'                  => $this->__('All Modules List'),
            'Core Modules List'                 => $this->__('Core Modules List'),
            'Enterprise Modules List'           => $this->__('Enterprise Modules List'),
            'Custom Modules List'               => $this->__('Custom Modules List'),
            'Disabled Modules List'             => $this->__('Disabled Modules List'),
            'Data Count'                        => $this->__('Data Count'),
            'Configuration'                     => $this->__('Configuration'),
            'Data from app/etc/local.xml'       => $this->__('Data from app/etc/local.xml'),
            'Data from app/etc/config.xml'      => $this->__('Data from app/etc/config.xml'),
            'Data from app/etc/enterprise.xml'  => $this->__('Data from app/etc/enterprise.xml'),
            'Shipping Methods'                  => $this->__('Shipping Methods'),
            'Payment Methods'                   => $this->__('Payment Methods'),
            'Log Files'                         => $this->__('Log Files'),
            'Top System Messages'               => $this->__('Top System Messages'),
            "Today's Top System Messages"       => $this->__("Today's Top System Messages"),
            'Top Exception Messages'            => $this->__('Top Exception Messages'),
            "Today's Top Exception Messages"    => $this->__("Today's Top Exception Messages"),
            'Environment Information'           => $this->__('Environment Information'),
            'MySQL Status'                      => $this->__('MySQL Status'),
            'Cache Status'                      => $this->__('Cache Status'),
            'Index Status'                      => $this->__('Index Status'),
            'Compiler Status'                   => $this->__('Compiler Status'),
            'Cron Schedules by status code'     => $this->__('Cron Schedules by status code'),
            'Cron Schedules by job code'        => $this->__('Cron Schedules by job code'),
            'Cron Schedules List'               => $this->__('Cron Schedules List'),
            'Errors in Cron Schedules Queue'    => $this->__('Errors in Cron Schedules Queue'),
            'All Global Cron Jobs'              => $this->__('All Global Cron Jobs'),
            'All Configurable Cron Jobs'        => $this->__('All Configurable Cron Jobs'),
            'Core Global Cron Jobs'             => $this->__('Core Global Cron Jobs'),
            'Core Configurable Cron Jobs'       => $this->__('Core Configurable Cron Jobs'),
            'Enterprise Global Cron Jobs'       => $this->__('Enterprise Global Cron Jobs'),
            'Enterprise Configurable Cron Jobs' => $this->__('Enterprise Configurable Cron Jobs'),
            'Custom Global Cron Jobs'           => $this->__('Custom Global Cron Jobs'),
            'Custom Configurable Cron Jobs'     => $this->__('Custom Configurable Cron Jobs'),
            'DB Tables Status'                  => $this->__('DB Tables Status'),
            'DB MyISAM Tables Status'           => $this->__('DB MyISAM Tables Status'),
            'DB Routines List'                  => $this->__('DB Routines List'),
            'Missing DB Routines List'          => $this->__('Missing DB Routines List'),
            'New DB Routines List'              => $this->__('New DB Routines List'),
            'Websites Tree'                     => $this->__('Websites Tree'),
            'Websites List'                     => $this->__('Websites List'),
            'Stores List'                       => $this->__('Stores List'),
            'Store Views List'                  => $this->__('Store Views List'),
            'Design Themes Config'              => $this->__('Design Themes Config'),
            'Applied Solutions List'            => $this->__('Applied Solutions List'),
            'Entity Types'                      => $this->__('Entity Types'),
            'All Eav Attributes'                => $this->__('All Eav Attributes'),
            'New Eav Attributes'                => $this->__('New Eav Attributes'),
            'User Defined Eav Attributes'       => $this->__('User Defined Eav Attributes'),
            'Category Eav Attributes'           => $this->__('Category Eav Attributes'),
            'Product Eav Attributes'            => $this->__('Product Eav Attributes'),
            'Customer Eav Attributes'           => $this->__('Customer Eav Attributes'),
            'Customer Address Eav Attributes'   => $this->__('Customer Address Eav Attributes'),
            'Rma Item Eav Attributes'           => $this->__('Rma Item Eav Attributes'),
            'Payments Functionality Matrix'     => $this->__('Payments Functionality Matrix'),
            'Corrupted Categories Data'         => $this->__('Corrupted Categories Data'),
            'Duplicate Products By SKU'         => $this->__('Duplicate Products By SKU'),
            'Duplicate Products By URL Key'     => $this->__('Duplicate Products By URL Key'),
            'Duplicate Orders By Increment ID'  => $this->__('Duplicate Orders By Increment ID'),
            'Duplicate Categories by URL key'   => $this->__('Duplicate Categories by URL key'),
            'Class Rewrite Conflicts'           => $this->__('Class Rewrite Conflicts'),

            'DB Triggers List'                  => $this->__('DB Triggers List'),
            'Missing DB Triggers List'          => $this->__('Missing DB Triggers List'),
            'New DB Triggers List'              => $this->__('New DB Triggers List'),
        ];

        if (!empty($this->_sysreportTranslatedTitles[$title])) {
            return $this->_sysreportTranslatedTitles[$title];
        }

        return $title;
    }

    /**
     * Translate report table column label
     */
    public function getReportColumnLabel(string $label): string
    {
        $this->_sysreportTranslatedLabels ??= [
            'File'                      => $this->__('File'),
            'Size'                      => $this->__('Size'),
            'Last Update'               => $this->__('Last Update'),
            'Patch'                     => $this->__('Patch'),
            'Permissions'               => $this->__('Permissions'),
            'Owner'                     => $this->__('Owner'),
            'Missing Data'              => $this->__('Missing Data'),
            'New Data'                  => $this->__('New Data'),
            'Corrupted Data'            => $this->__('Corrupted Data'),
            'Event Name'                => $this->__('Event Name'),
            'Observer Class'            => $this->__('Observer Class'),
            'Method'                    => $this->__('Method'),
            'Original Class'            => $this->__('Original Class'),
            'New Class'                 => $this->__('New Class'),
            'Type'                      => $this->__('Type'),
            'Core File'                 => $this->__('Core File'),
            'Core Pool'                 => $this->__('Core Pool'),
            'Custom Pool'               => $this->__('Custom Pool'),
            'Core Controller'           => $this->__('Core Controller'),
            'Core Action(s)'            => $this->__('Core Action(s)'),
            'Custom Controller'         => $this->__('Custom Controller'),
            'Custom Action(s)'          => $this->__('Custom Action(s)'),
            'From'                      => $this->__('From'),
            'To'                        => $this->__('To'),
            'Version'                   => $this->__('Version'),
            'Module'                    => $this->__('Module'),
            'Code Pool'                 => $this->__('Code Pool'),
            'Config Version'            => $this->__('Config Version'),
            'DB Version'                => $this->__('DB Version'),
            'DB Data Version'           => $this->__('DB Data Version'),
            'Output'                    => $this->__('Output'),
            'Enabled'                   => $this->__('Enabled'),
            'Entity'                    => $this->__('Entity'),
            'Count'                     => $this->__('Count'),
            'Extra'                     => $this->__('Extra'),
            'Name'                      => $this->__('Name'),
            'Value'                     => $this->__('Value'),
            'Scope'                     => $this->__('Scope'),
            'Path'                      => $this->__('Path'),
            'Code'                      => $this->__('Code'),
            'Title'                     => $this->__('Title'),
            'Group'                     => $this->__('Group'),
            'VIA PBridge'               => $this->__('VIA PBridge'),
            'Log Entries'               => $this->__('Log Entries'),
            'Message'                   => $this->__('Message'),
            'Last Occurrence'           => $this->__('Last Occurrence'),
            'Parameter'                 => $this->__('Parameter'),
            'Variable'                  => $this->__('Variable'),
            'Value after 10 sec'        => $this->__('Value after 10 sec'),
            'Cache'                     => $this->__('Cache'),
            'Status'                    => $this->__('Status'),
            'Associated Tags'           => $this->__('Associated Tags'),
            'Description'               => $this->__('Description'),
            'Index'                     => $this->__('Index'),
            'Update Required'           => $this->__('Update Required'),
            'Updated At'                => $this->__('Updated At'),
            'Mode'                      => $this->__('Mode'),
            'Is Visible'                => $this->__('Is Visible'),
            'State'                     => $this->__('State'),
            'Files Count'               => $this->__('Files Count'),
            'Scopes Count'              => $this->__('Scopes Count'),
            'Status Code'               => $this->__('Status Code'),
            'Schedule Id'               => $this->__('Schedule Id'),
            'Job Code'                  => $this->__('Job Code'),
            'Created At'                => $this->__('Created At'),
            'Scheduled At'              => $this->__('Scheduled At'),
            'Executed At'               => $this->__('Executed At'),
            'Finished At'               => $this->__('Finished At'),
            'Error'                     => $this->__('Error'),
            'Cron Expression'           => $this->__('Cron Expression'),
            'Run Class'                 => $this->__('Run Class'),
            'Run Method'                => $this->__('Run Method'),
            'Engine'                    => $this->__('Engine'),
            '~ Rows'                    => $this->__('~ Rows'),
            '~ Size'                    => $this->__('~ Size'),
            'Create Time'               => $this->__('Create Time'),
            'Update Time'               => $this->__('Update Time'),
            'Collation'                 => $this->__('Collation'),
            'Comment'                   => $this->__('Comment'),
            'Routine Name'              => $this->__('Routine Name'),
            'ID'                        => $this->__('ID'),
            'Root Category'             => $this->__('Root Category'),
            'Is Default'                => $this->__('Is Default'),
            'Default Store'             => $this->__('Default Store'),
            'Default Store View'        => $this->__('Default Store View'),
            'Store'                     => $this->__('Store'),
            'Date'                      => $this->__('Date'),
            'Solution'                  => $this->__('Solution'),
            'Solution Version'          => $this->__('Solution Version'),
            'Magento Version'           => $this->__('Magento Version'),
            'Reversion'                 => $this->__('Reversion'),
            'Commit'                    => $this->__('Commit'),
            'Is Gateway'                => $this->__('Is Gateway'),
            'Void'                      => $this->__('Void'),
            'For Checkout'              => $this->__('For Checkout'),
            'For Multishipping'         => $this->__('For Multishipping'),
            'Capture Online'            => $this->__('Capture Online'),
            'Partial Capture Online'    => $this->__('Partial Capture Online'),
            'Refund Online'             => $this->__('Refund Online'),
            'Partial Refund Online'     => $this->__('Partial Refund Online'),
            'Capture Offline'           => $this->__('Capture Offline'),
            'Partial Capture Offline'   => $this->__('Partial Capture Offline'),
            'Refund Offline'            => $this->__('Refund Offline'),
            'Partial Refund Offline'    => $this->__('Partial Refund Offline'),
            'Warning'                   => $this->__('Warning'),
            'Model'                     => $this->__('Model'),
            'Attribute Model'           => $this->__('Attribute Model'),
            'Increment Model'           => $this->__('Increment Model'),
            'Main Table'                => $this->__('Main Table'),
            'Additional Attribute Table' => $this->__('Additional Attribute Table'),
            'User Defined'              => $this->__('User Defined'),
            'Entity Type Code'          => $this->__('Entity Type Code'),
            'Source Model'              => $this->__('Source Model'),
            'Backend Model'             => $this->__('Backend Model'),
            'Frontend Model'            => $this->__('Frontend Model'),
            'Expected Children Count'   => $this->__('Expected Children Count'),
            'Actual Children Count'     => $this->__('Actual Children Count'),
            'Expected Level'            => $this->__('Expected Level'),
            'Actual Level'              => $this->__('Actual Level'),
            'URL key'                   => $this->__('URL key'),
            'SKU'                       => $this->__('SKU'),
            'Increment ID'              => $this->__('Increment ID'),
            'Customer ID'               => $this->__('Customer ID'),
            'Is Active'                 => $this->__('Is Active'),
            'Email'                     => $this->__('Email'),
            'Website'                   => $this->__('Website'),
            'Factory Name'              => $this->__('Factory Name'),
            'Class'                     => $this->__('Class'),
        ];

        if (!empty($this->_sysreportTranslatedLabels[$label])) {
            return $this->_sysreportTranslatedLabels[$label];
        }

        return $label;
    }

    /**
     * Translate report table cell value
     */
    public function getReportValueText(mixed $value): string
    {
        $value = (string) $value;
        $this->_sysreportTranslatedValues ??= [
            'File Name'                             => $this->__('File Name'),
            'Stores'                                => $this->__('Stores'),
            'Tax Rules'                             => $this->__('Tax Rules'),
            'Customers'                             => $this->__('Customers'),
            'Customer Attributes'                   => $this->__('Customer Attributes'),
            'Customer Segments'                     => $this->__('Customer Segments'),
            'Sales Orders'                          => $this->__('Sales Orders'),
            'Categories, Products'                  => $this->__('Categories, Products'),
            'Product Attributes'                    => $this->__('Product Attributes'),
            'URL Rewrites'                          => $this->__('URL Rewrites'),
            'URL Redirects'                         => $this->__('URL Redirects'),
            'Shopping Cart Price Rules'             => $this->__('Shopping Cart Price Rules'),
            'Catalog Price Rules'                   => $this->__('Catalog Price Rules'),
            'Target Rules'                          => $this->__('Target Rules'),
            'CMS Pages'                             => $this->__('CMS Pages'),
            'Banners'                               => $this->__('Banners'),
            'Log Visitors'                          => $this->__('Log Visitors'),
            'Log Visitors Online'                   => $this->__('Log Visitors Online'),
            'Log URLs'                              => $this->__('Log URLs'),
            'Log Quotes'                            => $this->__('Log Quotes'),
            'Log Customers'                         => $this->__('Log Customers'),
            '[Default]'                             => $this->__('[Default]'),
            'Yes'                                   => $this->__('Yes'),
            'No'                                    => $this->__('No'),
            'Base Secured URL'                      => $this->__('Base Secured URL'),
            'Base Unsecured URL'                    => $this->__('Base Unsecured URL'),
            'Base Currency'                         => $this->__('Base Currency'),
            'Enable Log'                            => $this->__('Enable Log'),
            'Log Tables Cleaning'                   => $this->__('Log Tables Cleaning'),
            'Merge JavaScript Files'                => $this->__('Merge JavaScript Files'),
            'Merge CSS Files'                       => $this->__('Merge CSS Files'),
            'Add Secret Key to URLs'                => $this->__('Add Secret Key to URLs'),
            'Flat Catalog Category'                 => $this->__('Flat Catalog Category'),
            'Flat Catalog Product'                  => $this->__('Flat Catalog Product'),
            'Fixed Product Taxes (FPT)'             => $this->__('Fixed Product Taxes (FPT)'),
            'Compilation'                           => $this->__('Compilation'),
            'Maintenance Mode'                      => $this->__('Maintenance Mode'),
            'Solr Search'                           => $this->__('Solr Search'),
            'Search Engine'                         => $this->__('Search Engine'),
            'Full Page Cache Crawler'               => $this->__('Full Page Cache Crawler'),
            'Customer Segment Functionality'        => $this->__('Customer Segment Functionality'),
            'DB Table Prefix'                       => $this->__('DB Table Prefix'),
            'Cookie Lifetime'                       => $this->__('Cookie Lifetime'),
            'Cookie Path'                           => $this->__('Cookie Path'),
            'Cookie Domain'                         => $this->__('Cookie Domain'),
            'Use HTTP Only'                         => $this->__('Use HTTP Only'),
            'Cookie Restriction Mode'               => $this->__('Cookie Restriction Mode'),
            'Validate REMOTE_ADDR'                  => $this->__('Validate REMOTE_ADDR'),
            'Validate HTTP_VIA'                     => $this->__('Validate HTTP_VIA'),
            'Validate HTTP_X_FORWARDED_FOR'         => $this->__('Validate HTTP_X_FORWARDED_FOR'),
            'Validate HTTP_USER_AGENT'              => $this->__('Validate HTTP_USER_AGENT'),
            'Use SID on Frontend'                   => $this->__('Use SID on Frontend'),
            'Remote Address'                        => $this->__('Remote Address'),
            'OS Information'                        => $this->__('OS Information'),
            'Apache Version'                        => $this->__('Apache Version'),
            'Document Root'                         => $this->__('Document Root'),
            'Server Address'                        => $this->__('Server Address'),
            'Apache Loaded Modules'                 => $this->__('Apache Loaded Modules'),
            'MySQL Server Version'                  => $this->__('MySQL Server Version'),
            'MySQL Supported Engines'               => $this->__('MySQL Supported Engines'),
            'MySQL Databases Present'               => $this->__('MySQL Databases Present'),
            'MySQL Configuration'                   => $this->__('MySQL Configuration'),
            'MySQL Plugins'                         => $this->__('MySQL Plugins'),
            'PHP Version'                           => $this->__('PHP Version'),
            'PHP Additional .ini files parsed'      => $this->__('PHP Additional .ini files parsed'),
            'PHP Loaded Config File'                => $this->__('PHP Loaded Config File'),
            'PHP Configuration'                     => $this->__('PHP Configuration'),
            'PHP Loaded Modules'                    => $this->__('PHP Loaded Modules'),
            'Enabled'                               => $this->__('Enabled'),
            'Disabled'                              => $this->__('Disabled'),
            'Never'                                 => $this->__('Never'),
            'Compiled'                              => $this->__('Compiled'),
            'Not Compiled'                          => $this->__('Not Compiled'),
            'Invalidated'                           => $this->__('Invalidated'),
            'Ready'                                 => $this->__('Ready'),
            'Processing'                            => $this->__('Processing'),
            'Reindex Required'                      => $this->__('Reindex Required'),
            'Scheduled'                             => $this->__('Scheduled'),
            'n/a'                                   => $this->__('n/a'),
            'Current Package Name'                  => $this->__('Current Package Name'),
            'Default Theme'                         => $this->__('Default Theme'),
            'Translations Theme'                    => $this->__('Translations Theme'),
            'Layouts Theme'                         => $this->__('Layouts Theme'),
            'Templates Theme'                       => $this->__('Templates Theme'),
            'Skin (Images / CSS)'                   => $this->__('Skin (Images / CSS)'),
            'File is too big'                       => $this->__('File is too big'),
            'File is not readable'                  => $this->__('File is not readable'),
            'Category Attributes'                   => $this->__('Category Attributes'),
            'Customer Address Attributes'           => $this->__('Customer Address Attributes'),
            'Core Cache Records'                    => $this->__('Core Cache Records'),
            'Core Cache Tags'                       => $this->__('Core Cache Tags'),
            'Product Attributes Flat Table Row Size' => $this->__('Product Attributes Flat Table Row Size'),
            'Google Checkout Shipping - Merchant Calculated' => $this->__('Google Checkout Shipping - Merchant Calculated'),
            'Google Checkout Shipping - Carrier Calculated'  => $this->__('Google Checkout Shipping - Carrier Calculated'),
            'Google Checkout Shipping - Flat Rate'           => $this->__('Google Checkout Shipping - Flat Rate'),
            'Google Checkout Shipping - Digital Delivery'    => $this->__('Google Checkout Shipping - Digital Delivery'),
            'Payments Functionality Matrix is not available. ReflectionProperty::setAccessible is required for data collection, but it was implemented in PHP 5.3.0; your PHP version is lower.' => $this->__('Payments Functionality Matrix is not available. ReflectionProperty::setAccessible is required for data collection, but it was implemented in PHP 5.3.0; your PHP version is lower.'),
            '[VIEW]'                                => $this->__('[VIEW]'),
        ];

        if (!empty($this->_sysreportTranslatedValues[$value])) {
            $value = $this->_sysreportTranslatedValues[$value];
        } else {
            $this->_sysreportTranslatedReplaceValues ??= [
                'Columns:'          => $this->__('Columns:'),
                'Keys:'             => $this->__('Keys:'),
                'Constraints:'      => $this->__('Constraints:'),
                'Attribute Flags:'  => $this->__('Attribute Flags:'),
                'Attribute Types:'  => $this->__('Attribute Types:'),
                'Product Types:'    => $this->__('Product Types:'),
                'TOTALS:'           => $this->__('TOTALS:'),
                'Returns:'          => $this->__('Returns:'),
                'Themes List'       => $this->__('Themes List'),
                'Skins List'        => $this->__('Skins List'),
                'bytes'             => $this->__('bytes'),
            ];
            $value = str_replace(
                array_keys($this->_sysreportTranslatedReplaceValues),
                array_values($this->_sysreportTranslatedReplaceValues),
                $value,
            );
        }

        return $value;
    }

    /**
     * Calculate and retrieve time passed since now until specified date
     * Current time should be always greater or equal to specified date
     */
    public function getSinceTimeString(string $dateString): string
    {
        $timeDiff = strtotime('now') - strtotime($dateString);
        if ($timeDiff < 0) {
            return '';
        }
        if ($timeDiff == 0) {
            return $this->__('(now)');
        }

        $timeRanges = [
            'minutes' => ['min' => 0, 'max' => 3540, 'div' => 60],
            'hours' => ['min' => 3540, 'max' => 82800, 'div' => 3600],
            'days' => ['min' => 82800, 'max' => 518400, 'div' => 86400],
            'weeks' => ['min' => 518400, 'max' => 1814400, 'div' => 604800],
            'months' => ['min' => 1814400, 'max' => 28512000, 'div' => 2592000],
            'years' => ['min' => 28512000, 'div' => 31536000],
        ];

        $value = 0;
        $type = 'minutes';
        foreach ($timeRanges as $rangeType => $timeData) {
            if ($timeDiff > $timeData['min']
                && ((isset($timeData['max']) && $timeDiff <= $timeData['max']) || !isset($timeData['max']))
            ) {
                $value = (int) round($timeDiff / $timeData['div']);
                $type = $rangeType;
                break;
            }
        }
        $value = $value == 0 ? 1 : $value;
        $value = match ($type) {
            'minutes' => $this->__('[%s minutes ago]', $value),
            'hours' => $this->__('[%s hours ago]', $value),
            'days' => $this->__('[%s days ago]', $value),
            'weeks' => $this->__('[%s weeks ago]', $value),
            'months' => $this->__('[%s months ago]', $value),
            default => $this->__('[%s years ago]', $value),
        };

        return (string) $value;
    }
}
