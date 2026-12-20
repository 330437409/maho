<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system report generation tool
 */
class Enterprise_Support_Model_Resource_Sysreport_Tool
{
    /**
     * Report tool version
     */
    public const string REPORT_CLASS_VERSION = '1.9.0';

    /**
     * Earliest supported magento enterprise version
     */
    public const string REPORT_EARLIEST_SUPPORTED_MAGENTO_VERSION = '1.12.0.0';

    /**
     * Sysreport tool error messages/debug log file
     */
    public const string REPORT_LOG_FILE = 'sysreport.log';

    /**
     * Core files check sum local data file mask
     */
    public const string REPORT_FILES_CHECK_SUM_LOCAL_DATA_FILE_MASK = 'core_files_checksum_%s_v%s.local';

    /**
     * Core files check sum reference data file mask
     */
    public const string REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK = 'core_files_checksum_%s_v%s.ref';

    /**
     * DB Structure snapshot local file mask
     */
    public const string REPORT_DB_STRUCTURE_SNAPSHOT_LOCAL_FILE_MASK = 'db_structure_snapshot_%s_v%s.local';

    /**
     * DB Structure snapshot reference file mask
     */
    public const string REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK = 'db_structure_snapshot_%s_v%s.ref';

    /**
     * Maintenance mode flag file name
     */
    public const string REPORT_MAINTENANCE_MODE_FLAG_FILE_NAME = 'maintenance.flag';

    /**
     * Applied patches list file name
     */
    public const string REPORT_APPLIED_PATCHES_LIST_FILE_NAME = 'applied.patches.list';

    /**
     * Maximum size to read for applied patches list file
     */
    public const int REPORT_APPLIED_PATCHES_LIST_FILE_MAX_SIZE = 1048576; // 1MB

    /**
     * CLI Table Data Limitations
     */
    public const int TABLE_DATA_ROW_MAXIMUM_COUNT_FOR_OUTPUT = 1300;

    /**
     * Limitation for File Permissions report to avoid huge list of files to be displayed
     * (for ex. from var/log/ directory)
     */
    public const int TABLE_DATA_PERMISSIONS_REPORT_MAX_FILES_PER_DIRECTORY = 100;

    /**
     * Maximum file size which will be considered to parse log files for entries calculation
     */
    public const int MAX_FILE_SIZE_TO_OPEN_FOR_LOG_ENTRIES_CALC = 367001600; // 350MB

    /**
     * Number of log messages to report
     */
    public const int TOP_SYSTEM_LOG_MESSAGES_NUMBER_TO_REPORT = 5;
    public const int TOP_EXCEPTION_LOG_MESSAGES_NUMBER_TO_REPORT = 5;

    /**
     * Disable custom modules settings
     */
    public const int MODULE_CONFIG_FILE_MAX_SIZE = 1048576; // 1MB

    /**
     * $this->_getFilesList() files list modes
     */
    public const int REPORT_FILE_LIST_ALL = 0;
    public const int REPORT_FILE_LIST_FILES = 1;
    public const int REPORT_FILE_LIST_DIRS = 2;

    /**
     * Default priority for supported commands
     */
    public const int REPORT_COMMAND_DEFAULT_PRIORITY = 200;

    /**
     * Magento Root path
     */
    protected ?string $_rootPath = null;

    /**
     * Store current magento version
     */
    protected string $_magentoVersion = '';

    /**
     * Store current magento edition
     */
    protected string $_magentoEdition = 'Maho';

    /**
     * Store core resource model instance
     */
    protected ?Enterprise_Support_Model_Resource_Sysreport $_resourceModel = null;

    /**
     * Store read connection object
     */
    protected ?Maho\Db\Adapter\AdapterInterface $_readConnection = null;

    /**
     * Weather to save debug/log data into self::REPORT_LOG_FILE file
     */
    protected bool $_debug = true;

    /**
     * Known core namespaces and modules
     *
     * @var list<string>
     */
    protected array $_allowedCodePools = ['local', 'community'];
    /** @var list<string> */
    protected array $_coreNamespaces = ['Mage', 'Zend', 'Maho', 'Enterprise'];
    /** @var array<string, list<string>> */
    protected array $_additionalCoreModules = [
        'community' => ['Cm_RedisSession', 'Phoenix_Moneybookers', 'Find_Feed', 'Social_Facebook'],
        'local'     => [],
        'core'      => [],
    ];

    /**
     * List of supported commands and aliases
     *
     * @var array<string, array{method: string, priority?: int}>
     */
    protected array $_supportedCommands = [
        // Main data generation commands
        'version' => [
            'method'      => '_generateMagentoVersionData',
        ],
        'classrewrites' => [
            'method'      => '_generateClassRewritesData',
        ],
        'classrewriteconflicts' => [
            'method'      => '_generateClassRewriteConflictsData',
        ],
        'hardclassrewrites' => [
            'method'      => '_generateFileRewritesData',
        ],
        'controllerrewrites' => [
            'method'      => '_generateControllerRewritesData',
        ],
        'routerrewrites' => [
            'method'      => '_generateRouterRewritesData',
        ],
        'configuration' => [
            'method'      => '_generateConfigurationData',
        ],
        'localxml' => [
            'method'      => '_generateEtcLocalXmlData',
        ],
        'etcenterprisexml' => [
            'method'      => '_generateEtcEnterpriseXmlData',
        ],
        'etcconfigxml' => [
            'method'      => '_generateEtcConfigXmlData',
        ],
        'environment' => [
            'method'      => '_generateEnvironmentData',
        ],
        'mysqlstatus' => [
            'method'      => '_generateMysqlStatusData',
        ],
        'logfiles' => [
            'method'      => '_generateLogFilesData',
        ],
        'datacount' => [
            'method'      => '_generateCountData',
        ],
        'corruptedfiles' => [
            'method'      => '_generateCorruptedCoreFilesData',
        ],
        'missingfiles' => [
            'method'      => '_generateMissingCoreFilesData',
        ],
        'newfiles' => [
            'method'      => '_generateNewLocalFilesData',
        ],
        'patches' => [
            'method'      => '_generateProvidedPatchesData',
        ],
        'filepermissions' => [
            'method'      => '_generateFilePermissionsData',
        ],
        'corruptedtables' => [
            'method'      => '_generateCorruptedCoreDbTablesData',
        ],
        'missingtables' => [
            'method'      => '_generateMissingCoreDbTablesData',
        ],
        'newtables' => [
            'method'      => '_generateNewDbTablesData',
        ],
        'tablesstatus' => [
            'method'      => '_generateDbTablesStatusData',
        ],
        'dbroutines' => [
            'method'      => '_generateDbRoutinesListData',
        ],
        'missingdbroutines' => [
            'method'      => '_generateMissingDbRoutinesData',
        ],
        'newdbroutines' => [
            'method'      => '_generateNewDbRoutinesData',
        ],
        'dbtriggers' => [
            'method'      => '_generateDbTriggersListData',
        ],
        'missingdbtriggers' => [
            'method'      => '_generateMissingDbTriggersData',
        ],
        'newdbtriggers' => [
            'method'      => '_generateNewDbTriggersData',
        ],

        // Duplicates: categories, products, orders, users
        'categoryduplicates' => [
            'method'      => '_generateCategoryDuplicates',
        ],
        'productduplicates' => [
            'method'      => '_generateProductDuplicates',
        ],
        'orderduplicates' => [
            'method'      => '_generateOrderDuplicates',
        ],
        'userduplicates' => [
            'method'      => '_generateUserDuplicates',
        ],
        // Corrupted data
        'corruptedcategoriesdata' => [
            'method'      => '_generateCorruptedCategoriesData',
        ],

        // Websites, Stores, Store Views
        'websitestree' => [
            'method'      => '_generateWebsitesTreeData',
        ],
        'websiteslist' => [
            'method'      => '_generateWebsitesData',
        ],
        'storeslist' => [
            'method'      => '_generateStoresData',
        ],
        'storeviewslist' => [
            'method'      => '_generateStoreViewsData',
        ],

        // Shipping and Payment methods information
        'shippingmethods' => [
            'method'      => '_generateShippingMethodsData',
        ],
        'paymentmethods' => [
            'method'      => '_generatePaymentMethodsData',
        ],
        'paymentsmatrix' => [
            'method'      => '_generatePaymentsFunctionalityMatrixData',
        ],

        // Cache, Index, Compiler, Cron status
        'cachestatus' => [
            'method'      => '_generateCacheStatusData',
        ],
        'indexstatus' => [
            'method'      => '_generateIndexStatusData',
        ],
        'compilerstatus' => [
            'method'      => '_generateCompilerStatusData',
        ],
        'cronstatus' => [
            'method'      => '_generateCronStatusData',
        ],
        'cronerrors' => [
            'method'      => '_generateCronErrorsData',
        ],
        'cronschedules' => [
            'method'      => '_generateCronSchedulesData',
        ],

        // Events
        'allevents' => [
            'method'      => '_generateAllEventsData',
        ],
        'coreevents' => [
            'method'      => '_generateCoreEventsData',
        ],
        'eeevents' => [
            'method'      => '_generateEnterpriseEventsData',
        ],
        'customevents'  => [
            'method'      => '_generateCustomEventsData',
        ],

        // Attributes
        'entitytypes' => [
            'method'      => '_generateAllEntityTypesData',
        ],
        'allattributes' => [
            'method'      => '_generateAllEavAttributesData',
        ],
        'newattributes' => [
            'method'      => '_generateNewEavAttributesData',
        ],
        'userattributes' => [
            'method'      => '_generateUserDefinedEavAttributesData',
        ],
        'categoryattributes' => [
            'method'      => '_generateCategoryEavAttributesData',
        ],
        'productattributes' => [
            'method'      => '_generateProductEavAttributesData',
        ],
        'customerattributes' => [
            'method'      => '_generateCustomerEavAttributesData',
        ],
        'customeraddressattributes' => [
            'method'      => '_generateCustomerAddressEavAttributesData',
        ],
        'rmaitemattributes' => [
            'method'      => '_generateRMAItemEavAttributesData',
        ],

        // Modules
        'allmodules' => [
            'method'      => '_generateAllModulesData',
        ],
        'coremodules' => [
            'method'      => '_generateCoreModulesData',
        ],
        'eemodules' => [
            'method'      => '_generateEnterpriseModulesData',
        ],
        'custommodules' => [
            'method'      => '_generateCustomModulesData',
        ],
        'disabledmodules' => [
            'method'      => '_generateDisabledModulesData',
        ],

        // Cron jobs
        'allcronjobs' => [
            'method'      => '_generateAllCronJobsData',
        ],
        'corecronjobs' => [
            'method'      => '_generateCoreCronJobsData',
        ],
        'eecronjobs' => [
            'method'      => '_generateEnterpriseCronJobsData',
        ],
        'customcronjobs' => [
            'method'      => '_generateCustomCronJobsData',
        ],

        // Design Themes, Skins
        'themes' => [
            'method'      => '_generateDesignThemeListData',
        ],
        'themesconfig' => [
            'method'      => '_generateDesignThemeConfigData',
        ],
        'skins' => [
            'method'      => '_generateDesignSkinsListData',
        ],
    ];

    /**
     * Command priorities list
     *
     * @var array<string, int>
     */
    protected array $_commandPriorities = [
        // Initial information
        'version'           => 40,
        'datacount'         => 50,
        'websitestree'      => 60,
        'cachestatus'       => 70,
        'indexstatus'       => 80,
        'compilerstatus'    => 90,
        'cronstatus'        => 100,
        'cronerrors'        => 110,
        'logfiles'          => 120,

        // Corruption
        'corruptedfiles'            => 130,
        'corruptedtables'           => 140,
        'corruptedcategoriesdata'   => 150,
        'categoryduplicates'        => 160,
        'productduplicates'         => 170,
        'orderduplicates'           => 180,
        'userduplicates'            => 190,

        // Customization
        'classrewrites'         => 200,
        'classrewriteconflicts' => 210,
        'hardclassrewrites'     => 230,
        'controllerrewrites'    => 240,
        'routerrewrites'        => 250,
        'custommodules'         => 260,
        'disabledmodules'       => 270,
        'patches'               => 280,
        'missingfiles'          => 290,
        'newfiles'              => 300,
        'missingtables'         => 310,
        'newtables'             => 320,
        'missingdbroutines'     => 330,
        'newdbroutines'         => 340,
        'missingdbtriggers'     => 350,
        'newdbtriggers'         => 360,
        'customevents'          => 370,
        'userattributes'        => 380,
        'newattributes'         => 390,
        'customcronjobs'        => 400,


        // System
        'environment'       => 410,
        'mysqlstatus'       => 420,
        'filepermissions'   => 430,
        'tablesstatus'      => 440,
        'dbroutines'        => 450,
        'dbtriggers'        => 460,

        // Configuration
        'configuration'     => 470,
        'themesconfig'      => 480,
        'etcenterprisexml'  => 490,
        'localxml'          => 500,
        'etcconfigxml'      => 510,
        'shippingmethods'   => 520,
        'paymentmethods'    => 530,

        // Data
        'websiteslist'              => 540,
        'storeslist'                => 550,
        'storeviewslist'            => 560,
        'entitytypes'               => 570,
        'themes'                    => 580,
        'skins'                     => 590,
        'allattributes'             => 600,
        'categoryattributes'        => 610,
        'productattributes'         => 620,
        'customerattributes'        => 630,
        'customeraddressattributes' => 640,
        'rmaitemattributes'         => 650,
        'paymentsmatrix'            => 660,
        'cronschedules'             => 670,
        'allevents'                 => 680,
        'coreevents'                => 690,
        'eeevents'                  => 700,
        'allmodules'                => 710,
        'coremodules'               => 720,
        'eemodules'                 => 730,
        'allcronjobs'               => 740,
        'corecronjobs'              => 750,
        'eecronjobs'                => 760,
    ];

    /**
     * Commands list to run
     *
     * @var list<string>
     */
    protected array $_inputCommands = [];

    /**
     * List of successfully executed commands
     *
     * @var list<string>
     */
    protected array $_succeededCommands = [];

    /**
     * Contain all sysreport tool generated data
     *
     * @var array<string, mixed>
     */
    protected array $_systemReport = [];

    /**
     * Fields in local.xml file that must be hidden due to privacy
     *
     * @var list<string>
     */
    protected array $_xmlConfigRestrictedFields = ['username', 'password', 'key'];

    /**
     * DB Tables to skip when generating DB tables reports
     *
     * @var list<string>
     */
    protected array $_skipDBTablesToCheck = [
        'enterprise_support_backup',
        'enterprise_support_backup_item',
        'enterprise_support_sysreport',
    ];

    /**
     * Files to skip when generating files reports
     *
     * @var list<string>
     */
    protected array $_skipFilesToCheck = [
        'app/code/core/Enterprise/Support/*',
        'app/design/adminhtml/default/default/layout/enterprise/support.xml',
        'app/design/adminhtml/default/default/template/enterprise/support/*',
        'public/js/enterprise/adminhtml/support.js',
        'public/skin/adminhtml/default/default/support/*',
        'app/etc/modules/Enterprise_Support.xml',
        'app/locale/en_US/Enterprise_Support.csv',
        'lib/Support/*',
        'shell/support/*',
    ];

    /**
     * Generate supported commands and its class methods
     * Sort supported commands by their priority to order them for execution
     *
     * Instantiate core resource model and get read connection
     * Determine Magento version and check if it is supported by system report tool
     */
    public function __construct()
    {
        register_shutdown_function([$this, 'destruct']);
        $this->_magentoVersion = Mage::getVersion();
        if (version_compare($this->_magentoVersion, self::REPORT_EARLIEST_SUPPORTED_MAGENTO_VERSION, '<')) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('You are running the sysreport tool on Magento Enterprise Edition %s. This version of Magento is currently not compatible with the tool.', $this->_magentoVersion),
            );
        }

        foreach ($this->_supportedCommands as $key => $info) {
            // Set default priority for command
            if (!array_key_exists($key, $this->_commandPriorities)) {
                $this->_supportedCommands[$key]['priority'] = self::REPORT_COMMAND_DEFAULT_PRIORITY;
            } else {
                $this->_supportedCommands[$key]['priority'] = $this->_commandPriorities[$key];
            }
        }

        uasort($this->_supportedCommands, $this->commandPriorityCompare(...));
        $resourceModel = Mage::getResourceSingleton('enterprise_support/sysreport');
        if (!$resourceModel instanceof Enterprise_Support_Model_Resource_Sysreport) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('Unable to load system report resource model.'),
            );
        }
        $this->_resourceModel = $resourceModel;
        $readConnection = $resourceModel->getReadConnection();
        $this->_readConnection = $readConnection ?: null;
    }

    /**
     * Clean up temporary files on shutdown
     */
    public function destruct(): void
    {
        try {
            $varDir = Mage::getBaseDir('var');
        } catch (Throwable) {
            return;
        }

        $edition   = strtolower($this->_magentoEdition);
        $localFile = $varDir . DS . 'support' . DS;
        $localFile .= sprintf(self::REPORT_FILES_CHECK_SUM_LOCAL_DATA_FILE_MASK, $edition, $this->_magentoVersion);
        if (file_exists($localFile)) {
            @unlink($localFile);
        }

        $localFile = $varDir . DS . 'support' . DS;
        $localFile .= sprintf(self::REPORT_DB_STRUCTURE_SNAPSHOT_LOCAL_FILE_MASK, $edition, $this->_magentoVersion);
        if (file_exists($localFile)) {
            @unlink($localFile);
        }
    }

    /**
     * Build the full path of a versioned reference snapshot file.
     */
    protected function _getReferenceFilePath(string $fileMask): string
    {
        return Mage::getBaseDir('lib') . DS . 'Support' . DS . 'ref' . DS
            . sprintf($fileMask, strtolower($this->_magentoEdition), $this->_magentoVersion);
    }

    /**
     * Check whether a reference snapshot is available for this edition/version.
     */
    protected function _isReferenceFileAvailable(string $fileMask): bool
    {
        return is_readable($this->_getReferenceFilePath($fileMask));
    }

    /**
     * Build a report section explaining that a reference snapshot is unavailable.
     *
     * @return array<string, array{header: list<string>, data: list<list<string>>}>
     */
    protected function _getReferenceUnavailableReport(string $title, string $fileMask): array
    {
        return [
            $title => [
                'header' => ['Message'],
                'data' => [[
                    sprintf(
                        'Reference data "%s" is not available. Install or generate the reference snapshot for %s %s to run this report.',
                        basename($this->_getReferenceFilePath($fileMask)),
                        $this->_magentoEdition,
                        $this->_magentoVersion,
                    ),
                ]],
            ],
        ];
    }

    /**
     * Resolve the configured database engine without issuing engine-specific SQL.
     */
    protected function _getDatabaseEngine(): string
    {
        if (!$this->_readConnection) {
            return '';
        }

        try {
            $config = $this->_readConnection->getConfig();
        } catch (Throwable) {
            $config = [];
        }

        $engine = strtolower(trim((string) ($config['engine'] ?? '')));
        if ($engine === '') {
            $candidate = strtolower(trim((string) ($config['model'] ?? '')) . ' ' . trim((string) ($config['type'] ?? '')));
            if (str_contains($candidate, 'mysql')) {
                $engine = 'mysql';
            } elseif (str_contains($candidate, 'pgsql') || str_contains($candidate, 'postgres')) {
                $engine = 'pgsql';
            } elseif (str_contains($candidate, 'sqlite')) {
                $engine = 'sqlite';
            }
        }
        if ($engine === '') {
            $class = strtolower($this->_readConnection::class);
            if (str_contains($class, 'mysql')) {
                $engine = 'mysql';
            } elseif (str_contains($class, 'pgsql')) {
                $engine = 'pgsql';
            } elseif (str_contains($class, 'sqlite')) {
                $engine = 'sqlite';
            }
        }

        return $engine;
    }

    protected function _isMysqlDatabase(): bool
    {
        return $this->_getDatabaseEngine() === 'mysql';
    }

    protected function _isModuleEnabledForTool(string $moduleName): bool
    {
        try {
            return (bool) Mage::helper('core')->isModuleEnabled($moduleName);
        } catch (Throwable) {
            return false;
        }
    }

    protected function _isEnterpriseUrlRewriteEnabled(): bool
    {
        return $this->_isModuleEnabledForTool('Enterprise_UrlRewrite');
    }

    /**
     * Determine if a path belongs to the code files monitored by the file reports.
     */
    protected function _isMonitoredPath(string $relativePath, bool $isFile): bool
    {
        $path = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($path === '') {
            return false;
        }
        if (in_array($path, ['app', 'lib', 'shell', 'public', 'public/js', 'public/skin'], true)) {
            return true;
        }
        if (str_starts_with($path, 'app/')
            || str_starts_with($path, 'lib/')
            || str_starts_with($path, 'shell/')
            || str_starts_with($path, 'public/js/')
            || str_starts_with($path, 'public/skin/')
        ) {
            return true;
        }

        // Files directly under public/ (index.php, api.php, rest.php, .htaccess)
        return $isFile && str_starts_with($path, 'public/') && substr_count($path, '/') === 1;
    }

    protected function _stripTablePrefix(string $tableName, string $tablePrefix): string
    {
        if ($tablePrefix !== '' && str_starts_with($tableName, $tablePrefix)) {
            return substr($tableName, strlen($tablePrefix));
        }
        return $tableName;
    }

    protected function _normalizeFkAction(mixed $action): string
    {
        $action = strtoupper(trim((string) $action));
        return $action === 'NO ACTION' ? '' : $action;
    }

    /**
     * Retrieve current Magento instance host name based on base url
     */
    public function getClientHost(): string
    {
        $url = 'unknown';
        if ($this->_readConnection) {
            $url = (string) Mage::getStoreConfig('web/secure/base_url', Mage_Core_Model_App::ADMIN_STORE_ID);
        }
        $urlInfo = $this->_parseUrl($url);
        $host = null;
        if ($urlInfo) {
            if (isset($urlInfo['host'])) {
                $host = $urlInfo['host'];
            }
            if (isset($urlInfo['ip'])) {
                $host = $urlInfo['ip'];
            }
        }
        $host ??= 'N/A';

        return $host;
    }

    /**
     * Compare method used to sort commands before execution
     *
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    public function commandPriorityCompare(array $a, array $b): int
    {
        return (int) ($a['priority'] ?? 0) <=> (int) ($b['priority'] ?? 0);
    }

    /**
     * Run command(s) to generate system reports
     *
     * @param array<int, string>|string $commandsList
     */
    public function run(array|string $commandsList): static
    {
        $currentDevMode = Mage::getIsDeveloperMode();
        if ($currentDevMode) {
            $this->_debug = true;
        }
        Mage::setIsDeveloperMode(true);

        $_inputCommands = $this->_setInputCommands($commandsList);

        $this->_log(null, str_repeat('=', 80));
        $this->_log(null, 'Report START');
        $this->_log(null, str_repeat('=', 80));

        /**
         * Run requested commands
         */
        foreach ($this->_supportedCommands as $cmd => $info) {
            if ((in_array($cmd, $_inputCommands)) && !empty($info['method'])) {
                $result = false;
                try {
                    $methodTitle = strtolower(preg_replace('/(.)([A-Z])/', '$1 $2', $info['method']));
                    $methodTitle = trim($methodTitle, '_');
                    $this->_log(null, 'Started ' . $methodTitle . ' [' . $cmd . ']');

                    $result = call_user_func([self::class, $info['method']]);

                    $this->_log(null, 'Finished ' . $methodTitle . ' [' . $cmd . ']');
                } catch (Exception $e) {
                    $this->_log($e);
                }

                if ($result && is_array($result)) {
                    $this->_systemReport[$cmd] = $result;
                    $this->_succeededCommands[] = $cmd;
                }
            }
        }
        $this->_log(null, str_repeat('=', 80));
        $this->_log(null, 'Report END');
        $this->_log(null, str_repeat('=', 80));

        Mage::setIsDeveloperMode($currentDevMode);

        return $this;
    }

    /**
     * Retrieve generated system report data
     *
     * @return array<mixed>
     */
    public function getReport(): array
    {
        return $this->_systemReport;
    }

    /**
     * Getter for sysreport tool version
     */
    public function getVersion(): string
    {
        return self::REPORT_CLASS_VERSION;
    }

    /**
     * Retrieve successfully executed commands list
     *
     * @return array<mixed>
     */
    public function getSucceededCommands(): array
    {
        return $this->_succeededCommands;
    }

    ################################################
    ###                 FILES                    ###
    ################################################

    /**
     * Generate corrupted core files report
     *
     * @return array<mixed>
     */
    protected function _generateCorruptedCoreFilesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Modified Core Files',
                self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK,
            );
        }
        $checkSumData   = $this->_getFilesCheckSumData();
        $referenceData  = $checkSumData['reference_data'];
        $localData      = $checkSumData['local_data'];

        $newLocalFiles  = array_diff_key($localData, $referenceData);
        $difference     = array_diff_assoc($localData, $newLocalFiles);
        $difference     = array_diff_assoc($difference, $referenceData);
        $_data          = array_keys($difference);
        $systemReport = $data = [];

        foreach ($_data as $file) {
            $data[] = [$file];
        }

        $systemReport['Modified Core Files'] = [
            'header' => ['File'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate missing core files report
     *
     * @return array<mixed>
     */
    protected function _generateMissingCoreFilesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Missing Core Files',
                self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK,
            );
        }
        $checkSumData     = $this->_getFilesCheckSumData();
        $referenceData    = $checkSumData['reference_data'];
        $localData        = $checkSumData['local_data'];

        $absentLocalFiles = array_diff_key($referenceData, $localData);
        $_data            = array_keys($absentLocalFiles);
        $systemReport = $data = [];

        foreach ($_data as $file) {
            $data[] = [$file];
        }

        $systemReport['Missing Core Files'] = [
            'header' => ['File'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate new local files report
     *
     * @return array<mixed>
     */
    protected function _generateNewLocalFilesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'New Files',
                self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK,
            );
        }
        $checkSumData   = $this->_getFilesCheckSumData();
        $referenceData  = $checkSumData['reference_data'];
        $localData      = $checkSumData['local_data'];

        $newLocalFiles  = array_diff_key($localData, $referenceData);
        $data = [];
        $filesByPriority = [
            'app' . DS . 'code' . DS => [],
            'app' . DS . 'design' . DS => [],
            'lib' . DS => [],
            'public' . DS . 'js' . DS => [],
            'public' . DS . 'skin' . DS => [],
            '__other__files__' => [],
        ];
        $maxFilesToDisplayPerPath = floor(self::TABLE_DATA_ROW_MAXIMUM_COUNT_FOR_OUTPUT / sizeof($filesByPriority));
        foreach ($newLocalFiles as $fileName => $sum) {
            if (in_array($fileName, $this->_skipFilesToCheck)) {
                continue;
            }
            foreach ($this->_skipFilesToCheck as $_path) {
                if (!str_ends_with($_path, '*')) {
                    continue;
                }
                $_path = substr($_path, 0, -1);
                if (str_contains($fileName, $_path)) {
                    continue 2;
                }
            }

            $prioritized = false;
            foreach ($filesByPriority as $path => $files) {
                if (sizeof($filesByPriority[$path]) >= $maxFilesToDisplayPerPath) {
                    continue;
                }
                if (str_starts_with($fileName, $path)) {
                    $filesByPriority[$path][] = $fileName;
                    $prioritized = true;
                    break;
                }
            }
            if (!$prioritized) {
                $filesByPriority['__other__files__'][] = $fileName;
            }
        }

        foreach ($filesByPriority as $files) {
            foreach ($files as $file) {
                $data[] = [$file];
            }
        }

        $systemReport = [];
        $systemReport['New Files'] = [
            'header' => ['File'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Get files check sum data
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _getFilesCheckSumData(): array
    {
        $edition        = strtolower($this->_magentoEdition);
        $refPath        = Mage::getBaseDir('lib') . DS . 'Support' . DS . 'ref' . DS;
        $referenceFile  = sprintf(self::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK, $edition, $this->_magentoVersion);
        $localPath      = Mage::getBaseDir('var') . DS . 'support' . DS;
        $localFile      = sprintf(self::REPORT_FILES_CHECK_SUM_LOCAL_DATA_FILE_MASK, $edition, $this->_magentoVersion);

        if (!is_readable($refPath . $referenceFile)) {
            throw new Exception(
                $referenceFile . ' doesn\'t exist or it is not readable. Checking files can\'t be performed.',
            );
        }
        if (!file_exists($localPath . $localFile)) {
            $this->_generateLocalFilesCheckSumData();
        }
        if (!is_readable($localPath . $localFile)) {
            throw new Exception(
                $localFile . ' wasn\'t generated or it is not readable. Checking files can\'t be performed.',
            );
        }

        $referenceContent = file_get_contents($refPath . $referenceFile);
        $localContent = file_get_contents($localPath . $localFile);
        $referenceData = unserialize((string) $referenceContent, ['allowed_classes' => false]);
        $localData = unserialize((string) $localContent, ['allowed_classes' => false]);
        if (!is_array($referenceData) || !is_array($localData)
            || !array_key_exists('file_hashes', $referenceData) || !array_key_exists('file_hashes', $localData)
        ) {
            throw new Exception(
                'Sha1 hash data is corrupted. Checking files can\'t be performed.',
            );
        }

        return ['reference_data' => $referenceData['file_hashes'], 'local_data' => $localData['file_hashes']];
    }

    /**
     * Generate sha1 hashes for local files
     *
     * @throws Exception
     */
    protected function _generateLocalFilesCheckSumData(): bool
    {
        $path = Mage::getBaseDir('var') . DS . 'support' . DS;
        $edition = strtolower($this->_magentoEdition);
        $filename = sprintf(self::REPORT_FILES_CHECK_SUM_LOCAL_DATA_FILE_MASK, $edition, $this->_magentoVersion);

        if (!is_dir($path)) {
            mkdir($path);
            chmod($path, 0777);
        }

        if (!is_writable($path)) {
            throw new Exception(
                'Can\'t write to var' . DS . 'support' . DS
                . ' directory. Local files check sum data wasn\'t generated.',
            );
        }

        $result = $this->_getRecursiveCheckSum($this->_getRootPath(), true);
        $filesNumber = sizeof($result);
        $this->_log(null, 'Got sha1 sum for "' . $filesNumber . '" files.');
        $writtenBytes = file_put_contents($path . $filename, serialize(['file_hashes' => $result]));
        $this->_log(
            null,
            ($writtenBytes !== false
                ? 'File "' . $filename . '" was successfully generated.'
                : 'File "' . $filename . '" wasn\'t generated!'),
        );

        return $writtenBytes !== false;
    }

    /**
     * Get files check sum recursively
     *
     * @return array<mixed>
     */
    protected function _getRecursiveCheckSum(string $directory, bool $resetStaticData = false): array
    {
        static $filesNumber = 0;
        if ($resetStaticData) {
            $filesNumber = 0;
        }
        $result = [];
        $iterator = new DirectoryIterator($directory);
        $rootDirectory = $this->_getRootPath();

        foreach ($iterator as $file) {
            $fileName = $file->getFilename();
            $filePath = $file->getPathname();
            $relativePath = str_replace($rootDirectory, '', $filePath);

            if ($fileName == 'Thumbs.db'
                || $relativePath == 'app' . DS . 'etc' . DS . 'local.xml'
                || $relativePath == 'app' . DS . 'etc' . DS . 'modules'
                . DS . 'XEnterprise_Enabler.xml'
                || in_array($fileName, ['.', '..', '.git', '.svn', '.gitignore', '.idea'])
                || (str_starts_with($relativePath, '.') && $fileName != '.htaccess' && $fileName != '.htaccess.sample')
                // Keep app/, lib/, shell/, public/js, public/skin and public root files (except root files)
                || ($relativePath != $fileName && !$this->_isMonitoredPath($relativePath, $file->isFile()))
            ) {
                continue;
            }

            if ($file->isFile()) {
                // Convert path to Unix style (because checking files method is using Unix style paths)
                $relativePath = str_replace('\\', '/', $relativePath);
                $result[$relativePath] = is_readable($filePath) ? sha1_file($filePath) : '0';

                $filesNumber++;
                if ($filesNumber % 1500 == 0) {
                    $this->_log(null, $filesNumber . ' files processed...');
                }
            } elseif ($file->isDir()) {
                $_result = (array) $this->_getRecursiveCheckSum($filePath);
                $result = array_merge($result, $_result);
            }
        }

        return $result;
    }

    /**
     * Generate provided patches report
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateProvidedPatchesData(): array
    {
        clearstatcache();
        $appliedPatchesData = $systemReport = [];

        $appliedPatchesListFile = Mage::getBaseDir('etc') . DIRECTORY_SEPARATOR
            . self::REPORT_APPLIED_PATCHES_LIST_FILE_NAME;
        if (is_file($appliedPatchesListFile) && is_readable($appliedPatchesListFile)
            && $this->_getFileSize($appliedPatchesListFile) < self::REPORT_APPLIED_PATCHES_LIST_FILE_MAX_SIZE
        ) {
            try {
                $appliedListData = file($appliedPatchesListFile) ?: [];
                foreach ($appliedListData as $line) {
                    $data = explode('|', $line);
                    $data = array_map(trim(...), $data);
                    if (sizeof($data) < 7) {
                        continue;
                    }
                    $appliedPatchesData[] = [
                        $data[0],
                        $data[1],
                        $data[3],
                        $data[2],
                        isset($data[7]) ? 'Yes' : 'No',
                        $data[4],
                    ];
                }
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        $systemReport['Applied Solutions List'] = [
            'header' => ['Date', 'Solution', 'Solution Version', 'Magento Version', 'Reversion', 'Commit'],
            'data' => $appliedPatchesData,
        ];

        $baseDir = $this->_getRootPath();
        $filesList = $this->_getFilesList($baseDir, 1, self::REPORT_FILE_LIST_FILES, [], '^.*\.patch$');
        $filesList = array_merge(
            $filesList,
            $this->_getFilesList($baseDir, 1, self::REPORT_FILE_LIST_FILES, [], '^PATCH.+\.sh$'),
        );
        $baseDirNameLength = strlen($baseDir);
        $data = [];

        foreach ($filesList as $file) {
            $data[] = [
                substr($file, $baseDirNameLength),
                $this->_formatBytes($this->_getFileSize($file), 3, 'IEC'),
                date('r', (int) filemtime($file)),
            ];
        }

        $systemReport['Patch Files List'] = [
            'header' => ['Patch', 'Size', 'Last Update'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate files permissions report
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateFilePermissionsData(): array
    {
        clearstatcache();
        $baseDir = $this->_getRootPath();
        $openDirList = [
            'app',
            'app' . DS . 'etc',
            'public',
            'public' . DS . 'media',
            'shell',
            'var',
            'var' . DS . 'locks',
            'var' . DS . 'log',
        ];
        foreach ($openDirList as &$directory) {
            $directory = $baseDir . $directory;
        }

        $filesList = $this->_getFilesList($baseDir, 2, self::REPORT_FILE_LIST_ALL, $openDirList);
        $baseDirNameLength = strlen($baseDir);
        $rootFiles = $restFiles = [];
        sort($filesList);
        foreach ($filesList as $file) {
            $fileParts = explode('/', substr($file, $baseDirNameLength));
            if (is_file($file) && sizeof($fileParts) == 1) {
                $rootFiles[] = $file;
            } else {
                $restFiles[] = $file;
            }
        }
        $filesList = array_merge($restFiles, $rootFiles);

        $data = [];
        $everyFilesNumber = (int) ceil(count($filesList) / 50);

        $filesNumber = 0;
        $directoryFilesCounter = [];
        foreach ($filesList as $file) {
            try {
                $filesNumber++;
                if ($filesNumber % ($everyFilesNumber * 8) == 0) {
                    $this->_log(null, $filesNumber . ' files processed...');
                }

                $fileName       = substr($file, $baseDirNameLength);
                $path           = dirname($fileName);
                $fileParts      = explode('/', $fileName);
                $fileName       = array_pop($fileParts);
                $pathPartsSize  = sizeof($fileParts);
                $fileName       = str_repeat('    ', $pathPartsSize) . $fileName
                    . (is_dir($file) ? DIRECTORY_SEPARATOR : '');

                $directoryFilesCounter[$path] ??= 0;
                $directoryFilesCounter[$path]++;
                if ($directoryFilesCounter[$path] > self::TABLE_DATA_PERMISSIONS_REPORT_MAX_FILES_PER_DIRECTORY
                    && $path != '.' && $path != '..'
                ) {
                    continue;
                }

                $data[] = [
                    $fileName . ($this->_isLink($file) ? ' -> ' . $this->_readlink($file) : ''),
                    $this->_parsePermissions((int) @fileperms($file)),
                    $this->_getFileOwner($file),
                    is_file($file)
                        ? $this->_formatBytes($this->_getFileSize($file) ?? 0, 3, 'IEC')
                        : $this->_formatBytes($this->_getDirSize($file), 3, 'IEC'),
                    date('r', (int) filemtime($file)),
                ];
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        $systemReport = [];
        $systemReport['Files Permissions'] = [
            'header' => ['File', 'Permissions', 'Owner', 'Size', 'Last Update'],
            'data' => $data,
        ];

        return $systemReport;
    }

    ################################################
    ###                  DATABASE                ###
    ################################################

    /**
     * Generate DB corrupted tables report
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCorruptedCoreDbTablesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Modified Core Tables',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $tablesReport = $this->_getDbStructureData('tables');
        $tablesReport  = $this->_compareTablesStructure($tablesReport['local_data'], $tablesReport['reference_data']);
        $systemReport  = [];

        $systemReport['Modified Core Tables'] = [
            'header' => ['Name', 'Missing Data', 'New Data', 'Corrupted Data'],
            'data' => $tablesReport['corrupted'],
        ];

        return $systemReport;
    }

    /**
     * Generate DB missing tables report
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateMissingCoreDbTablesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Missing Core Tables',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $tablesReport = $this->_getDbStructureData('tables');
        $tablesReport = $this->_compareTablesStructure($tablesReport['local_data'], $tablesReport['reference_data']);
        $systemReport = [];

        $systemReport['Missing Core Tables'] = [
            'header' => ['Name'],
            'data' => $tablesReport['missing'],
        ];

        return $systemReport;
    }

    /**
     * Generate DB new tables report
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateNewDbTablesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'New DB Tables',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $tablesReport = $this->_getDbStructureData('tables');
        $tablesReport = $this->_compareTablesStructure($tablesReport['local_data'], $tablesReport['reference_data']);
        $systemReport = [];

        $systemReport['New DB Tables'] = [
            'header' => ['Name'],
            'data' => $tablesReport['new'],
        ];

        return $systemReport;
    }

    /**
     * Generate stored functions and procedures list for current DB
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateDbRoutinesListData(): array
    {
        $routines = $data = [];
        try {
            $routines = $this->_getMySQLRoutinesList();
        } catch (Exception $e) {
            $this->_log($e);
        }

        if ($routines) {
            foreach ($routines as $name => $routine) {
                $data[] = [$name, $routine['type'], $routine['comment']];
            }
        }

        $systemReport = [];
        $systemReport['DB Routines List'] = [
            'header' => ['Name', 'Type', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate missing stored functions and procedures list for current DB
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateMissingDbRoutinesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Missing DB Routines List',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $structure      = $this->_getDbStructureData('routines');
        $routines       = array_diff_key($structure['reference_data'], $structure['local_data']);
        $systemReport   = $data = [];

        if ($routines) {
            foreach ($routines as $name => $routine) {
                $data[] = [$name, $routine['type'], $routine['comment']];
            }
        }

        $systemReport['Missing DB Routines List'] = [
            'header' => ['Name', 'Type', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate missing stored functions and procedures list for current DB
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateNewDbRoutinesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'New DB Routines List',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $structure      = $this->_getDbStructureData('routines');
        $routines       = array_diff_key($structure['local_data'], $structure['reference_data']);
        $systemReport   = $data = [];

        if ($routines) {
            foreach ($routines as $name => $routine) {
                $data[] = [$name, $routine['type'], $routine['comment']];
            }
        }

        $systemReport['New DB Routines List'] = [
            'header' => ['Name', 'Type', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate triggers list for current DB
     *
     * @return array<mixed>
     */
    protected function _generateDbTriggersListData(): array
    {
        $triggers = $data = [];
        try {
            $triggers = $this->_getMySQLTriggersList();
        } catch (Exception $e) {
            $this->_log($e);
        }

        if ($triggers) {
            foreach ($triggers as $name => $trigger) {
                $data[] = [$name, $trigger['comment']];
            }
        }

        $systemReport = [];
        $systemReport['DB Triggers List'] = [
            'header' => ['Name', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate missing triggers list for current DB
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateMissingDbTriggersData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'Missing DB Triggers List',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $structure      = $this->_getDbStructureData('triggers');
        $triggers       = array_diff_key($structure['reference_data'], $structure['local_data']);
        $systemReport   = $data = [];

        if ($triggers) {
            foreach ($triggers as $name => $trigger) {
                $data[] = [$name, $trigger['comment']];
            }
        }

        $systemReport['Missing DB Triggers List'] = [
            'header' => ['Name', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate new triggers list for current DB
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateNewDbTriggersData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'New DB Triggers List',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $structure      = $this->_getDbStructureData('triggers');
        $triggers       = array_diff_key($structure['local_data'], $structure['reference_data']);
        $systemReport   = $data = [];

        if ($triggers) {
            foreach ($triggers as $name => $trigger) {
                $data[] = [$name, $trigger['comment']];
            }
        }

        $systemReport['New DB Triggers List'] = [
            'header' => ['Name', 'Comment'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Compare local tables structure to reference (clean installation) and retrieve report
     *
     * @param array<mixed> $localTablesStructure
     * @param array<mixed> $referenceTablesStructure
     *
     * @return array<mixed>
     */
    protected function _compareTablesStructure(array $localTablesStructure, array $referenceTablesStructure): array
    {
        $corruptedLocalTablesReport = $missingTablesReport = $newTablesReport = [];

        // Collecting tables that are exist in local installation but not exist on clean native magento - New Tables
        $_newTablesReport = array_diff(array_keys($localTablesStructure), array_keys($referenceTablesStructure));
        foreach ($_newTablesReport as $table) {
            if (in_array($table, $this->_skipDBTablesToCheck)) {
                continue;
            }
            $newTablesReport[] = [$table];
        }

        // Collecting differences in tables structures
        foreach ($referenceTablesStructure as $table => $tableProp) {
            try {
                if (!isset($localTablesStructure[$table])) {
                    $missingTablesReport[] = [$table];
                } else {
                    $data = [];
                    $tableProp['keys_structure'] = [];
                    $tableProp['constraints_structure'] = [];
                    $localTablesStructure[$table]['keys_structure'] = [];
                    $localTablesStructure[$table]['constraints_structure'] = [];

                    // Compare columns
                    // Missing
                    $list = array_diff_key($tableProp['fields'], $localTablesStructure[$table]['fields']);
                    if ($list) {
                        $data[0][] = 'Columns: ' . join(', ', array_keys($list));
                    }
                    // New
                    $list = array_diff_key($localTablesStructure[$table]['fields'], $tableProp['fields']);
                    if ($list) {
                        $data[1][] = 'Columns: ' . join(', ', array_keys($list));
                    }

                    /**
                     * Compare indexes
                     */
                    // Prepare keys structure info for reference and local tables
                    foreach ($tableProp['keys'] as $keyInfo) {
                        $keyStructureHash = md5($keyInfo['type'] . join(':', $keyInfo['fields']));
                        $tableProp['keys_structure'][$keyStructureHash] = $keyInfo['name'];
                    }
                    foreach ($localTablesStructure[$table]['keys'] as $keyInfo) {
                        $keyStructureHash = md5($keyInfo['type'] . join(':', $keyInfo['fields']));
                        $localTablesStructure[$table]['keys_structure'][$keyStructureHash] = $keyInfo['name'];
                    }
                    $compareInfo = $this->_compareKeysStructure(
                        $localTablesStructure[$table]['keys_structure'],
                        $tableProp['keys_structure'],
                    );
                    if (!empty($compareInfo['missing'])) {
                        $data[0][] = 'Keys: ' . join(', ', $compareInfo['missing']);
                    }
                    if (!empty($compareInfo['new'])) {
                        $data[1][] = 'Keys: ' . join(', ', $compareInfo['new']);
                    }
                    if (!empty($compareInfo['corrupted'])) {
                        $data[2][] = 'Keys: ' . join(', ', $compareInfo['corrupted']);
                    }

                    /**
                     * Compare foreign keys
                     */
                    // Prepare constraints structure info for reference and local tables
                    foreach ($tableProp['constraints'] as $keyInfo) {
                        $keyStructureHash = md5(
                            $keyInfo['ref_db'] . $keyInfo['pri_table'] . $keyInfo['pri_field']
                            . $keyInfo['ref_table'] . $keyInfo['ref_field'] . $keyInfo['on_delete']
                            . $keyInfo['on_update'],
                        );
                        $tableProp['constraints_structure'][$keyStructureHash] = $keyInfo['fk_name'];
                    }
                    foreach ($localTablesStructure[$table]['constraints'] as $keyInfo) {
                        $keyStructureHash = md5(
                            $keyInfo['ref_db'] . $keyInfo['pri_table'] . $keyInfo['pri_field']
                            . $keyInfo['ref_table'] . $keyInfo['ref_field'] . $keyInfo['on_delete']
                            . $keyInfo['on_update'],
                        );
                        $localTablesStructure[$table]['constraints_structure'][$keyStructureHash] = $keyInfo['fk_name'];
                    }
                    $compareInfo = $this->_compareKeysStructure(
                        $localTablesStructure[$table]['constraints_structure'],
                        $tableProp['constraints_structure'],
                    );
                    if (!empty($compareInfo['missing'])) {
                        $data[0][] = 'Constraints: ' . join(', ', $compareInfo['missing']);
                    }
                    if (!empty($compareInfo['new'])) {
                        $data[1][] = 'Constraints: ' . join(', ', $compareInfo['new']);
                    }
                    if (!empty($compareInfo['corrupted'])) {
                        $data[2][] = 'Constraints: ' . join(', ', $compareInfo['corrupted']);
                    }

                    // Check charset
                    if ($tableProp['charset'] != $localTablesStructure[$table]['charset']) {
                        $info = 'Local table charset is "' . $localTablesStructure[$table]['charset']
                            . '", but must be "' . $tableProp['charset']
                            . '" (collate "' . $tableProp['collate'] . '")';
                        $data[2][] = $info;
                    }

                    // Check storage
                    if ($tableProp['engine'] != $localTablesStructure[$table]['engine']) {
                        $info = 'Local table storage engine type is "' . $localTablesStructure[$table]['engine']
                            . '", but must be "' . $tableProp['engine'] . '"';
                        $data[2][] = $info;
                    }

                    if ($data) {
                        // Determine maximum size of data for each column. This number will represent how many rows
                        // must be generated in report for one DB table
                        $dataCount = 0;
                        for ($i = 0; $i < 3; $i++) {
                            if (!isset($data[$i])) {
                                continue;
                            }
                            $size = sizeof($data[$i]);
                            if ($size > $dataCount) {
                                $dataCount = $size;
                            }
                        }

                        for ($i = 0; $i < $dataCount; $i++) {
                            $corruptedLocalTablesReport[] = [
                                $i == 0 ? $table : '',
                                $data[0][$i] ?? '',
                                $data[1][$i] ?? '',
                                $data[2][$i] ?? '',
                            ];
                        }
                    }
                }
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        return [
            'new'       => $newTablesReport,
            'missing'   => $missingTablesReport,
            'corrupted' => $corruptedLocalTablesReport,
        ];
    }

    /**
     * Compare table keys by structure
     *
     * So if key names are different but they have same structure, that means that they are equal.
     * Such approach is used because client's DB can contain table prefixes that make sometimes keys to be renamed, so
     * keys name length will be limited to 64 characters (at least after EE 1.11.0.0)
     *
     * @param array<mixed> $localKeysStructure
     * @param array<mixed> $referenceKeysStructure
     * @return array<mixed>
     */
    protected function _compareKeysStructure(array $localKeysStructure, array $referenceKeysStructure): array
    {
        // Keys that are exist in local table but not exist in reference table, so they can be new
        $maybeNew    = array_diff_key($localKeysStructure, $referenceKeysStructure);
        // Keys that are exist in reference table but not exist in local table, so they can be missing
        $maybeMissing = array_diff_key($referenceKeysStructure, $localKeysStructure);
        // Same keys by name that are exist in both local and reference tables, but they can be different by structure
        $sameNames   = array_intersect(array_values($maybeMissing), array_values($maybeNew));

        // array_merge() used to reset indices
        // Actually new keys
        $new         = array_merge(array_diff(array_values($maybeNew), $sameNames), []);
        // Actually missing keys
        $missing     = array_merge(array_diff(array_values($maybeMissing), $sameNames), []);
        // Corrupted keys by structure
        $corrupted   = array_merge(array_intersect($sameNames, array_values($maybeNew)), []);

        return ['missing' => $missing, 'new' => $new, 'corrupted' => $corrupted];
    }

    /**
     * Generate DB tables and views information.
     * Tables information contains: Name, Engine, Rows count and table Size (data length + index length), Collation
     * Views information contains: Name
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateDbTablesStatusData(): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Count data can\'t be retrieved.');
        }

        $connection = $this->_readConnection;
        $dbName = $this->_getMagentoDBName();
        $data = $myIsamData = [];
        $totalSize = $totalRows = null;

        try {
            if ($this->_isMysqlDatabase()) {
                $info = $connection->fetchAll("
                    SELECT
                        TABLE_NAME AS `table_name`,
                        ENGINE AS `engine`,
                        TABLE_ROWS AS `rows`,
                        (DATA_LENGTH + INDEX_LENGTH) AS `size`,
                        TABLE_COLLATION AS `collation`,
                        TABLE_TYPE AS `type`,
                        CREATE_TIME as `create_time`,
                        UPDATE_TIME as `update_time`,
                        TABLE_COMMENT as `comment`
                    FROM information_schema.TABLES
                    WHERE TABLES.TABLE_SCHEMA = '$dbName'
                          AND (TABLES.TABLE_TYPE = 'BASE TABLE' OR TABLES.TABLE_TYPE = 'VIEW')
                    ORDER BY `size` DESC, TABLE_ROWS DESC
                ");
            } else {
                $engineName = strtoupper($this->_getDatabaseEngine()) ?: 'UNKNOWN';
                $info = [];
                foreach ($connection->listTables() as $tableName) {
                    $rowCount = $connection->fetchOne(
                        'SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($tableName),
                    );
                    $info[] = [
                        'table_name' => $tableName,
                        'engine' => $engineName,
                        'rows' => (int) $rowCount,
                        'size' => 0,
                        'collation' => 'n/a',
                        'type' => 'BASE TABLE',
                        'create_time' => 'n/a',
                        'update_time' => 'n/a',
                        'comment' => '',
                    ];
                }
            }

            if ($info) {
                $totalSize = $totalRows = $counter = 0;
                foreach ($info as $_data) {
                    if ($counter < self::TABLE_DATA_ROW_MAXIMUM_COUNT_FOR_OUTPUT - 2) {
                        if ($_data['type'] == 'BASE TABLE') {
                            $collectedData = [
                                $_data['table_name'],
                                $_data['engine'],
                                $_data['rows'],
                                $this->_formatBytes($_data['size'], 3, 'IEC'),
                                $_data['create_time'],
                                $_data['update_time'],
                                $_data['collation'],
                                $_data['comment'],
                            ];
                            $data[] = $collectedData;
                            if ($_data['engine'] == 'MyISAM') {
                                $myIsamData[] = $collectedData;
                            }
                        } else {
                            $data[] = [$_data['table_name'], '[VIEW]', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a'];
                        }
                    }
                    $totalSize += $_data['size'];
                    $totalRows += $_data['rows'];
                    $counter++;
                    if ($counter == self::TABLE_DATA_ROW_MAXIMUM_COUNT_FOR_OUTPUT - 2) {
                        $data[] = ['And more...'];
                    }
                }
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        if ($totalSize !== null && $totalRows !== null) {
            $data[] = ['TOTALS: ', '', $totalRows, $this->_formatBytes($totalSize, 3, 'IEC'), '', '', '', ''];
        }

        $systemReport = [];
        $systemReport['DB Tables Status'] = [
            'header' => ['Name', 'Engine', '~ Rows', '~ Size', 'Create Time', 'Update Time','Collation','Comment'],
            'data' => $data,
        ];
        $systemReport['DB MyISAM Tables Status'] = [
            'header' => ['Name', 'Engine', '~ Rows', '~ Size', 'Create Time', 'Update Time','Collation','Comment'],
            'data' => $myIsamData,
        ];

        return $systemReport;
    }

    /**
     * Retrieve DB structure and data information by specified type
     * Available types: all, tables, triggers, routines, eav_attributes
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getDbStructureData(string $type = 'all', bool $forceRegenerateLocalSnapshot = false): array
    {
        static $referenceData = null, $localData = null;
        if ($referenceData === null || $localData === null || $forceRegenerateLocalSnapshot) {
            $edition = strtolower($this->_magentoEdition);
            $refPath        = Mage::getBaseDir('lib') . DS . 'Support' . DS . 'ref' . DS;
            $referenceFile = sprintf(
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
                $edition,
                $this->_magentoVersion,
            );
            $localPath      = Mage::getBaseDir('var') . DS . 'support' . DS;
            $localFile     = sprintf(
                self::REPORT_DB_STRUCTURE_SNAPSHOT_LOCAL_FILE_MASK,
                $edition,
                $this->_magentoVersion,
            );

            if (!is_readable($refPath . $referenceFile)) {
                throw new Exception(
                    $referenceFile . ' doesn\'t exist or it is not readable. DB structure data can\'t be retrieved.',
                );
            }
            if (!file_exists($localPath . $localFile)) {
                $this->_generateDbDataAndStructureSnapshot();
            }
            if (!is_readable($localPath . $localFile)) {
                throw new Exception(
                    $localFile . ' wasn\'t generated or it is not readable. DB structure data can\'t be retrieved.',
                );
            }

            $referenceContent = file_get_contents($refPath . $referenceFile);
            $localContent = file_get_contents($localPath . $localFile);
            $referenceData = unserialize((string) $referenceContent, ['allowed_classes' => false]);
            $localData = unserialize((string) $localContent, ['allowed_classes' => false]);
        }

        if (!is_array($referenceData) || !is_array($localData)) {
            throw new Exception('DB snapshot data is corrupted. DB structure data can\'t be retrieved.');
        }

        $type = in_array($type, ['tables', 'triggers', 'routines', 'eav_attributes']) ? $type : 'all';

        if ($type == 'all') {
            return ['reference_data' => $referenceData, 'local_data' => $localData];
        }
        if ($type == 'eav_attributes') {
            if (!array_key_exists('data', $referenceData) || !array_key_exists('data', $localData)) {
                throw new Exception('DB snapshot data is corrupted. DB structure data can\'t be retrieved.');
            }
            $referenceData = $referenceData['data'];
            $localData     = $localData['data'];
        }

        if (!array_key_exists($type, $referenceData) || !array_key_exists($type, $localData)) {
            throw new Exception('DB snapshot data is corrupted. DB structure data can\'t be retrieved.');
        }

        return ['reference_data' => $referenceData[$type], 'local_data' => $localData[$type]];
    }

    /**
     * Generate DB structure and data consistency snapshot
     *
     * @throws Exception
     */
    protected function _generateDbDataAndStructureSnapshot(): bool
    {
        $path = Mage::getBaseDir('var') . DS . 'support' . DS;

        if (!is_dir($path)) {
            mkdir($path);
            chmod($path, 0777);
        }

        if (!is_writable($path)) {
            throw new Exception(
                'Can\'t write to var' . DS . 'support' . DS
                . ' directory. DB structure data file wasn\'t generated.',
            );
        }

        $tables        = $this->_getMySQLTablesList();
        $triggers      = $this->_getMySQLTriggersList();
        $routines      = $this->_getMySQLRoutinesList();
        $eavAttributes = $this->_getEavAttributes('all');

        $structureData = [
            'tables'    => $tables,
            'triggers'  => $triggers,
            'routines'  => $routines,
            'data'      => ['eav_attributes' => $eavAttributes],
        ];
        $this->_log(null, 'Got data for "' . sizeof($tables) . '" tables.');
        $this->_log(null, 'Got data for "' . sizeof($triggers) . '" triggers.');
        $this->_log(null, 'Got data for "' . sizeof($routines) . '" routines.');
        $this->_log(null, 'Got data for "' . sizeof($eavAttributes) . '" eav attributes.');

        $edition = strtolower($this->_magentoEdition);
        $filename = sprintf(self::REPORT_DB_STRUCTURE_SNAPSHOT_LOCAL_FILE_MASK, $edition, $this->_magentoVersion);
        $writtenBytes = file_put_contents($path . $filename, serialize($structureData));
        $this->_log(
            null,
            ($writtenBytes !== false
                ? 'File "' . $filename . '" was successfully generated.'
                : 'File "' . $filename . '" wasn\'t generated!'),
        );

        return $writtenBytes !== false;
    }

    /**
     * Collect MySQL triggers
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getMySQLTriggersList(): array
    {
        static $data = [];
        if (!empty($data)) {
            return $data;
        }
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Routines list can\'t be retrieved.');
        }

        $connection = $this->_readConnection;
        $dbName = $this->_getMagentoDBName();

        if (!$this->_isMysqlDatabase()) {
            if ($this->_getDatabaseEngine() === 'sqlite') {
                try {
                    $triggers = $connection->fetchAll(
                        "SELECT name, sql FROM sqlite_master WHERE type = 'trigger' ORDER BY name",
                    );
                    foreach ($triggers as $trigger) {
                        $name = (string) ($trigger['name'] ?? '');
                        if ($name === '') {
                            continue;
                        }
                        $comment = '';
                        if (preg_match('/\bON\s+([`"\[]?[A-Za-z0-9_]+[`"\]]?)/i', (string) ($trigger['sql'] ?? ''), $matches)) {
                            $comment = 'On ' . trim($matches[1], '`"[]');
                        }
                        $data[$name] = ['comment' => $comment];
                    }
                } catch (Throwable $e) {
                    $this->_log($e);
                }
            }
            return $data;
        }

        $triggers = $connection->fetchAll("
            SELECT TRIGGER_NAME AS `name`,
                    CONCAT('On ', EVENT_MANIPULATION, ': ', EVENT_OBJECT_TABLE) AS `comment`
            FROM information_schema.TRIGGERS
            WHERE EVENT_OBJECT_SCHEMA = '$dbName'
        ");

        if (!$triggers) {
            return $data;
        }

        foreach ($triggers as $trigger) {
            $data[$trigger['name']] = ['comment' => $trigger['comment']];
        }

        return $data;
    }

    /**
     * Collect stored MySQL procedures and functions
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getMySQLRoutinesList(): array
    {
        static $data = [];
        if (!empty($data)) {
            return $data;
        }
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Routines list can\'t be retrieved.');
        }

        if (!$this->_isMysqlDatabase()) {
            return $data;
        }

        $connection = $this->_readConnection;
        $dbName = $this->_getMagentoDBName();

        $routines = $connection->fetchAll("
            SELECT ROUTINE_NAME AS `name`,
                   ROUTINE_TYPE AS `type`,
                   IF(DTD_IDENTIFIER IS NOT NULL, CONCAT('Returns: ', DTD_IDENTIFIER), '') AS `comment`
            FROM information_schema.ROUTINES
            WHERE ROUTINE_SCHEMA = '$dbName'
            ORDER BY 2,1
        ");

        if (!$routines) {
            return $data;
        }

        foreach ($routines as $routine) {
            $data[$routine['name']] = ['type' => $routine['type'], 'comment' => $routine['comment']];
        }

        return $data;
    }

    /**
     * Retrieve MySQL tables list for current DB.
     * List contains full tables structure.
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getMySQLTablesList(): array
    {
        static $structureData = [];
        if (!empty($structureData)) {
            return $structureData;
        }
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. MySQL tables structure cannot be collected.');
        }

        $tablePrefix = (string) Mage::getConfig()->getTablePrefix();
        if (!$this->_isMysqlDatabase()) {
            $tables = $this->_readConnection->listTables();
            $tablesNumber = sizeof($tables);

            for ($rowIndex = 0; $rowIndex < $tablesNumber; $rowIndex++) {
                try {
                    $fullTableName = (string) $tables[$rowIndex];
                    $tableName = $this->_stripTablePrefix($fullTableName, $tablePrefix);
                    $structureData[$tableName] = $this->_getTableProperties($fullTableName);
                } catch (Throwable $e) {
                    $this->_log($e);
                }
                if (($rowIndex + 1) % 50 == 0) {
                    $this->_log(null, $rowIndex . ' tables processed...');
                }
            }

            return $structureData;
        }

        $tables = $this->_readConnection->fetchAll('SHOW TABLES');
        $tablesNumber = sizeof($tables);

        for ($rowIndex = 0; $rowIndex < $tablesNumber; $rowIndex++) {
            try {
                $originalTableName = $tables[$rowIndex];
                $tableName = substr(current($originalTableName), strlen($tablePrefix));
                $structureData[$tableName] = $this->_getTableProperties($tablePrefix . $tableName);
            } catch (Exception $e) {
                $this->_log($e);
            }
            if (($rowIndex + 1) % 50 == 0) {
                $this->_log(null, $rowIndex . ' tables processed...');
            }
        }

        return $structureData;
    }

    /**
     * Collect DB table structure data
     *
     * @param $table
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _getTableProperties(string $table): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. DB table properties can\'t be retrieved.');
        }

        $tablePrefix = (string) Mage::getConfig()->getTablePrefix();
        $prefixLength = strlen($tablePrefix);
        $tableProp = [
            'fields'      => [],
            'keys'        => [],
            'constraints' => [],
            'engine'      => 'MYISAM',
            'charset'     => 'utf8',
            'collate'     => null,
        ];

        $connection = $this->_readConnection;

        if (!$this->_isMysqlDatabase()) {
            foreach ($connection->describeTable($table) as $column) {
                $columnName = (string) $column['COLUMN_NAME'];
                if ($columnName === '') {
                    continue;
                }
                $type = (string) $column['DATA_TYPE'];
                $length = $column['LENGTH'];
                if ($length !== null && $length !== '' && preg_match('/^(string|varchar|char|binary|varbinary|text)$/i', $type)) {
                    $type .= '(' . $length . ')';
                }
                $tableProp['fields'][$columnName] = [
                    'type' => $type,
                    'is_null' => (bool) ($column['NULLABLE'] ?? false),
                    'default' => $column['DEFAULT'],
                    'extra' => !empty($column['IDENTITY']) ? 'auto_increment' : '',
                    'collation' => null,
                ];
            }

            foreach ($connection->getIndexList($table) as $keyName => $indexInfo) {
                $fields = $indexInfo['fields'] ?? $indexInfo['COLUMNS_LIST'] ?? [];
                if (!is_array($fields) || $fields === []) {
                    continue;
                }
                $keyType = strtoupper((string) ($indexInfo['type'] ?? $indexInfo['INDEX_TYPE'] ?? 'index'));
                if (!in_array($keyType, ['PRIMARY', 'UNIQUE', 'FULLTEXT', 'INDEX'], true)) {
                    $keyType = 'INDEX';
                }
                $keyNameStr = (string) ($indexInfo['KEY_NAME'] ?? $keyName);
                $tableProp['keys'][$keyNameStr] = [
                    'type' => $keyType,
                    'name' => $keyNameStr,
                    'fields' => array_values(array_map(strval(...), $fields)),
                ];
            }

            foreach ($connection->getForeignKeys($table) as $fkKey => $fkInfo) {
                $fkName = strtoupper((string) ($fkInfo['FK_NAME'] ?? $fkKey));
                if ($fkName === '') {
                    continue;
                }
                $tableProp['constraints'][$fkName] = [
                    'fk_name' => $fkName,
                    'ref_db' => '',
                    'pri_table' => $this->_stripTablePrefix($table, $tablePrefix),
                    'pri_field' => (string) ($fkInfo['COLUMN_NAME'] ?? ''),
                    'ref_table' => $this->_stripTablePrefix((string) ($fkInfo['REF_TABLE_NAME'] ?? ''), $tablePrefix),
                    'ref_field' => (string) ($fkInfo['REF_COLUMN_NAME'] ?? ''),
                    'on_delete' => $this->_normalizeFkAction($fkInfo['ON_DELETE'] ?? ''),
                    'on_update' => $this->_normalizeFkAction($fkInfo['ON_UPDATE'] ?? ''),
                ];
            }

            $tableProp['engine'] = strtoupper($this->_getDatabaseEngine()) ?: 'UNKNOWN';

            return $tableProp;
        }

        // collect fields
        $columnsInfo = $connection->fetchAll("SHOW FULL COLUMNS FROM `{$table}`");
        foreach ($columnsInfo as $field) {
            $tableProp['fields'][(string) $field['Field']] = [
                'type'      => (string) $field['Type'],
                'is_null'   => strtoupper((string) $field['Null']) === 'YES',
                'default'   => $field['Default'],
                'extra'     => (string) $field['Extra'],
                'collation' => $field['Collation'],
            ];
        }

        // create sql
        $createSql = $connection->fetchAll("SHOW CREATE TABLE `{$table}`");
        $tableProp['create_sql'] = (string) ($createSql[0]['Create Table'] ?? '');

        // collect keys
        $regExp  = '#(PRIMARY|UNIQUE|FULLTEXT|FOREIGN)?\s+KEY\s+(`[^`]+` )?(\([^\)]+\))#';
        $matches = [];
        preg_match_all($regExp, $tableProp['create_sql'], $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            if ($match[1] === 'PRIMARY') {
                $keyName = 'PRIMARY';
            } elseif ($match[1] === 'FOREIGN') {
                continue;
            } else {
                $keyName = strtoupper(substr($match[2], 1, -2));
            }
            $fields = $fieldsMatches = [];
            preg_match_all('#`([^`]+)`#', $match[3], $fieldsMatches, PREG_SET_ORDER);
            foreach ($fieldsMatches as $field) {
                $fields[] = $field[1];
            }

            $tableProp['keys'][$keyName] = [
                'type'   => !empty($match[1]) ? $match[1] : 'INDEX',
                'name'   => $keyName,
                'fields' => $fields,
            ];
        }

        // collect CONSTRAINT
        $regExp  = '#,\s+CONSTRAINT `([^`]*)` FOREIGN KEY \(`([^`]*)`\) '
            . 'REFERENCES (`[^`]*\.)?`([^`]*)` \(`([^`]*)`\)'
            . '( ON DELETE (RESTRICT|CASCADE|SET NULL|NO ACTION))?'
            . '( ON UPDATE (RESTRICT|CASCADE|SET NULL|NO ACTION))?#';
        $matches = [];
        preg_match_all($regExp, $tableProp['create_sql'], $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $keyName = strtoupper($match[1]);
            $tableProp['constraints'][$keyName] = [
                'fk_name'   => $keyName,
                'ref_db'    => $match[3],
                'pri_table' => substr($table, $prefixLength),
                'pri_field' => $match[2],
                'ref_table' => substr($match[4], $prefixLength),
                'ref_field' => $match[5],
                'on_delete' => isset($match[6]) ? $match[7] : '',
                'on_update' => isset($match[8]) ? $match[9] : '',
            ];
        }

        // engine
        $regExp = '#(ENGINE|TYPE)='
            . '(MEMORY|HEAP|INNODB|MYISAM|ISAM|BLACKHOLE|BDB|BERKELEYDB|MRG_MYISAM|ARCHIVE|CSV|EXAMPLE)'
            . '#i';
        $match  = [];
        if (preg_match($regExp, $tableProp['create_sql'], $match)) {
            $tableProp['engine'] = strtoupper($match[2]);
        }

        //charset
        $regExp = '#DEFAULT CHARSET=([a-z0-9]+)( COLLATE=([a-z0-9_]+))?#i';
        $match  = [];
        if (preg_match($regExp, $tableProp['create_sql'], $match)) {
            $tableProp['charset'] = strtolower($match[1]);
            if (isset($match[3])) {
                $tableProp['collate'] = $match[3];
            }
        }

        return $tableProp;
    }

    /**
     * Retrieve Magento default DB name from config
     */
    protected function _getMagentoDBName(): string
    {
        static $dbName = null;
        if ($dbName === null) {
            $dbName = (string) Mage::getConfig()->getNode('global/resources/default_setup/connection/dbname');
            if ($dbName === '' && $this->_readConnection) {
                $dbName = (string) $this->_readConnection->getConnection()->getDatabase();
            }
        }

        return $dbName;
    }

    ################################################
    ###                  OTHER                   ###
    ################################################

    /**
     * Generate all events report
     *
     * @return array<mixed>
     */
    protected function _generateAllEventsData(): array
    {
        $systemReport = [];
        $systemReport['All Global Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('global'),
        ];

        $systemReport['All Admin Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('adminhtml'),
        ];

        return $systemReport;
    }

    /**
     * Generate core events report
     *
     * @return array<mixed>
     */
    protected function _generateCoreEventsData(): array
    {
        $systemReport = [];
        $systemReport['Core Global Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('global', 'core'),
        ];

        $systemReport['Core Admin Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('adminhtml', 'core'),
        ];

        return $systemReport;
    }

    /**
     * Generate enterprise events report
     *
     * @return array<mixed>
     */
    protected function _generateEnterpriseEventsData(): array
    {
        $systemReport = [];
        $systemReport['Enterprise Global Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('global', 'enterprise'),
        ];

        $systemReport['Enterprise Admin Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('adminhtml', 'enterprise'),
        ];

        return $systemReport;
    }

    /**
     * Generate custom events report
     *
     * @return array<mixed>
     */
    protected function _generateCustomEventsData(): array
    {
        $systemReport = [];
        $systemReport['Custom Global Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('global', 'custom'),
        ];

        $systemReport['Custom Admin Events'] = [
            'header' => ['Event Name', 'Observer Class', 'Method'],
            'data' => $this->_getEvents('adminhtml', 'custom'),
        ];

        return $systemReport;
    }

    /**
     * Get configured events in the system by scope and type
     *
     * @return array<mixed>
     */
    protected function _getEvents(string $scope, string $type = 'all'): array
    {
        $scope = in_array($scope, ['adminhtml', 'global'], true) ? $scope : 'global';
        $type = in_array($type, ['all', 'core', 'enterprise', 'custom'], true) ? $type : 'all';
        $eventsData = [];
        $suffix = 0;
        $coreNamespaces = ['Mage', 'Zend', 'Maho'];

        $append = function (string $eventName, string $className, string $method) use (
            &$eventsData,
            &$suffix,
            $type,
            $coreNamespaces,
        ): void {
            $nameSpace = str_contains($className, '_') ? substr($className, 0, strpos($className, '_')) : $className;
            $_className = str_replace($nameSpace . '_', '', $className);
            $moduleName = $nameSpace . '_' . (
                str_contains($_className, '_') ? substr($_className, 0, strpos($_className, '_')) : $_className
            );
            if (($type === 'core' && !in_array($nameSpace, $coreNamespaces, true)
                    && !in_array($moduleName, $this->_additionalCoreModules['community'], true))
                || ($type === 'custom' && (in_array($nameSpace, $coreNamespaces, true)
                    || $nameSpace === 'Enterprise'
                    || in_array($moduleName, $this->_additionalCoreModules['community'], true)))
                || ($type === 'enterprise' && $nameSpace !== 'Enterprise')
            ) {
                return;
            }

            $classPath = $this->_getClassPath($className, $this->_getModuleCodePoolByClassName($className));
            $arrayKey = $eventName;
            if (isset($eventsData[$arrayKey])) {
                $arrayKey .= '_' . (++$suffix);
            }

            $eventsData[$arrayKey] = [
                $eventName,
                $className . "\n" . '{' . $classPath . '}',
                $method,
            ];
        };

        $events = Mage::app()->getConfig()->getNode($scope . '/events');
        if ($events) {
            foreach ($events->children() as $event) {
                $eventName = strtolower($event->getName());
                if (!isset($event->observers)) {
                    continue;
                }
                foreach ($event->observers->children() as $info) {
                    $class = $info->class ? (string) $info->class : (string) $info->getClassName();
                    if ($class === '') {
                        continue;
                    }
                    $className = Mage::getConfig()->getModelClassName($class);
                    $append($eventName, $className, (string) $info->method);
                }
            }
        }

        $compiledEvents = Maho::getCompiledAttributes()['observers'][$scope] ?? [];
        foreach ($compiledEvents as $eventName => $observers) {
            if (!is_array($observers)) {
                continue;
            }
            foreach ($observers as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $className = (string) ($entry['class'] ?? '');
                if ($className === '') {
                    continue;
                }
                $append(strtolower((string) $eventName), $className, (string) ($entry['method'] ?? ''));
            }
        }

        ksort($eventsData);

        return array_values($eventsData);
    }

    /**
     * Generate class rewrite conflicts
     *
     * @return array<mixed>
     */
    protected function _generateClassRewriteConflictsData(): array
    {
        $modules = Mage::app()->getConfig()->getNode('modules')->children();
        $data = $systemReport = $_conflicts = $_rewrites = [];

        foreach ($modules as $modName => $module) {
            $configFile = $this->_getModulePath(
                $modName,
                $this->_getModuleCodePoolByClassName($modName),
            );
            $configFile .= 'etc' . DS . 'config.xml';

            try {
                $config = new Mage_Core_Model_Config_Base($configFile);
            } catch (Exception) {
                //
            }

            if (!isset($config)) {
                continue;
            }
            $classes = $config->getXpath('global/*/*/rewrite');
            if (!$classes) {
                continue;
            }
            /** @var Mage_Core_Model_Config_Element $element */
            foreach ($classes as $element) {
                //module node
                $moduleNode = $element->getParent();
                //scope node (models|blocks|helpers)
                $scopeNode = $moduleNode->getParent();
                //scope name
                $scopeName = $scopeNode->getName();
                if (!in_array($scopeName, ['models', 'blocks', 'helpers'])) {
                    continue;
                }
                /** @var Mage_Core_Model_Config_Element $rewrite */
                foreach ($element as $rewrite) {
                    $_rewriteFactoryName = $element->getParent()->getName() . '/' . $rewrite->getName();
                    if (!array_key_exists($_rewriteFactoryName, $_rewrites)) {
                        $_rewrites[$_rewriteFactoryName] = [
                            'pool' => (string) $module->codePool,
                            'rewrite' => trim((string) $rewrite),
                            'is_active' => $this->_isModuleActiveByClassName($modName),
                        ];
                    } else {
                        if (!array_key_exists($_rewriteFactoryName, $_conflicts)) {
                            $_conflicts[$_rewriteFactoryName][] = $_rewrites[$_rewriteFactoryName];
                        }
                        $_conflicts[$_rewriteFactoryName][] = [
                            'pool' => (string) $module->codePool,
                            'rewrite' => trim((string) $rewrite),
                            'is_active' => $this->_isModuleActiveByClassName($modName),
                        ];
                    }
                }
            }
            unset($config);
        }

        if ($_conflicts) {
            foreach ($_conflicts as $factoryName => $conflicts) {
                foreach ($conflicts as $conflict) {
                    $data[] = [
                        $factoryName,
                        $conflict['rewrite'] . "\n"
                        . '    {' . $this->_getClassPath($conflict['rewrite'], $conflict['pool']) . '}',
                        $conflict['is_active'] ? 'Yes' : 'No',
                    ];
                }
            }
        }

        $systemReport['Class Rewrite Conflicts'] = [
            'header' => ['Factory Name', 'Class', 'Is Active'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate classes rewrite data
     *
     * @return array<mixed>
     */
    protected function _generateClassRewritesData(): array
    {
        //global/models|blocks|helpers/module/rewrite/mage_class/to_new_class
        $systemReport = $rewrites = [];
        $classes = Mage::app()->getConfig()->getNode('global')->xpath('.//*/*/rewrite');
        if (!$classes) {
            $systemReport['Active Class Rewrites'] = [
                'header' => ['Original Class', 'New Class', 'Type'],
                'data' => [],
            ];

            return $systemReport;
        }
        /** @var Mage_Core_Model_Config_Element $element */
        foreach ($classes as $element) {
            //module node
            $moduleNode = $element->getParent();
            //scope node (models|blocks|helpers)
            $scopeNode = $moduleNode->getParent();
            //scope name
            $scopeName = $scopeNode->getName();
            if (!in_array($scopeName, ['models', 'blocks', 'helpers'])) {
                continue;
            }
            $deprecatedNode = $scopeNode->xpath('.//*/deprecatedNode[text()="' . $moduleNode->getName() . '"]');
            /** @var Mage_Core_Model_Config_Element $rewrite */
            foreach ($element as $rewrite) {
                // By default and in most cases in each scope of each module there is <class> node
                // which specifies class name pattern (e.g.: Mage_Adminhtml_Model)
                if (!empty($moduleNode->class)) {
                    $originalClass = $moduleNode->class . '_' . uc_words($rewrite->getName());
                }
                // But sometimes it's not specified, for ex.: deprecated resource model names, not defined helper name
                // Case when <deprecatedNode> is in use
                elseif ($deprecatedNode && !empty($deprecatedNode[0]->getParent()->class)) {
                    $originalClass = trim((string) $deprecatedNode[0]->getParent()->class) . '_' . uc_words($rewrite->getName());
                }
                // Otherwise specifically for certain scope try to resolve original class name
                else {
                    $combinedFactoryClassName = $moduleNode->getName() . '_' . $rewrite->getName();
                    $originalClass = match ($scopeName) {
                        'helpers' => Mage::getConfig()->getHelperClassName($combinedFactoryClassName),
                        default => $combinedFactoryClassName,
                    };
                }

                $newClass = trim((string) $rewrite);
                // Resolve new (rewrite to) class name if it was specified in factory format
                if (sizeof(explode('/', $newClass)) == 2) {
                    switch ($scopeName) {
                        case 'models':
                            $newClass = Mage::getConfig()->getModelClassName($newClass);
                            break;
                        case 'blocks':
                            $newClass = Mage::getConfig()->getBlockClassName($newClass);
                            break;
                        case 'helpers':
                            $newClass = Mage::getConfig()->getHelperClassName($newClass);
                            break;
                        default:
                            break;
                    }
                }

                // Retrieve code pool information
                $originalCodePool = $this->_getModuleCodePoolByClassName($originalClass);
                $newCodePool = $this->_getModuleCodePoolByClassName($newClass);

                $rewrites[$scopeName][] = [
                    'original_class' => $originalClass,
                    'original_code_pool' => $originalCodePool,
                    'new_class' => $newClass,
                    'new_code_pool' => $newCodePool,
                ];
            }
        }

        $data = [];
        if (!empty($rewrites)) {
            foreach ($rewrites as $type => $rewrite) {
                foreach ($rewrite as $item) {
                    $data[] = [
                        $item['original_class']
                        . (
                            !empty($item['original_code_pool'])
                            ? ' [' . $item['original_code_pool'] . ']' . "\n"
                            : ''
                        )
                        . (
                            !empty($item['original_code_pool'])
                            ? '{' . $this->_getClassPath($item['original_class'], $item['original_code_pool']) . '}'
                            : ''
                        ),
                        $item['new_class']
                        . (
                            !empty($item['new_code_pool'])
                            ? ' [' . $item['new_code_pool'] . ']' . "\n"
                            : ''
                        )
                        . (
                            !empty($item['new_code_pool'])
                            ? '{' . $this->_getClassPath($item['new_class'], $item['new_code_pool']) . '}'
                            : ''
                        ),
                        substr($type, 0, -1),
                    ];
                }
            }
        }

        $systemReport['Active Class Rewrites'] = [
            'header' => ['Original Class', 'New Class', 'Type'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate core php file rewrites data
     *
     * @return array<mixed>
     */
    protected function _generateFileRewritesData(): array
    {
        /**
         * Magento autoloader loads classes in this sequence:
         * 1. Try to find class in "local" code pool
         * 2. If not found, try to find class in "community" code pool
         * 3. If not found, try to find class in "code" code pool
         * 4. If not found, try to find class in "lib" code pool
         *
         * "local" and "community" - are "custom" code pools. That is why rewritten files will be searched there.
         *
         * But collecting custom files must be done in reverse sequence withing "custom" code pools, because
         * if autoloader finds file - it doesn't try to find it further down through rest of code pools - it is obvious.
         * That is why $customCodePools contains "custom" code pools in reverse sequence to default autoloader load
         * sequence.
         */
        $customCodePools = [
            'community' => $this->_getRootPath() . 'app' . DS . 'code' . DS
                . 'community' . DS,
            'local' => $this->_getRootPath() . 'app' . DS . 'code' . DS
                . 'local' . DS,
        ];

        /**
         * Core code pools are set in same sequence here as they watched by loader by default
         */
        $coreCodePools = [
            'core' => $this->_getRootPath() . 'app' . DS . 'code' . DS
                . 'core' . DS,
            'lib' => $this->_getRootPath() . 'lib' . DS,
        ];

        // Collecting "custom" php files
        $files = $customFiles = [];
        foreach ($customCodePools as $pool => $poolDirectory) {
            if (!file_exists($poolDirectory) || !is_dir($poolDirectory)) {
                continue;
            }
            try {
                $directory = new RecursiveDirectoryIterator($poolDirectory);
                $iterator = new RecursiveIteratorIterator($directory, RecursiveIteratorIterator::SELF_FIRST);
                $files = new RegexIterator($iterator, '/^.+\.php$/i', RecursiveRegexIterator::GET_MATCH);
            } catch (Exception $e) {
                $this->_log($e);
            }
            foreach ($files as $file) {
                $filePath = $file[0];
                $relativePath = str_replace($poolDirectory, '', $filePath);
                $customFiles[$relativePath] = $pool;
            }
        }

        $_rewriteFilesCache = $rewritesData = [];
        foreach ($customFiles as $relativePath => $pool) {
            foreach ($coreCodePools as $corePool => $poolDirectory) {
                $coreFile = $poolDirectory . $relativePath;
                // If file exists in core code pool then remember only occurrence in code pool which goes first in
                // load sequence
                if (file_exists($coreFile) && !isset($_rewriteFilesCache[$relativePath])) {
                    $rewritesData[] = [
                        'app' . DS . 'code' . DS
                        . $pool . DS . $relativePath,
                        $corePool,
                        $pool,
                    ];
                    $_rewriteFilesCache[$relativePath] = true;
                }
            }
        }

        $systemReport = [];
        $systemReport['File Rewrites'] = [
            'header' => ['Core File', 'Core Pool', 'Custom Pool'],
            'data' => $rewritesData,
        ];

        return $systemReport;
    }

    /**
     * Generate controllers rewrite data
     *
     * Example of configuration to parse:
     * <global>
     *   <routers>
     *     <core_module>
     *       <rewrite>
     *         <core_controller>
     *           <to>new_route/new_controller</to>
     *           <override_actions>true</override_actions>
     *           <actions>
     *             <core_action><to>new_module/new_controller/new_action</core_action>
     *           </actions>
     *         <core_controller>
     *       </rewrite>
     *     </core_module>
     *   </routers>
     * </global>
     *
     * This will override:
     * 1. core_module/core_controller/core_action to new_module/new_controller/new_action
     * 2. all other actions of core_module/core_controller to new_module/new_controller
     *
     * @return array<mixed>
     */
    protected function _generateControllerRewritesData(): array
    {
        $systemReport = $rewritesData = [];
        $routers = Mage::app()->getConfig()->getNode('global')->xpath('.//routers/*/rewrite');
        if (!$routers) {
            $systemReport['Controller Rewrites'] = [
                'header' => ['Core Controller', 'Core Action(s)', 'Custom Controller', 'Custom Action(s)'],
                'data' => [],
            ];

            return $systemReport;
        }
        /** @var Mage_Core_Model_Config_Element $rewrites */
        foreach ($routers as $rewrites) {
            $coreFrontName = $rewrites->getParent()->getName();
            /** @var Mage_Core_Model_Config_Element $rewrite */
            foreach ($rewrites as $rewrite) {
                $coreController = $rewrite->getName();
                if (!empty($rewrite->to)) {
                    $rewriteInfo = explode('/', (string) $rewrite->to);
                    if (sizeof($rewriteInfo) !== 2 || empty($rewriteInfo[0]) || empty($rewriteInfo[1])) {
                        continue;
                    }
                    $rewritesData[] = $this->_getControllerRewriteData(
                        $coreFrontName,
                        $coreController,
                        '*',
                        $rewriteInfo[0],
                        $rewriteInfo[1],
                        '*',
                    );
                }
                if (!empty($rewrite->actions)) {
                    /** @var Mage_Core_Model_Config_Element $action */
                    foreach ($rewrite->actions->children() as $action) {
                        if (empty($action->to)) {
                            continue;
                        }
                        $rewriteInfo = explode('/', (string) $action->to);
                        if (sizeof($rewriteInfo) !== 3
                            || empty($rewriteInfo[0]) || empty($rewriteInfo[1]) || empty($rewriteInfo[2])
                        ) {
                            continue;
                        }
                        $rewritesData[] = $this->_getControllerRewriteData(
                            $coreFrontName,
                            $coreController,
                            $action->getName(),
                            $rewriteInfo[0],
                            $rewriteInfo[1],
                            $rewriteInfo[2],
                        );
                    }
                }
            }
        }

        $systemReport['Controller Rewrites'] = [
            'header' => ['Core Controller', 'Core Action(s)', 'Custom Controller', 'Custom Action(s)'],
            'data' => $rewritesData,
        ];

        return $systemReport;
    }

    /**
     * Generate controller rewrite data
     *
     * @return array<mixed>
     */
    protected function _getControllerRewriteData(string $coreFrontName, string $coreController, string $coreAction, string $customFrontName, string $customController, string $customAction): array
    {
        $coreModule = $this->_getRealModuleNameByFrontName($coreFrontName);
        if ($coreModule) {
            $coreClass = $this->_getControllerClassName($coreModule, $coreController);
            $coreClass .= ' [' . $this->_getModuleCodePoolByClassName($coreClass) . ']';
            $coreClass .= "\n" . '{' . $this->_getControllerFileName($coreModule, $coreController) . '}';
        } else {
            $coreClass = $coreFrontName . '/' . $coreController;
        }

        $customModule = $this->_getRealModuleNameByFrontName($customFrontName);
        if ($customModule) {
            $customClass = $this->_getControllerClassName($customModule, $customController);
            $customClass .= ' [' . $this->_getModuleCodePoolByClassName($customClass) . ']';
            $customClass .= "\n" . '{' . $this->_getControllerFileName($customModule, $customController) . '}';
        } else {
            $customClass = $customFrontName . '/' . $customController;
        }

        return [$coreClass, $coreAction, $customClass, $customAction];
    }


    /**
     * Get real module name by controller front name
     *
     * @return string|false
     */
    protected function _getRealModuleNameByFrontName(string $frontName): string|false
    {
        $frontendNode = Mage::app()->getConfig()->getNode('frontend');
        if (!$frontendNode) {
            return false;
        }
        /** @var list<Mage_Core_Model_Config_Element>|false $frontendNameNode */
        $frontendNameNode = $frontendNode->xpath('.//routers/*/*/frontName[text()="' . $frontName . '"]');
        if (!$frontendNameNode) {
            return false;
        }
        if ($frontendNameNode[0]->getParent() && !empty($frontendNameNode[0]->getParent()->module)) {
            return (string) $frontendNameNode[0]->getParent()->module;
        }

        return false;
    }

    /**
     * Get controller file name by it's name and module
     */
    protected function _getControllerFileName(string $realModule, string $controller): string
    {
        $parts = explode('_', $realModule);
        $realModule = implode('_', array_splice($parts, 0, 2));
        $file = Mage::getModuleDir('controllers', $realModule);
        $file = str_replace($this->_getRootPath(), '', $file);
        if (count($parts)) {
            $file .= DS . implode(DS, $parts);
        }
        $file .= DS . uc_words($controller, DS) . 'Controller.php';

        return $file;
    }

    /**
     * Get controller class name by it's name and module
     */
    protected function _getControllerClassName(string $realModule, string $controller): string
    {
        $class = $realModule . '_' . uc_words($controller) . 'Controller';
        return $class;
    }

    /**
     * Generate routers rewrite data
     *
     * @return array<mixed>
     */
    protected function _generateRouterRewritesData(): array
    {
        $systemReport = [];
        $rewrites = Mage::getConfig()->getNode('global/rewrite');
        if (!$rewrites) {
            $systemReport['Router Rewrites'] = [
                'header' => ['From', 'To'],
                'data' => [],
            ];
            return $systemReport;
        }

        $rewritesData = [];
        foreach ($rewrites->children() as $rewrite) {
            $from = (string) $rewrite->from;
            $to = (string) $rewrite->to;
            if (empty($from) || empty($to)) {
                continue;
            }
            $rewritesData[] = [$from, $to];
        }

        $systemReport['Router Rewrites'] = [
            'header' => ['From', 'To'],
            'data' => $rewritesData,
        ];

        return $systemReport;
    }

    /**
     * Generate Magento version data
     *
     * @return array<mixed>
     */
    protected function _generateMagentoVersionData(): array
    {
        $systemReport = [];
        $systemReport['Magento Version'] = [
            'header' => ['Version'],
            'data' => [$this->_magentoEdition . ' ' . $this->_magentoVersion],
        ];

        return $systemReport;
    }

    /**
     * Generate installed all modules data
     *
     * @return array<mixed>
     */
    protected function _generateAllModulesData(): array
    {
        $systemReport = [];
        $systemReport['All Modules List'] = [
            'header' => [
                'Module', 'Code Pool', 'Config Version', 'DB Version', 'DB Data Version', 'Output', 'Enabled',
            ],
            'data' => $this->_getModules('all'),
        ];

        return $systemReport;
    }

    /**
     * Generate installed core modules data
     *
     * @return array<mixed>
     */
    protected function _generateCoreModulesData(): array
    {
        $systemReport = [];
        $systemReport['Core Modules List'] = [
            'header' => [
                'Module', 'Code Pool', 'Config Version', 'DB Version', 'DB Data Version', 'Output', 'Enabled',
            ],
            'data' => $this->_getModules('core'),
        ];

        return $systemReport;
    }

    /**
     * Generate installed enterprise modules data
     *
     * @return array<mixed>
     */
    protected function _generateEnterpriseModulesData(): array
    {
        $systemReport = [];
        $systemReport['Enterprise Modules List'] = [
            'header' => [
                'Module', 'Code Pool', 'Config Version', 'DB Version', 'DB Data Version', 'Output', 'Enabled',
            ],
            'data' => $this->_getModules('enterprise'),
        ];

        return $systemReport;
    }

    /**
     * Generate installed custom modules data
     *
     * @return array<mixed>
     */
    protected function _generateCustomModulesData(): array
    {
        $systemReport = [];
        $systemReport['Custom Modules List'] = [
            'header' => [
                'Module', 'Code Pool', 'Config Version', 'DB Version', 'DB Data Version', 'Output', 'Enabled',
            ],
            'data' => $this->_getModules('custom'),
        ];

        return $systemReport;
    }

    /**
     * Generate disabled and installed modules data
     *
     * @return array<mixed>
     */
    protected function _generateDisabledModulesData(): array
    {
        $systemReport = [];
        $systemReport['Disabled Modules List'] = [
            'header' => [
                'Module', 'Code Pool', 'Config Version', 'DB Version', 'DB Data Version', 'Output', 'Enabled',
            ],
            'data' => $this->_getModules('all', true),
        ];

        return $systemReport;
    }

    /**
     * Collect installed modules information by scope
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _getModules(string $scope = 'all', bool $disabledOnly = false): array
    {
        /**
         * Collect modules DB versions
         */
        $dbVersions = [];
        try {
            if (!$this->_readConnection) {
                throw new Exception('Cant\'t connect to DB. Modules DB Version data can\'t be retrieved.');
            }

            $info = $this->_readConnection->fetchAll("SELECT * FROM `{$this->_getTableName('core/resource')}`");
            foreach ($info as $_moduleInfo) {
                $setupNode = Mage::app()->getConfig()->getNode('global/resources')->{$_moduleInfo['code']};
                if ($setupNode) {
                    $moduleName = (string) $setupNode->setup->module;
                    $dbVersions[$moduleName] = [
                        'version' => $_moduleInfo['version'],
                        'data_version' => $_moduleInfo['data_version'],
                    ];
                }
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $scope = !in_array($scope, ['all', 'core', 'enterprise', 'custom']) ? 'all' : $scope;

        $modulesData = [];
        $coreNamespaces = array_flip($this->_coreNamespaces);
        unset($coreNamespaces['Enterprise']);
        $coreNamespaces = array_flip($coreNamespaces);
        $additionalCoreModules = $this->_additionalCoreModules['community'];

        $modules = Mage::app()->getConfig()->getNode('modules');
        if (!$modules) {
            return [];
        }

        /**
         * Collect modules config files to determine if module disabled
         */
        clearstatcache();
        $codeDir = Mage::getBaseDir('code') . DS;
        $moduleToConfigFileMap = $this->_getModulesConfigFileMap();
        if (empty($moduleToConfigFileMap)) {
            $this->_log(null, 'Can\'t determine if modules enabled/disabled because none of config files can be read.');
        }

        /**
         * Generate modules data list
         */
        foreach ($modules->children() as $module => $info) {
            if ($scope != 'all') {
                $nameSpace = substr($module, 0, strpos($module, '_'));
            } else {
                $nameSpace = '';
            }
            $codePool = (string) $info->codePool;
            if (($scope == 'core' && !in_array($nameSpace, $coreNamespaces)
                    && !in_array($module, $additionalCoreModules))
                || (
                    $scope == 'custom'
                    && (
                        in_array($nameSpace, $coreNamespaces)
                        || $nameSpace == 'Enterprise'
                        || (
                            isset($this->_additionalCoreModules[$codePool])
                            && in_array($module, $this->_additionalCoreModules[$codePool])
                        )
                    )
                )
                || ($scope == 'enterprise' && $nameSpace != 'Enterprise')
            ) {
                continue;
            }

            $modulePath = $codeDir . $codePool . DS
                . str_replace('_', DS, $module) . DS;
            $moduleExists = is_dir($modulePath);
            $moduleEnabled = isset($moduleToConfigFileMap[$module]);
            if (isset($moduleToConfigFileMap[$module])) {
                $configData = is_readable($moduleToConfigFileMap[$module])
                    ? file_get_contents($moduleToConfigFileMap[$module])
                    : '';
                $searchPattern
                    = '<' . preg_quote($module) . '>\s+'
                    . '.*<active>([^<]+)</active>.+'
                    . '</' . preg_quote($module) . '>';
                if (preg_match('~' . $searchPattern . '~s', $configData, $matches)) {
                    $moduleEnabled = (bool) in_array($matches[1], ['1', 'true']);
                }
            }

            if ($disabledOnly && $moduleExists && $moduleEnabled) {
                continue;
            }

            $modulesData[] = [
                $module . "\n" . '{' . $this->_getModulePath($module, $codePool) . '}',
                $codePool,
                (string) $info->version ?: 'n/a',
                isset($dbVersions[$module]) ? $dbVersions[$module]['version'] : 'n/a',
                isset($dbVersions[$module]) ? $dbVersions[$module]['data_version'] : 'n/a',
                !$this->_readConnection
                    ? 'n/a'
                    : (Mage::getStoreConfigFlag('advanced/modules_disable_output/' . $module) ? 'No' : 'Yes'),
                empty($moduleToConfigFileMap) ? 'n/a' : ($moduleExists && $moduleEnabled ? 'Yes' : 'No'),
            ];
        }

        return $modulesData;
    }

    /**
     * Generate module => config_file map
     * Files being collected in app/etc/modules directory
     *
     * @return array<mixed>
     */
    protected function _getModulesConfigFileMap(): array
    {
        $etcModulesDir = Mage::getBaseDir('etc') . DS . 'modules' . DS;
        if (!is_readable($etcModulesDir)) {
            return [];
        }

        $moduleToConfigFileMap = [];
        $modulesConfigFiles = $this->_getFilesList($etcModulesDir, 1, self::REPORT_FILE_LIST_FILES, [], '^.*\.xml$');
        foreach ($modulesConfigFiles as $configFile) {
            // If config file is not possible to read then it will be skipped
            if (!is_readable($configFile)
                || $this->_getFileSize($configFile) > self::MODULE_CONFIG_FILE_MAX_SIZE
            ) {
                continue;
            }
            $configData = file_get_contents($configFile);
            preg_match_all('~<([a-z0-9]+)\_([a-z0-9]+)>~i', $configData, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                /*
                 * Note: each module can be defined only once in any config, so it will be defined only for
                 * one code pool
                 */
                $moduleToConfigFileMap[$match[1] . '_' . $match[2]] = $configFile;
            }
        }

        return $moduleToConfigFileMap;
    }

    /**
     * Generate relative path to module directory by its name and code pool
     */
    protected function _getModulePath(string $moduleName, string $codePool): string
    {
        return 'app' . DS . 'code' . DS . $codePool . DS
        . implode(DS, explode('_', $moduleName)) . DS;
    }


    /**
     * Generate count data information
     *
     * Supported counting for:
     * Stores, Tax Rules, Customers, Customer Attributes, Customer Segments, Orders, Categories, Products,
     * Product Attributes, URL Rewrites, Shopping Cart Price Rules, Catalog Price Rules, CMS Pages, Banners,
     * Log Visitors, Log Visitors Online, Log URLs, Log Quotes, Log Customers
     *
     * @param array<mixed> $arguments
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCountData(array $arguments = []): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Count data can\'t be retrieved.');
        }

        $connection = $this->_readConnection;
        $dataCount = [];

        // Stores number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('core/store')}`");
            $dataCount[] = ['Stores', $info[0]['cnt'] ?? 0];
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Tax Rules number
        try {
            $info = $connection->fetchAll(
                "SELECT COUNT(1) as cnt FROM `{$this->_getTableName('tax/tax_calculation_rule')}`",
            );
            $dataCount[] = ['Tax Rules', $info[0]['cnt'] ?? 0];
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Customers number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('customer/entity')}`");
            $dataCount[] = ['Customers', $info[0]['cnt'] ?? 0];
        } catch (Exception $e) {
            $this->_log($e);
        }

        $count = sizeof($dataCount);

        // Customer Attributes number
        try {
            $_info = $this->_getAttributesCount('customer');
            foreach ($_info as $_infoEntry) {
                $dataCount[] = $_infoEntry;
            }
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Customer Address Attributes number
        try {
            $_info = $this->_getAttributesCount('customer_address');
            foreach ($_info as $_infoEntry) {
                $dataCount[] = $_infoEntry;
            }
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Customer Segments
        if ($this->_isModuleEnabledForTool('Enterprise_CustomerSegment')) {
            try {
                $info = $connection->fetchAll(
                    "SELECT `is_active` FROM `{$this->_getTableName('enterprise_customersegment/segment')}`",
                );
                if ($info) {
                    $counter = 0;
                    foreach ($info as $_data) {
                        if ($_data['is_active']) {
                            $counter++;
                        }
                    }
                    $dataCount[] = ['Customer Segments', sizeof($info), 'Active Segments: ' . $counter];
                } else {
                    $dataCount[] = ['Customer Segments', 0];
                }
                $count++;
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        // Orders number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('sales/order')}`");
            $dataCount[] = ['Sales Orders', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Categories number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('catalog/category')}`");
            $dataCount[] = ['Categories', isset($info[0]['cnt']) ? --$info[0]['cnt'] : 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Category Attributes number
        try {
            $_info = $this->_getAttributesCount('category');
            foreach ($_info as $_infoEntry) {
                $dataCount[] = $_infoEntry;
            }
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Products number
        try {
            $info = $connection->fetchAll("
                SELECT COUNT(1) as cnt, `type_id` FROM `{$this->_getTableName('catalog/product')}` GROUP BY `type_id`
            ");
            if ($info) {
                $counter = 0;
                $extra = '';
                foreach ($info as $_data) {
                    $counter += $_data['cnt'];
                    $extra .= $_data['type_id'] . ': ' . $_data['cnt'] . '; ';
                }
                $dataCount[] = ['Products', $counter, 'Product Types: ' . $extra];
            } else {
                $dataCount[] = ['Products', 0];
            }
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Product Attributes number
        try {
            $_info = $this->_getAttributesCount('product');
            foreach ($_info as $_infoEntry) {
                $dataCount[] = $_infoEntry;
            }
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Product Attributes Flat Table Row Size
        try {
            $_info = $this->_getProductAttributesRowSizeForFlatTable();
            $dataCount[] = [
                'Product Attributes Flat Table Row Size',
                $_info > 0 ? $this->_formatBytes($_info) : 'n/a',
                $_info . ' bytes',
            ];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Shopping Cart Price Rules number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('salesrule/rule')}`");
            $dataCount[] = ['Shopping Cart Price Rules', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Catalog Price Rules number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('catalogrule/rule')}`");
            $dataCount[] = ['Catalog Price Rules', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Target Rules (Rule-Based Relations) number
        if ($this->_isModuleEnabledForTool('Enterprise_TargetRule')) {
            try {
                $info = $connection->fetchAll("
                    SELECT COUNT(1) as cnt FROM `{$this->_getTableName('enterprise_targetrule/rule')}`
                ");
                $dataCount[] = ['Target Rules', $info[0]['cnt'] ?? 0];
                $count++;
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        // CMS Pages number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('cms/page')}`");
            $dataCount[] = ['CMS Pages', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Banners number
        try {
            $info = $connection->fetchAll("
                SELECT COUNT(1) as cnt FROM `{$this->_getTableName('enterprise_banner/banner')}`
            ");
            $dataCount[] = ['Banners', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // URL Rewrites number
        try {
            $urlRewriteTable = $this->_getTableName('core/url_rewrite');
            if ($this->_isEnterpriseUrlRewriteEnabled()) {
                $urlRewriteTable = $this->_getTableName('enterprise_urlrewrite/url_rewrite');
            }
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$urlRewriteTable}`");
            $dataCount[] = ['URL Rewrites', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // URL Redirects number
        if ($this->_isEnterpriseUrlRewriteEnabled()) {
            try {
                $info = $connection->fetchAll(
                    "SELECT COUNT(1) as cnt FROM `{$this->_getTableName('enterprise_urlrewrite/redirect')}`",
                );
                $dataCount[] = ['URL Redirects', $info[0]['cnt'] ?? 0];
                $count++;
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        // Core Cache records
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('core/cache')}`");
            $dataCount[] = ['Core Cache Records', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Core Cache Tag records
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('core/cache_tag')}`");
            $dataCount[] = ['Core Cache Tags', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Log Visitors number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('log/visitor')}`");
            $dataCount[] = ['Log Visitors', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Log Visitors Online number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('log/visitor_online')}`");
            $dataCount[] = ['Log Visitors Online', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Log URLs number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('log/url_table')}`");
            $dataCount[] = ['Log URLs', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Log Quotes number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('log/quote_table')}`");
            $dataCount[] = ['Log Quotes', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Log Customers number
        try {
            $info = $connection->fetchAll("SELECT COUNT(1) as cnt FROM `{$this->_getTableName('log/customer')}`");
            $dataCount[] = ['Log Customers', $info[0]['cnt'] ?? 0];
            $count++;
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Data Count'] = [
            'header' => ['Entity', 'Count', 'Extra'],
            'data' => $dataCount,
            'count' => $count,
        ];

        return $systemReport;
    }

    /**
     * Collect catalog attributes information
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getAttributesCount(string $type = 'product'): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Count data can\'t be retrieved.');
        }

        $connection = $this->_readConnection;
        switch ($type) {
            case 'customer':
                $title = 'Customer Attributes';
                $entityTypeCode = $type;
                $flagColumns = [
                    'main_table.`is_system`',
                    'main_table.`is_used_for_customer_segment`',
                    'main_table.`is_visible`',
                ];
                $eavMainTable = $this->_getTableName('customer/eav_attribute');
                break;
            case 'customer_address':
                $title = 'Customer Address Attributes';
                $entityTypeCode = $type;
                $flagColumns = [
                    'main_table.`is_system`',
                    'main_table.`is_used_for_customer_segment`',
                    'main_table.`is_visible`',
                ];
                $eavMainTable = $this->_getTableName('customer/eav_attribute');
                break;
            case 'category':
                $title = 'Category Attributes';
                $entityTypeCode = Mage_Catalog_Model_Category::ENTITY;
                $flagColumns = [
                    'main_table.`is_visible_on_front`',
                    'main_table.`is_used_for_promo_rules`',
                ];
                $eavMainTable = $this->_getTableName('catalog/eav_attribute');
                break;
            case 'product':
                $title = 'Product Attributes';
                $entityTypeCode = Mage_Catalog_Model_Product::ENTITY;
                $flagColumns = [
                    'main_table.`is_visible_on_front`',
                    'main_table.`is_searchable`',
                    'main_table.`is_filterable`',
                    'main_table.`is_used_for_promo_rules`',
                ];
                $eavMainTable = $this->_getTableName('catalog/eav_attribute');
                break;
            default:
                throw new Exception(
                    '_getAttributesInfo() doesn\'t support specified attributes entity type: "' . (string) $type . '".'
                    . ' Count data can\'t be retrieved.',
                );
        }

        $result = [];
        $entityTypeId = (int) Mage::getSingleton('eav/config')->getEntityType($entityTypeCode)->getId();
        $availableFlagColumns = [];
        foreach ($flagColumns as $flagColumn) {
            if (preg_match('/^main_table\.`([^`]+)`$/', $flagColumn, $matches)
                && $connection->tableColumnExists($eavMainTable, $matches[1])
            ) {
                $availableFlagColumns[] = $flagColumn;
            }
        }
        if ($availableFlagColumns === []) {
            $availableFlagColumns[] = 'main_table.`attribute_id`';
        }
        $flagColumns = implode(', ', $availableFlagColumns);
        $info = $connection->fetchAll("
            SELECT ea.`backend_type`, ea.`is_user_defined`, {$flagColumns}
            FROM `{$eavMainTable}` `main_table`
            INNER JOIN `{$this->_getTableName('eav/attribute')}` ea ON
                (ea.`attribute_id` = main_table.`attribute_id` AND ea.`entity_type_id` = '{$entityTypeId}')
        ");
        if ($info) {
            $_byType = $_extra = [];
            foreach ($info as $_data) {
                foreach ($_data as $key => $data) {
                    if ($key == 'backend_type') {
                        $_byType[$_data[$key]] ??= 0;
                        $_byType[$_data[$key]]++;
                    } else {
                        $_extra[$key] ??= 0;
                        if ($_data[$key]) {
                            $_extra[$key]++;
                        }
                    }
                }
            }
            $extra1 = $extra2 = '';
            foreach ($_extra as $key => $num) {
                $extra1 .= $key . ': ' . $num . '; ';
            }
            foreach ($_byType as $key => $num) {
                $extra2 .= $key . ': ' . $num . '; ';
            }
            $result[] = [$title, sizeof($info), 'Attributes Flags: ' . $extra1];
            $result[] = ['', '', 'Attributes Types: ' . $extra2];
        } else {
            $result[] = [$title, 0];
        }

        return $result;
    }

    /**
     * Calculate approximately the size of table row if using flat functionality based on product attributes list
     *
     * @return int
     *
     * @throws Exception
     */
    protected function _getProductAttributesRowSizeForFlatTable(): int|false
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Count data can\'t be retrieved.');
        }

        $connection = $this->_readConnection;
        $entityTypeId = (int) Mage::getSingleton('eav/config')
            ->getEntityType(Mage_Catalog_Model_Product::ENTITY)->getId();
        $info = $connection->fetchAll("
            SELECT ea.`backend_type`
            FROM `{$this->_getTableName('catalog/eav_attribute')}` `main_table`
            INNER JOIN `{$this->_getTableName('eav/attribute')}` ea ON
                (ea.`attribute_id` = main_table.`attribute_id` AND ea.`entity_type_id` = '{$entityTypeId}')
        ");

        /**
         * Dynamic EAV attributes
         *
         * @see http://dev.mysql.com/doc/refman/5.0/en/storage-requirements.html
         */
        $typeSizes = [
            'varchar'   => (255 + 1) * 3,
            'int'       => 4,
            'datetime'  => 8,
            'decimal'   => 4 + 2, // because decimal type = DECIMAL(12, 4)
        ];
        $result = 0;
        if (!$info) {
            return false;
        }
        $_byType = [];
        foreach ($info as $_data) {
            if ($_data['backend_type'] == 'static') {
                continue;
            }
            $_byType[$_data['backend_type']] ??= 0;
            $_byType[$_data['backend_type']]++;
        }
        foreach ($_byType as $type => $count) {
            if (isset($typeSizes[$type])) {
                $result += $typeSizes[$type] * $count;
            }
        }

        /**
         * Static product entity attributes
         *
         * @see http://dev.mysql.com/doc/refman/5.0/en/storage-requirements.html
         */
        $typeSizes = [
            'tinyint'   => 1,
            'smallint'  => 2,
            'mediumint' => 3,
            'int'       => 4,
            'integer'   => 4,
            'bigint'    => 8,
            'float'     => 4,
            'double'    => 8,
            'real'      => 8,
            'date'      => 3,
            'time'      => 3,
            'datetime'  => 8,
            'timestamp' => 4,
            'year'      => 1,
        ];
        $describe = $connection->describeTable($this->_getTableName('catalog/product'));
        if (empty($describe)) {
            return false;
        }
        foreach ($describe as $column) {
            if (isset($typeSizes[$column['DATA_TYPE']])) {
                $result += $typeSizes[$column['DATA_TYPE']];
            } elseif ($column['DATA_TYPE'] == 'varchar') {
                $result += ($column['LENGTH'] + 1) * 3;
            } elseif ($column['DATA_TYPE'] == 'decimal') {
                $leftOver = $column['PRECISION'] - floor($column['PRECISION'] / 9) * 9;
                $result += floor($column['PRECISION'] / 9) * 4 + ceil($leftOver / 2);
            }
        }

        return (int) $result;
    }

    /**
     * Generate major configuration data
     *
     * @return array<mixed>
     */
    protected function _generateConfigurationData(): array
    {
        // Supported configurations
        $configPaths = [
            // url, STORE VIEW
            ['path' => 'web/secure/base_url', 'name' => 'Base Secured URL'],
            // url, STORE VIEW
            ['path' => 'web/unsecure/base_url', 'name' => 'Base Unsecured URL'],
            // text, WEBSITE
            ['path' => 'currency/options/base', 'name' => 'Base Currency'],
            // 1, STORE VIEW
            ['path' => 'dev/log/active', 'name' => 'Enable Log', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'system/log/enabled', 'name' => 'Log Tables Cleaning', 'enabled_flag' => true],
            // 1, STORE VIEW
            ['path' => 'dev/js/merge_files', 'name' => 'Merge JavaScript Files', 'enabled_flag' => true],
            // 1, STORE VIEW
            ['path' => 'dev/css/merge_css_files', 'name' => 'Merge CSS Files', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'admin/security/use_form_key', 'name' => 'Add Secret Key to URLs', 'enabled_flag' => true],
            // 1, GLOBAL
            [
                'path' => 'catalog/frontend/flat_catalog_category',
                'name' => 'Flat Catalog Category',
                'enabled_flag' => true,
            ],
            // 1, GLOBAL
            [
                'path' => 'catalog/frontend/flat_catalog_product',
                'name' => 'Flat Catalog Product',
                'enabled_flag' => true,
            ],
            // 1, WEBSITE
            ['path' => 'tax/weee/enable', 'name' => 'Fixed Product Taxes (FPT)', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'compiler', 'name' => 'Compilation', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'maintenance_mode', 'name' => 'Maintenance Mode', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'solr_engine', 'name' => 'Solr Search', 'enabled_flag' => true],
            // 1, GLOBAL
            ['path' => 'catalog/search/engine', 'name' => 'Search Engine'],
            // 1, STORE VIEW
            ['path' => 'system/page_crawl/enable', 'name' => 'Full Page Cache Crawler', 'enabled_flag' => true],
            // 1, GLOBAL
            [
                'path' => 'customer/enterprise_customersegment/is_enabeld',
                'name' => 'Customer Segment Functionality',
                'enabled_flag' => true,
            ],
            // custom
            ['path' => 'table_prefix', 'name' => 'DB Table Prefix'],
            // text, STORE VIEW
            ['path' => 'web/cookie/cookie_lifetime', 'name' => 'Cookie Lifetime'],
            // text, STORE VIEW
            ['path' => 'web/cookie/cookie_path', 'name' => 'Cookie Path'],
            // text, STORE VIEW
            ['path' => 'web/cookie/cookie_domain', 'name' => 'Cookie Domain'],
            // 1, STORE VIEW
            ['path' => 'web/cookie/cookie_httponly', 'name' => 'Use HTTP Only', 'enabled_flag' => true],
            // 1, WEBSITE
            ['path' => 'web/cookie/cookie_restriction', 'name' => 'Cookie Restriction Mode','enabled_flag' => true],
            // 1, GLOBAL
            [
                'path' => 'web/session/use_remote_addr',
                'name' => 'Validate REMOTE_ADDR',
                'enabled_flag' => true,
            ],
            // 1, GLOBAL
            [
                'path' => 'web/session/use_http_via',
                'name' => 'Validate HTTP_VIA',
                'enabled_flag' => true,
            ],
            // 1, GLOBAL
            [
                'path' => 'web/session/use_http_x_forwarded_for',
                'name' => 'Validate HTTP_X_FORWARDED_FOR',
                'enabled_flag' => true,
            ],
            // 1, GLOBAL
            [
                'path' => 'web/session/use_http_user_agent',
                'name' => 'Validate HTTP_USER_AGENT',
                'enabled_flag' => true,
            ],
            // 1, WEBSITE
            ['path' => 'web/session/use_frontend_sid', 'name' => 'Use SID on Frontend', 'enabled_flag' => true],
        ];

        $data = [];
        $configData = $this->_getConfigValues($configPaths);
        foreach ($configData as $info) {
            $data[] = [
                $info['name'],
                $info['enabled'],
                $info['value'],
                $info['scope'],
            ];
        }

        $systemReport = [];
        $systemReport['Configuration'] = [
            'header' => ['Name', 'Enabled', 'Value', 'Scope'],
            'data' => $data,
        ];

        return $systemReport;
    }


    /**
     * Collect configuration values by specified config paths
     *
     * @param array<mixed> $configPaths
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _getConfigValues(array $configPaths): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Config data for stores can\'t be retrieved.');
        }
        $configData = [];
        $stores = Mage::app()->getStores();

        foreach ($configPaths as $info) {
            try {
                $_configData = $this->_prepareConfigData($info);
                if (!is_null($_configData)) {
                    $configData[] = $_configData;
                    continue;
                }

                $originalDefaultValue = Mage::getStoreConfig($info['path'], Mage_Core_Model_App::DISTRO_STORE_ID);
                $originalDefaultValue = $this->_prepareConfigValue($info, $originalDefaultValue);
                $configData[] = [
                    'name' => $info['name'],
                    'enabled' => (isset($info['enabled_flag']) ? ($originalDefaultValue ? 'Yes' : 'No') : ''),
                    'value' => isset($info['enabled_flag']) ? '' : $originalDefaultValue,
                    'scope' => '[Default]',
                    'extra' => $info['extra'] ?? null,
                ];

                // Then determine values which are different from default one
                /** @var Mage_Core_Model_Store $store */
                foreach ($stores as $store) {
                    $value = Mage::getStoreConfig($info['path'], $store);
                    $value = $this->_prepareConfigValue($info, $value);
                    if ($value == $originalDefaultValue) {
                        continue;
                    }
                    $website = $store->getWebsite();
                    $group = $store->getGroup();
                    $configData[] = [
                        'name' => $info['name'],
                        'enabled' => (isset($info['enabled_flag']) ? ($value ? 'Yes' : 'No') : ''),
                        'value' => isset($info['enabled_flag']) ? '' : $value,
                        'scope' => '[' . ($website ? $website->getName() : '') . '] -> ['
                            . ($group ? $group->getName() : '') . '] -> [' . $store->getName() . ']',
                        'extra' => $info['extra'] ?? null,
                    ];
                }
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        return $configData;
    }

    /**
     * Prepare config value
     *
     * @param array<mixed> $configInfo
     * @param string $value
     *
     * @return string
     */
    protected function _prepareConfigValue(array $configInfo, mixed $value): mixed
    {
        if (str_starts_with($configInfo['path'], 'design/') && empty($value)) {
            if ($configInfo['path'] == 'design/package/name') {
                $value = Mage_Core_Model_Design_Package::BASE_PACKAGE;
            } else {
                $value = Mage_Core_Model_Design_Package::DEFAULT_THEME;
            }
        }

        if ($configInfo['path'] == 'catalog/search/engine') {
            switch ($value) {
                case 'catalogsearch/fulltext_engine':
                    $value = 'MySQL Fulltext';
                    break;
                case 'enterprise_search/engine':
                    $value = 'Solr';
                    break;
                default:
                    break;

            }
        }

        return $value;
    }

    /**
     * Prepare config data
     *
     * @param array<string, mixed> $configInfo
     * @return array<string, mixed>|null
     */
    protected function _prepareConfigData(array $configInfo): ?array
    {
        if ($configInfo['path'] == 'compiler') {
            $enabled = $this->_isCompilerEnabled() ? 'Yes' : 'No';
            return [
                'name' => $configInfo['name'],
                'enabled' => $enabled,
                'value' => '',
                'scope' => '[Default]',
                'extra' => null,
            ];
        }

        if ($configInfo['path'] == 'table_prefix') {
            return [
                'name' => $configInfo['name'],
                'enabled' => '',
                'value' => (string) Mage::getConfig()->getTablePrefix(),
                'scope' => '[Default]',
                'extra' => null,
            ];
        }

        if ($configInfo['path'] == 'solr_engine') {
            $value = Mage::getStoreConfig('catalog/search/engine', Mage_Core_Model_App::ADMIN_STORE_ID);
            return [
                'name' => $configInfo['name'],
                'enabled' => $value == 'enterprise_search/engine' ? 'Yes' : 'No',
                'value' => '',
                'scope' => '[Default]',
                'extra' => null,
            ];
        }

        if ($configInfo['path'] == 'maintenance_mode') {
            $maintenanceFile = $this->_getRootPath() . self::REPORT_MAINTENANCE_MODE_FLAG_FILE_NAME;
            $value = is_file($maintenanceFile);
            return [
                'name' => $configInfo['name'],
                'enabled' => $value ? 'Yes' : 'No',
                'value' => '',
                'scope' => '[Default]',
                'extra' => null,
            ];
        }

        return null;
    }

    /**
     * Generate app/etc/local.xml configuration data
     *
     * @param array<mixed> $arguments
     *
     * @return array<mixed>
     */
    protected function _generateEtcLocalXmlData(array $arguments = []): array
    {
        $data = [];
        $xmlFile = Mage::getBaseDir('etc') . DIRECTORY_SEPARATOR . 'local.xml';
        $parsedXmlData = $this->_loadAndParseXmlConfigFile($xmlFile);
        foreach ($parsedXmlData as $key => $value) {
            $data[] = [$key, $value];
        }

        $systemReport = [];
        $systemReport['Data from app/etc/local.xml'] = [
            'header' => ['Path', 'Value'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate app/etc/config.xml configuration data
     *
     * @param array<mixed> $arguments
     *
     * @return array<mixed>
     */
    protected function _generateEtcConfigXmlData(array $arguments = []): array
    {
        $data = [];
        $xmlFile = Mage::getBaseDir('etc') . DIRECTORY_SEPARATOR . 'config.xml';
        $parsedXmlData = $this->_loadAndParseXmlConfigFile($xmlFile);
        foreach ($parsedXmlData as $key => $value) {
            $data[] = [$key, $value];
        }

        $systemReport = [];
        $systemReport['Data from app/etc/config.xml'] = [
            'header' => ['Path', 'Value'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate app/etc/enterprise.xml configuration data
     *
     * @param array<mixed> $arguments
     *
     * @return array<mixed>
     */
    protected function _generateEtcEnterpriseXmlData(array $arguments = []): array
    {
        $data = [];
        $xmlFile = Mage::getBaseDir('etc') . DIRECTORY_SEPARATOR . 'enterprise.xml';
        $parsedXmlData = $this->_loadAndParseXmlConfigFile($xmlFile);
        foreach ($parsedXmlData as $key => $value) {
            $data[] = [$key, $value];
        }

        $systemReport = [];
        $systemReport['Data from app/etc/enterprise.xml'] = [
            'header' => ['Path', 'Value'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Load and parse local.xml config file
     *
     * @param $file
     *
     * @return array<mixed>
     */
    protected function _loadAndParseXmlConfigFile(string $file): array
    {
        static $parsedXmlData = [];
        if (!isset($parsedXmlData[$file])) {
            if (!is_readable($file)) {
                return [];
            }
            $xmlObject = simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NOCDATA);
            $parsedXmlData[$file] = $this->_parseXmlObject($xmlObject);
        }

        return $parsedXmlData[$file];
    }

    /**
     * Parse XML tree
     *
     * @return array<mixed>
     */
    protected function _parseXmlObject(SimpleXMLElement $xmlObject, bool $resetStaticData = true): array
    {
        static $nodeLevel = 0;
        if ($resetStaticData) {
            $nodeLevel = 0;
        }
        $data = [];
        $indent = str_repeat(' ', $nodeLevel * 4);
        /** @var SimpleXMLElement $value */
        foreach ($xmlObject as $key => $value) {
            if (sizeof($value->children()) > 0) {
                $data[$indent . '<' . $key . '>'] = '';
                $nodeLevel++;
                $data = array_merge($data, $this->_parseXmlObject($value, false));
            } else {
                $data[$indent . '<' . $key . '>'] = in_array($key, $this->_xmlConfigRestrictedFields)
                    ? '****'
                    : (string) $value;
            }
        }
        $nodeLevel--;

        return $data;
    }


    /**
     * Generate Shipping Methods information
     *
     * @return array<mixed>
     */
    protected function _generateShippingMethodsData(): array
    {
        $data = $configPaths = [];
        $methods = Mage::app()->getConfig()->getNode('default/carriers');
        if ($methods) {
            foreach ($methods->children() as $code => $info) {
                if ((string) $code == 'googlecheckout') {
                    $codes = [
                        'checkout_shipping_merchant' => 'Google Checkout Shipping - Merchant Calculated',
                        'checkout_shipping_carrier'  => 'Google Checkout Shipping - Carrier Calculated',
                        'checkout_shipping_flatrate' => 'Google Checkout Shipping - Flat Rate',
                        'checkout_shipping_virtual'  => 'Google Checkout Shipping - Digital Delivery',
                    ];
                    foreach ($codes as $_code => $title) {
                        $configPaths[] = [
                            'path' => 'google/' . $_code . '/active',
                            'name' => $title,
                            'enabled_flag' => true,
                            'extra' => [
                                'code' => $_code,
                                'title' => $title,
                                'name' => '',
                            ],
                        ];
                    }
                    continue;
                }
                $configPaths[] = [
                    'path' => 'carriers/' . $code . '/active',
                    'name' => (string) $info->title ?: $code,
                    'enabled_flag' => true,
                    'extra' => [
                        'code' => (string) $code,
                        'title' => (string) $info->title,
                        'name' => (string) $info->name,
                    ],
                ];
            }
        }
        $configData = $this->_getConfigValues($configPaths);
        foreach ($configData as $path) {
            $data[] = [
                $path['extra']['code'],
                $path['extra']['name'],
                $path['extra']['title'],
                $path['enabled'],
                $path['scope'],
            ];
        }

        $systemReport = [];
        $systemReport['Shipping Methods'] = [
            'header' => ['Code', 'Name', 'Title', 'Enabled', 'Scope'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate Payment Methods information
     *
     * @return array<mixed>
     */
    protected function _generatePaymentMethodsData(): array
    {
        $methods = Mage::app()->getConfig()->getNode('default/payment');
        $firstMethods = $nextMethods = [];
        if (!$methods) {
            return [];
        }

        foreach ($methods->children() as $code => $info) {
            if (str_starts_with($code, 'pbridge_') && $code != 'pbridge_ogone_direct') {
                continue;
            }
            $scopes = [];

            $group = (string) $info->group;
            if (!$group && $code != 'authorizenet') {
                $group = str_starts_with($code, 'pbridge') ? 'pbridge' : '';
                $group = $group ?: ($info->using_pbridge ? 'pbridge' : '');
            }

            $path = 'payment/' . $code . '/active';
            if ($code == 'googlecheckout') {
                $path = 'google/checkout/active';
            }
            $isEnabledValues = $this->_getConfigValues(
                [
                    [
                        'path' => $path,
                        'name' => (string) $code,
                        'enabled_flag' => true,
                    ],
                ],
            );
            foreach ($isEnabledValues as $value) {
                $scopes[] = $value['scope'];
                $isEnabledValues[$value['scope']] = $value;
            }
            $viaPBridgeValues = $this->_getConfigValues(
                [
                    [
                        'path' => 'payment/' . $code . '/using_pbridge',
                        'name' => (string) $code,
                        'enabled_flag' => true,
                    ],
                ],
            );
            foreach ($viaPBridgeValues as $value) {
                $scopes[] = $value['scope'];
                $viaPBridgeValues[$value['scope']] = $value;
            }
            $methodsConfig = [
                'code' => (string) $code,
                'title' => (string) $info->title,
                'group' => $group,
                'enabled' => $isEnabledValues,
                'viapbridge' => $viaPBridgeValues,
                'scopes' => array_merge(array_unique($scopes), []),
            ];

            if ($group == '' || $group == 'offline' || $group == 'pbridge') {
                $firstMethods[] = $methodsConfig;
            } else {
                $nextMethods[] = $methodsConfig;
            }
        }

        $methodsConfig = array_merge($firstMethods, $nextMethods);
        $data = [];
        foreach ($methodsConfig as $config) {
            foreach ($config['scopes'] as $scope) {
                $data[] = [
                    $config['code'],
                    $config['group'],
                    $config['title'],
                    $config['enabled'][$scope]['enabled'] ?? $config['enabled']['[Default]']['enabled'],
                    $config['viapbridge'][$scope]['enabled'] ?? $config['viapbridge']['[Default]']['enabled'],
                    $scope,
                ];
            }
        }

        $systemReport = [];
        $systemReport['Payment Methods'] = [
            'header' => ['Code', 'Group', 'Title', 'Enabled', 'VIA PBridge', 'Scope'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate Payments Functionality Matrix
     * Data will be collected only in PHP >= 5.3.0, because required method ReflectionProperty::setAccessible()
     * was implemented in PHP 5.3.0
     *
     * Supported Payments Info:
     * - Code
     * - Name
     * - Group
     * - Is Gateway
     * - Can Void
     * - Is Used For Checkout
     * - Is Used For Multishipping
     * - Capture Online
     * - Partial Capture Online
     * - Refund Online
     * - Partial Refund Online
     * - Capture Offline
     * - Partial Capture Offline
     * - Refund Offline
     * - Partial Refund Offline
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generatePaymentsFunctionalityMatrixData(array $arguments = []): array
    {
        $systemReport = $data = [];
        /**
         * ReflectionProperty::setAccessible was implemented in PHP 5.3.0
         *
         * @link http://de2.php.net/manual/en/reflectionproperty.setaccessible.php
         */
        if (version_compare(PHP_VERSION, '5.3.0', '<')) {
            $message = 'Payments Functionality Matrix is not available. '
                . 'ReflectionProperty::setAccessible is required for data collection, '
                . 'but it was implemented in PHP 5.3.0; your PHP version is lower.';
            $systemReport['Payments Functionality Matrix'] = [
                'header' => ['Warning'],
                'data' => [[$message]],
            ];

            return $systemReport;
        }

        $methods = Mage::app()->getConfig()->getNode('default/payment');
        if ($methods) {
            $methods = $methods->children();
            foreach ($methods as $code => $info) {
                try {
                    $name = (string) $info->title ?: 'n/a';
                    $group = (string) $info->group;
                    if (!$group && $code != 'authorizenet') {
                        $group = str_starts_with($code, 'pbridge') ? 'pbridge' : '';
                        $group = $group ?: ($info->using_pbridge ? 'pbridge' : '');
                    }

                    if (str_starts_with($code, 'pbridge_') && $code != 'pbridge_ogone_direct') {
                        continue;
                    }

                    /** @var Mage_Payment_Helper_Data $paymentHelper */
                    $paymentHelper = Mage::helper('payment');
                    $payment = $paymentHelper->getMethodInstance($code);
                    // Try to define if method proxies through Payment Bridge,
                    // if yes then collect data for PB payment method
                    if (!$payment) {
                        $pBridgePaymentMethodCode = 'pbridge_' . $code;
                        $payment = $paymentHelper->getMethodInstance($pBridgePaymentMethodCode);
                    }

                    if (!$payment) {
                        $data[] = [
                            $code, $name, $group,
                            'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a', 'n/a',
                        ];
                        continue;
                    }
                    $readProperty = static function (object $object, string $property): mixed {
                        $reflection = new ReflectionObject($object);
                        if (!$reflection->hasProperty($property)) {
                            return null;
                        }
                        return $reflection->getProperty($property)->getValue($object);
                    };

                    $isGateway = $readProperty($payment, '_isGateway');
                    $canVoid = $readProperty($payment, '_canVoid');
                    $canUseCheckout = $readProperty($payment, '_canUseCheckout');
                    $canUseForMultishipping = $readProperty($payment, '_canUseForMultishipping');
                    $canCapture = $readProperty($payment, '_canCapture');
                    $canCapturePartial = $readProperty($payment, '_canCapturePartial');
                    $canRefund = $readProperty($payment, '_canRefund');
                    $canRefundInvoicePartial = $readProperty($payment, '_canRefundInvoicePartial');

                    $data[] = [
                        $code,
                        $name,
                        $group,
                        $isGateway ? 'Yes' : 'No',
                        $canVoid ? 'Yes' : 'No',
                        $canUseCheckout ? 'Yes' : 'No',
                        $canUseForMultishipping === null
                            ? 'n/a'
                            : ($canUseForMultishipping ? 'Yes' : 'No'),
                        $canCapture ? 'Yes' : 'No',
                        $canCapture && $canCapturePartial ? 'Yes' : 'No',
                        $canRefund ? 'Yes' : 'No',
                        $canRefund && $canRefundInvoicePartial ? 'Yes' : 'No',
                        'Yes',
                        $canCapture && $canCapturePartial ? 'Yes' : 'No',
                        'Yes',
                        $canRefund && $canRefundInvoicePartial ? 'Yes' : 'No',
                    ];
                } catch (Exception $e) {
                    $this->_log($e);
                }
            }
        }

        $systemReport['Payments Functionality Matrix'] = [
            'header' => [
                'Code',
                'Title',
                'Group',
                'Is Gateway',
                'Void',
                'For Checkout',
                'For Multishipping',
                'Capture Online',
                'Partial Capture Online',
                'Refund Online',
                'Partial Refund Online',
                'Capture Offline',
                'Partial Capture Offline',
                'Refund Offline',
                'Partial Refund Offline',
            ],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate log files entries count and log files sizes
     * Generate top messages and their last occurrence dates
     *
     * @return array<mixed>
     */
    protected function _generateLogFilesData(): array
    {
        $systemReport = [];
        $logDir = Mage::getBaseDir('log') . DIRECTORY_SEPARATOR;
        $directoryHandler = opendir($logDir);
        $data = $exceptions = $sysMessages = $currentSystemMessages = $currentExceptionMessages = [];
        $filesCount = 0;
        $currentDate = date('Y-m-d');
        $systemLogFile = (string) Mage::getStoreConfig('dev/log/file') ?: 'system.log';
        $exceptionLogFile = (string) Mage::getStoreConfig('dev/log/exception_file') ?: 'exception.log';

        if ($directoryHandler) {
            clearstatcache();
            while (($entry = readdir($directoryHandler)) !== false
                && $filesCount <= self::TABLE_DATA_ROW_MAXIMUM_COUNT_FOR_OUTPUT
            ) {
                $file = $logDir . $entry;

                // Take into account only files with "log" extension
                if (!is_file($file) || pathinfo($entry, PATHINFO_EXTENSION) !== 'log') {
                    continue;
                }

                $logEntriesNumber = 0;
                $fileSize = $this->_getFileSize($file) ?? 0;

                $exceptionStarted = $exceptionEnded = false;
                $exceptionMessage = $exceptionStack = '';
                $lastDate = $_exceptionDatePart = '';

                // If file is not too big then calculate log entries number
                if ($fileSize <= self::MAX_FILE_SIZE_TO_OPEN_FOR_LOG_ENTRIES_CALC && is_readable($file)) {
                    $lines = 0;
                    // To use just small portion of memory fgets() must be used
                    $handle = fopen($file, 'r');
                    while (!feof($handle)) {
                        // But sometimes file can contain long one line which can be very huge,
                        // so defend against such case by reading just 4 KB of data per line
                        $line = fgets($handle, 4096);
                        if ($line === false) {
                            break;
                        }
                        // This is regular expression for Zend produced log file entries
                        // like 2012-05-11T06:04:45+00:00 ERR (3): ...
                        $matched = (int) preg_match('~^[-0-9]+T[:0-9]+[-+][:0-9]+[^\(]+\([^\)]+\).+$~im', $line);
                        $logEntriesNumber += $matched;

                        // Collect system log messages
                        if ($entry == $systemLogFile
                            && preg_match(
                                '~^([-0-9]+)T([:0-9]+)([-+][:0-9]+)[^\(]+\([^\)]+\):\s(.+)$~im',
                                $line,
                                $matches,
                            )
                        ) {
                            $lastDate = $matches[1] . ', ' . $matches[2] . ' [' . $matches[3] . ']';
                            if (!isset($sysMessages[$matches[4]])) {
                                $sysMessages[$matches[4]] = ['count' => 1, 'last_occurrence_date' => $lastDate];
                            } else {
                                $sysMessages[$matches[4]]['count']++;
                                $sysMessages[$matches[4]]['last_occurrence_date'] = $lastDate;
                            }

                            if ($matches[1] == $currentDate) {
                                if (!isset($currentSystemMessages[$matches[4]])) {
                                    $currentSystemMessages[$matches[4]] = [
                                        'count' => 1,
                                        'last_occurrence_date' => $lastDate,
                                    ];
                                } else {
                                    $currentSystemMessages[$matches[4]]['count']++;
                                    $currentSystemMessages[$matches[4]]['last_occurrence_date'] = $lastDate;
                                }
                            }
                        }

                        // Collect exception log messages
                        if ($entry == $exceptionLogFile) {
                            // Record date
                            if ($exceptionStarted === false
                                && preg_match('~^([-0-9]+)T([:0-9]+)([-+][:0-9]+)[^\(]+\([^\)]+\).+$~im', $line, $matches)
                            ) {
                                $exceptionStarted = true;
                                $lastDate = $matches[1] . ', ' . $matches[2] . ' [' . $matches[3] . ']';
                                $_exceptionDatePart = $matches[1];
                            }

                            // Record message
                            if ($exceptionStarted === true && $exceptionMessage === ''
                                && (
                                    preg_match('~^exception (.+)$~im', $line, $matches)
                                    || preg_match('~Exception message:\s*(.+)$~im', $line, $matches)
                                )
                            ) {
                                $exceptionMessage = $matches[1];
                            }

                            // Record exception end flag
                            if ($exceptionStarted === true
                                && preg_match('~^\#[0-9]+ \{main\}$~im', $line)
                            ) {
                                $exceptionEnded = true;
                            }

                            // Record stack trace
                            if ($exceptionEnded !== true && $exceptionMessage !== ''
                                && !preg_match('~^(?:Stack trace|Trace)\:\s*$~im', $line)
                                && !preg_match('~^exception .+$~im', $line)
                                && !preg_match('~Exception message:\s*(.+)$~im', $line)
                            ) {
                                $exceptionStack .= $line;
                            }

                            // Add exception data
                            if ($exceptionStarted === true && $exceptionEnded === true) {
                                if (!isset($exceptions[$exceptionMessage])) {
                                    $exceptions[$exceptionMessage] = [
                                        'count' => 1,
                                        'last_occurrence_date' => $lastDate,
                                        'exception_stack' => $exceptionStack,
                                    ];
                                } else {
                                    $exceptions[$exceptionMessage]['count']++;
                                    $exceptions[$exceptionMessage]['last_occurrence_date'] = $lastDate;
                                    $exceptions[$exceptionMessage]['exception_stack'] = $exceptionStack;
                                }

                                if ($_exceptionDatePart == $currentDate) {
                                    if (!isset($currentExceptionMessages[$exceptionMessage])) {
                                        $currentExceptionMessages[$exceptionMessage] = [
                                            'count' => 1,
                                            'last_occurrence_date' => $lastDate,
                                            'exception_stack' => $exceptionStack,
                                        ];
                                    } else {
                                        $currentExceptionMessages[$exceptionMessage]['count']++;
                                        $currentExceptionMessages[$exceptionMessage]['last_occurrence_date'] = $lastDate;
                                        $currentExceptionMessages[$exceptionMessage]['exception_stack'] = $exceptionStack;
                                    }
                                }

                                $exceptionStarted = $exceptionEnded = false;
                                $exceptionMessage = $exceptionStack = '';
                            }
                        }

                        // For long files output progress
                        if ($lines % 50000 == 0) {
                            $this->_log(null, 'File "' . $entry . '": ' . $lines . ' lines processed...');
                        }
                        if (substr_count($line, "\n") || substr_count($line, "\r")) {
                            $lines++;
                        }
                    }
                    fclose($handle);
                }

                $entriesNumber = $logEntriesNumber;
                if ($fileSize > self::MAX_FILE_SIZE_TO_OPEN_FOR_LOG_ENTRIES_CALC) {
                    $entriesNumber = 'File is too big';
                }
                if (!is_readable($file)) {
                    $entriesNumber = 'File is not readable';
                }

                $data[] = [
                    $entry,
                    $this->_formatBytes($fileSize, 3, 'IEC'),
                    $entriesNumber,
                    date('r', (int) filemtime($file)),
                ];
                $filesCount++;
            }
            closedir($directoryHandler);
        }

        // Log Files
        $systemReport['Log Files'] = [
            'header' => ['File', 'Size', 'Log Entries', 'Last Update'],
            'data' => $data,
        ];

        // Top System Messages
        $systemReport['Top System Messages'] = [
            'header' => ['Count', 'Message', 'Last Occurrence'],
            'data' => $this->_prepareSystemMessagesReportData($sysMessages),
        ];

        // Today's Top System Messages
        $systemReport['Today\'s Top System Messages'] = [
            'header' => ['Count', 'Message', 'Last Occurrence'],
            'data' => $this->_prepareSystemMessagesReportData($currentSystemMessages),
        ];

        // Top Exception Messages
        $systemReport['Top Exception Messages'] = [
            'header' => ['Count', 'Message', 'Stack Trace', 'Last Occurrence'],
            'data' => $this->_prepareExceptionMessagesReportData($exceptions),
        ];

        // Today's Top Exception Messages
        $systemReport['Today\'s Top Exception Messages'] = [
            'header' => ['Count', 'Message', 'Stack Trace', 'Last Occurrence'],
            'data' => $this->_prepareExceptionMessagesReportData($currentExceptionMessages),
        ];

        return $systemReport;
    }

    /**
     * Sort and prepare top system messages data for report
     *
     * @param array<mixed> $messagesData
     * @return array<mixed>
     */
    protected function _prepareSystemMessagesReportData(array $messagesData): array
    {
        $data = [];
        if (empty($messagesData)) {
            return $data;
        }

        $counts = [];
        foreach ($messagesData as $key => $messageData) {
            $counts[$key]  = $messageData['count'];
        }

        array_multisort($counts, SORT_DESC, $messagesData);

        $i = 0;
        foreach ($messagesData as $message => $messageData) {
            if ($i == self::TOP_SYSTEM_LOG_MESSAGES_NUMBER_TO_REPORT) {
                break;
            }
            $data[] = [
                $messageData['count'],
                $message,
                $messageData['last_occurrence_date'],
            ];
            $i++;
        }

        return $data;
    }

    /**
     * Sort and prepare top system messages data for report
     *
     * @param array<mixed> $messagesData
     * @return array<mixed>
     */
    protected function _prepareExceptionMessagesReportData(array $messagesData): array
    {
        $data = [];
        if (empty($messagesData)) {
            return $data;
        }
        $counts = [];
        foreach ($messagesData as $key => $messageData) {
            $counts[$key]  = $messageData['count'];
        }

        array_multisort($counts, SORT_DESC, $messagesData);

        $i = 0;
        foreach ($messagesData as $message => $messageData) {
            if ($i == self::TOP_EXCEPTION_LOG_MESSAGES_NUMBER_TO_REPORT) {
                break;
            }
            $data[] = [
                $messageData['count'],
                $message,
                $messageData['exception_stack'],
                $messageData['last_occurrence_date'],
            ];
            $i++;
        }

        return $data;
    }

    /**
     * Generate server environment information such as:
     * - OS Version
     * - Apache version
     * - Apache Loaded Modules
     * - PHP Version
     * - PHP Loaded Modules
     * - PHP Major Configuration Values
     * - MySQL Server Version (retrieved from DB adapter)
     * - MySQL Supported Engines (took into account only enabled engines)
     * - MySQL Databases Present
     * - MySQL Plugins
     * - MySQL Major Global Variables
     *
     * Current method uses cURL request to sysreport.php tool (web mode only for phpinfo).
     * Sometimes it is not allowed or not applicable to request sysreport.php from outside. In this case information
     * will be not complete.
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateEnvironmentData(): array
    {
        $data = [];
        $count = 0;
        $engine = $this->_getDatabaseEngine();
        $isMysql = $engine === 'mysql';
        $engineLabel = match ($engine) {
            'mysql' => 'MySQL',
            'pgsql' => 'PostgreSQL',
            'sqlite' => 'SQLite',
            default => 'Database',
        };
        $serverVersionLabel = $isMysql ? 'MySQL Server Version' : $engineLabel . ' Server Version';
        try {
            $phpInfo = $this->_collectPHPInfo();
        } catch (Exception $e) {
            $this->_log($e);
            $phpInfo = null;
        }
        if ($phpInfo === null) {
            $this->_log(null, 'So Environment Information will not be fully collected.');
        }

        if (is_array($phpInfo) && !empty($phpInfo)) {
            if (isset($phpInfo['General']['System'])) {
                $data[] = ['OS Information', $phpInfo['General']['System']];
                $count++;
            }
            if (isset($phpInfo['apache2handler']['Apache Version'])) {
                $data[] = ['Apache Version', $phpInfo['apache2handler']['Apache Version']];
                $count++;
            }
            if (isset($phpInfo['Apache Environment']['DOCUMENT_ROOT'])) {
                $data[] = ['Document Root', $phpInfo['Apache Environment']['DOCUMENT_ROOT']];
                $count++;
            } elseif (isset($phpInfo['PHP Variables']['_SERVER["DOCUMENT_ROOT"]'])) {
                $data[] = ['Document Root', $phpInfo['PHP Variables']['_SERVER["DOCUMENT_ROOT"]']];
                $count++;
            }
            if (isset($phpInfo['Apache Environment']['SERVER_ADDR'])
                && isset($phpInfo['Apache Environment']['SERVER_PORT'])
            ) {
                $data[] = [
                    'Server Address',
                    $phpInfo['Apache Environment']['SERVER_ADDR'] . ':' . $phpInfo['Apache Environment']['SERVER_PORT'],
                ];
                $count++;
            } elseif (isset($phpInfo['PHP Variables']['_SERVER["SERVER_ADDR"]'])
                && isset($phpInfo['PHP Variables']['_SERVER["SERVER_PORT"]'])
            ) {
                $data[] = [
                    'Server Address',
                    $phpInfo['PHP Variables']['_SERVER["SERVER_ADDR"]'] . ':'
                    . $phpInfo['PHP Variables']['_SERVER["SERVER_PORT"]'],
                ];
                $count++;
            }
            if (isset($phpInfo['Apache Environment']['REMOTE_ADDR'])
                && isset($phpInfo['Apache Environment']['REMOTE_PORT'])
            ) {
                $data[] = [
                    'Remote Address',
                    $phpInfo['Apache Environment']['REMOTE_ADDR'] . ':' . $phpInfo['Apache Environment']['REMOTE_PORT'],
                ];
                $count++;
            } elseif (isset($phpInfo['PHP Variables']['_SERVER["REMOTE_ADDR"]'])
                && isset($phpInfo['PHP Variables']['_SERVER["REMOTE_PORT"]'])
            ) {
                $data[] = [
                    'Remote Address',
                    $phpInfo['PHP Variables']['_SERVER["REMOTE_ADDR"]'] . ':'
                    . $phpInfo['PHP Variables']['_SERVER["REMOTE_PORT"]'],
                ];
                $count++;
            }
        }
        // Apache Loaded Modules
        if (is_array($phpInfo) && !empty($phpInfo) && isset($phpInfo['apache2handler']['Loaded Modules'])) {
            $modulesInfo = '';
            $modules = explode(' ', $phpInfo['apache2handler']['Loaded Modules']);
            foreach ($modules as $module) {
                $modulesInfo .= $module . "\n";
            }
            $data[] = ['Apache Loaded Modules', trim($modulesInfo)];
            $count++;
        }

        try {
            // DB Server Version
            if (!$this->_readConnection) {
                throw new Exception('Cant\'t connect to DB. Server version can\'t be retrieved.');
            }

            $data[] = [$serverVersionLabel, $this->_readConnection->getConnection()->getServerVersion()];
        } catch (Exception $e) {
            $this->_log($e);
            $data[] = [$serverVersionLabel, 'n/a'];
        }
        $count++;

        if ($isMysql) {
            // MySQL Enabled and Supported Engines
            try {
                if (!$this->_readConnection) {
                    throw new Exception('Cant\'t connect to DB. MySQL supported engines list can\'t be retrieved.');
                }

                $engines = $this->_readConnection->fetchAll('SHOW ENGINES');
                $supportedEngines = '';

                if ($engines) {
                    foreach ($engines as $engine) {
                        if ($engine['Support'] != 'NO' && $engine['Engine'] != 'DISABLED') {
                            $supportedEngines .= $engine['Engine'] . '; ';
                        }
                    }
                }
                $data[] = ['MySQL Supported Engines', $supportedEngines];
                unset($engines, $supportedEngines);
            } catch (Exception $e) {
                $this->_log($e);
                $data[] = ['MySQL Supported Engines', 'n/a'];
            }
            $count++;

            // MySQL Databases amount
            try {
                if (!$this->_readConnection) {
                    throw new Exception('Cant\'t connect to DB. Database number can\'t be collected.');
                }

                $databases = $this->_readConnection->fetchAll('SHOW DATABASES');
                $dbNumber = $databases ? sizeof($databases) : 0;
                $data[] = ['MySQL Databases Present', $dbNumber];
                unset($databases);
            } catch (Exception $e) {
                $this->_log($e);
                $data[] = ['MySQL Databases Present', 'n/a'];
            }
            $count++;

            // MySQL Configuration
            $importantConfig = [
                'datadir',
                'default_storage_engine',
                'general_log',
                'general_log_file',
                'innodb_buffer_pool_size',
                'innodb_io_capacity',
                'innodb_log_file_size',
                'innodb_thread_concurrency',
                'innodb_flush_log_at_trx_commit',
                'innodb_open_files',
                'join_buffer_size',
                'key_buffer_size',
                'max_allowed_packet',
                'max_connect_errors',
                'max_connections',
                'max_heap_table_size',
                'query_cache_size',
                'query_cache_limit',
                'read_buffer_size',
                'skip_name_resolve',
                'slow_query_log',
                'slow_query_log_file',
                'sync_binlog',
                'table_open_cache',
                'tmp_table_size',
                'wait_timeout',
                'version',
            ];
            $maxSettingNameLength = 0;
            foreach ($importantConfig as $settingName) {
                $length = strlen($settingName);
                if ($length > $maxSettingNameLength) {
                    $maxSettingNameLength = $length;
                }
            }
            try {
                if (!$this->_readConnection) {
                    throw new Exception('Cant\'t connect to DB. MySQL config settings can\'t be collected.');
                }

                $variables = $this->_readConnection->fetchAssoc('SHOW GLOBAL VARIABLES');
                if ($variables) {
                    $configuration = '';
                    foreach ($variables as $variable) {
                        if (!in_array($variable['Variable_name'], $importantConfig)) {
                            continue;
                        }
                        if (str_ends_with($variable['Variable_name'], 'size')) {
                            $variable['Value'] = $this->_formatBytes($variable['Value'], 3, 'IEC');
                        }
                        $indent = str_repeat(' ', $maxSettingNameLength - strlen($variable['Variable_name']) + 4);
                        $configuration .= $variable['Variable_name'] . $indent . ' => "' . $variable['Value'] . '"' . "\n";
                    }
                    $data[] = ['MySQL Configuration', trim($configuration)];
                } else {
                    $data[] = ['MySQL Configuration', 'n/a'];
                }
                unset($variables);
            } catch (Exception $e) {
                $this->_log($e);
                $data[] = ['MySQL Configuration', 'n/a'];
            }
            $count++;

            // MySQL Plugins
            try {
                if (!$this->_readConnection) {
                    throw new Exception('Cant\'t connect to DB. MySQL plugins list can\'t be retrieved.');
                }

                $plugins = $this->_readConnection->fetchAssoc('SHOW PLUGINS');
                $installedPlugins = '';

                if ($plugins) {
                    foreach ($plugins as $plugin) {
                        $installedPlugins .= ($plugin['Status'] == 'DISABLED' ? '-disabled- ' : '')
                            . $plugin['Name'] . "\n";
                    }
                }
                $data[] = ['MySQL Plugins', trim($installedPlugins)];
                unset($plugins, $installedPlugins);
            } catch (Exception $e) {
                $this->_log($e);
                $data[] = ['MySQL Plugins', 'n/a'];
            }
            $count++;
        }

        // PHP Version
        $data[] = ['PHP Version', PHP_VERSION];
        $count++;

        if (is_array($phpInfo) && !empty($phpInfo)) {
            if (isset($phpInfo['General']['Loaded Configuration File'])) {
                $data[] = ['PHP Loaded Config File', $phpInfo['General']['Loaded Configuration File']];
                $count++;
            }
            if (isset($phpInfo['General']['Additional .ini files parsed'])) {
                $data[] = ['PHP Additional .ini files parsed', $phpInfo['General']['Additional .ini files parsed']];
                $count++;
            }
        }

        // PHP Important Config Settings
        $importantConfig = [
            'memory_limit',
            'register_globals',
            'safe_mode',
            'upload_max_filesize',
            'post_max_size',
            'allow_url_fopen',
            'default_charset',
            'error_log',
            'error_reporting',
            'extension_dir',
            'file_uploads',
            'upload_tmp_dir',
            'log_errors',
            'magic_quotes_gpc',
            'max_execution_time',
            'max_file_uploads',
            'max_input_time',
            'max_input_vars',
        ];
        $maxSettingNameLength = 0;
        foreach ($importantConfig as $settingName) {
            $length = strlen($settingName);
            if ($length > $maxSettingNameLength) {
                $maxSettingNameLength = $length;
            }
        }
        if (is_array($phpInfo) && !empty($phpInfo)) {
            $coreEntry = $phpInfo['Core'] ?? $phpInfo['PHP Core'] ?? null;
            if ($coreEntry !== null) {
                $configuration = '';
                foreach ($coreEntry as $key => $info) {
                    if (in_array($key, $importantConfig)) {
                        $indent = str_repeat(' ', $maxSettingNameLength - strlen($key) + 4);
                        $configuration .= $key . $indent . ' => Local = "' . $info['local']
                            . '", Master = "' . $info['master'] . '"' . "\n";
                    }
                }
                $data[] = ['PHP Configuration', trim($configuration)];
                $count++;
            }
        } else {
            $iniValues = ini_get_all();
            if (!empty($iniValues)) {
                $configuration = '';
                foreach ($iniValues as $key => $info) {
                    if (in_array($key, $importantConfig)) {
                        $configuration .= $key . ' => Local = "' . $info['local_value']
                            . '", Master = "' . $info['global_value'] . '"' . "\n";
                    }
                }
                $data[] = ['PHP Configuration', $configuration];
                $count++;
            }
        }

        try {
            /**
             * PHP Loaded Modules
             */
            $defaultPhpInfoCategories = [
                'General',
                'apache2handler',
                'Apache Environment',
                'PHP Core',
                'Core',
                'HTTP Headers Information',
                'Environment',
                'PHP Variables',
            ];
            if (is_array($phpInfo) && !empty($phpInfo)) {
                $modulesInfo = '';
                foreach ($phpInfo as $module => $info) {
                    if (!in_array($module, $defaultPhpInfoCategories)) {
                        // Collect additional information for required modules by Magento
                        switch ($module) {
                            case 'curl':
                                if (isset($info['cURL Information'])) {
                                    $module .= ' [' . $info['cURL Information'] . ']';
                                }
                                break;
                            case 'dom':
                                if (isset($info['libxml Version'])) {
                                    $module .= ' [' . $info['libxml Version'] . ']';
                                }
                                break;
                            case 'gd':
                                if (isset($info['GD Version'])) {
                                    $module .= ' [' . $info['GD Version'] . ']';
                                }
                                break;
                            case 'iconv':
                                if (isset($info['iconv library version'])) {
                                    $module .= ' [' . $info['iconv library version'] . ']';
                                }
                                break;
                            case 'mcrypt':
                                if (isset($info['Version'])) {
                                    $module .= ' [' . $info['Version'] . ']';
                                }
                                break;
                            case 'pdo_mysql':
                                if (isset($info['Client API version'])) {
                                    $module .= ' [' . $info['Client API version'] . ']';
                                } elseif (isset($info['PDO Driver for MySQL, client library version'])) {
                                    $module .= ' [' . $info['PDO Driver for MySQL, client library version'] . ']';
                                }
                                break;
                            case 'SimpleXML':
                                if (isset($info['Revision'])) {
                                    $module .= ' [' . $info['Revision'] . ']';
                                }
                                break;
                            case 'soap':
                            case 'hash':
                            default:
                                $module .= phpversion($module) ? ' [' . phpversion($module) . ']' : '';
                                break;
                        }
                        $modulesInfo .= $module . "\n";
                    }
                }
                $data[] = ['PHP Loaded Modules', trim($modulesInfo)];
                $count++;
            } else {
                $modules = get_loaded_extensions();
                if (!empty($modules)) {
                    $modules = array_map(strtolower(...), $modules);
                    sort($modules);
                    $modulesInfo = '';
                    foreach ($modules as $module) {
                        $modulesInfo .= $module . (phpversion($module) ? ' [' . phpversion($module) . ']' : '') . "\n";
                    }
                    $data[] = ['PHP Loaded Modules', trim($modulesInfo)];
                    $count++;
                }
            }
        } catch (Exception $e) {
            $this->_log($e);
            $data[] = ['PHP Loaded Modules', 'n/a'];
        }

        $systemReport = [];
        $systemReport['Environment Information'] = [
            'header' => ['Parameter', 'Value'],
            'data' => $data,
            'count' => $count,
        ];

        return $systemReport;
    }

    /**
     * Generate MySQL status information.
     * Additionally generate MySQL status after 10 seconds delay to see the difference.
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateMysqlStatusData(): array
    {
        if (!$this->_isMysqlDatabase()) {
            return [
                'MySQL Status' => [
                    'header' => ['Variable', 'Value', 'Value after 10 sec'],
                    'data' => [],
                ],
            ];
        }

        // MySQL Status
        $data = [];
        $importantConfig = [
            'Aborted_clients',
            'Aborted_connects',
            'Com_select',
            'Connections',
            'Created_tmp_disk_tables',
            'Created_tmp_files',
            'Created_tmp_tables',
            'Handler_read_rnd_next',
            'Innodb_buffer_pool_read_requests',
            'Innodb_buffer_pool_write_requests',
            'Innodb_log_waits',
            'Innodb_log_write_requests',
            'Innodb_log_writes',
            'Open_files',
            'Open_streams',
            'Open_table_definitions',
            'Open_tables',
            'Opened_files',
            'Opened_table_definitions',
            'Opened_tables',
            'Qcache_lowmem_prunes',
            'Select_full_join',
            'Select_full_range_join',
            'Select_range',
            'Select_range_check',
            'Select_scan',
            'Slow_queries',
            'Slave_running',
            'Sort_range',
            'Sort_rows',
            'Sort_scan',
            'Table_locks_immediate',
            'Table_locks_waited',
            'Threads_cached',
            'Threads_connected',
            'Threads_created',
            'Threads_running',
        ];
        try {
            if (!$this->_readConnection) {
                throw new Exception('Cant\'t connect to DB. MySQL Status data can\'t be collected.');
            }

            $variables = $this->_readConnection->fetchPairs('SHOW GLOBAL STATUS');
            $this->_log(null, '10 seconds wait time to collect MySQL status data:');
            for ($i = 1; $i <= 10; $i++) {
                $this->_log(null, $i . '...');
                sleep(1);
            }
            $variablesAfter10Sec = $this->_readConnection->fetchPairs('SHOW GLOBAL STATUS');
            if ($variables && $variablesAfter10Sec) {
                foreach ($variables as $name => $value) {
                    if (!in_array($name, $importantConfig)) {
                        continue;
                    }
                    $valueAfter10Sec = 'n/a';
                    if (isset($variablesAfter10Sec[$name])) {
                        $difference = '';
                        if (is_numeric($variablesAfter10Sec[$name])) {
                            $difference = $variablesAfter10Sec[$name] - $value;
                            if ($difference != 0) {
                                $difference = ' (diff: ' . ($difference > 0 ? '+' : '') . $difference . ')';
                            } else {
                                $difference = '';
                            }
                        }
                        $valueAfter10Sec = $variablesAfter10Sec[$name] . $difference;
                    }
                    $data[] = [$name, $value, $valueAfter10Sec];
                }
            }
            unset($variables, $variablesAfter10Sec);
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['MySQL Status'] = [
            'header' => ['Variable', 'Value', 'Value after 10 sec'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Convert phpinfo() HTML output into array and output it in serialized format
     *
     * @link http://www.php.net/manual/en/function.phpinfo.php#106862
     *
     * @return array<mixed>
     */
    protected function _collectPHPInfo(): array
    {
        ob_start();
        phpinfo(INFO_ALL);
        $info = [];
        $infoLines = explode("\n", strip_tags((string) ob_get_clean(), '<tr><td><h2>'));

        $category = 'General';
        foreach ($infoLines as $line) {
            if (preg_match('~<h2>(.*)</h2>~', $line, $title)) {
                $category = $title[1];
            }

            if (preg_match('~<tr><td[^>]+>([^<]*)</td><td[^>]+>([^<]*)</td></tr>~', $line, $value)) {
                $info[$category][trim($value[1])] = trim($value[2]);
            } elseif (preg_match(
                '~<tr><td[^>]+>([^<]*)</td><td[^>]+>([^<]*)</td><td[^>]+>([^<]*)</td></tr>~',
                $line,
                $value,
            )
            ) {
                $info[$category][trim($value[1])] = ['local' => $value[2], 'master' => $value[3]];
            }
        }

        return $info;
    }

    /**
     * Generate Cache Status information
     *
     * @return array<mixed>
     */
    protected function _generateCacheStatusData(): array
    {
        $cache = Mage::app()->getCache();
        $invalidated = $cache->getInvalidatedTypes();
        $cacheTypes = $cache->getTypes();
        $data = [];
        foreach ($cacheTypes as $typeName => $type) {
            $typeId = (string) $type->getData('id');
            $data[] = [
                (string) $type->getData('cache_type'),
                isset($invalidated[$typeId])
                    ? 'Invalidated'
                    : ($type->getData('status') ? 'Enabled' : 'Disabled'),
                (string) $typeName,
                (string) $type->getData('tags'),
                (string) $type->getData('description'),
            ];
        }

        $systemReport = [];
        $systemReport['Cache Status'] = [
            'header' => ['Cache', 'Status', 'Type', 'Associated Tags', 'Description'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate Index Status Information
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateIndexStatusData(): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Index status can\'t be retrieved.');
        }

        $indexer = Mage::getSingleton('index/indexer');
        $processModel = Mage::getSingleton('index/process');
        if (!$indexer instanceof Mage_Index_Model_Indexer
            || !$processModel instanceof Mage_Index_Model_Process
        ) {
            throw new Exception('Indexer models are not available.');
        }
        $processStatuses = $processModel->getStatusesOptions();
        $processModes = $processModel->getModesOptions();
        $collection = $indexer->getProcessesCollection();

        $data = [];
        foreach ($collection as $item) {
            try {
                $status = $item->isLocked()
                    ? Mage_Index_Model_Process::STATUS_RUNNING
                    : $item->getStatus();
                $status = $status !== null && isset($processStatuses[$status])
                    ? $processStatuses[$status]
                    : $status;
                $mode = $item->getMode();
                $modeLabel = $mode !== null && isset($processModes[$mode]) ? $processModes[$mode] : (string) $mode;
                $updateRequired = $item->getUnprocessedEventsCollection()->count() > 0 ? 'Yes' : 'No';
                $processIndexer = $item->getIndexer();
                $name = $processIndexer ? $processIndexer->getName() : '';
                if ($name === '') {
                    $name = (string) $item->getIndexerCode();
                }

                $data[] = [
                    $name,
                    $status,
                    $updateRequired,
                    $item->getEndedAt() ?: 'Never',
                    $modeLabel,
                    $processIndexer && $processIndexer->isVisible() ? 'Yes' : 'No',
                    $processIndexer ? $processIndexer->getDescription() : '',
                ];
            } catch (Throwable $e) {
                $this->_log($e);
            }
        }

        $systemReport = [];
        $systemReport['Index Status'] = [
            'header' => ['Index', 'Status', 'Update Required', 'Updated At', 'Mode', 'Is Visible', 'Description'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate Compiler Status Information
     *
     * @return array<mixed>
     */
    protected function _generateCompilerStatusData(): array
    {
        $systemReport = $data = [];
        $enabled = $this->_isCompilerEnabled();
        $state = 'Not Compiled';
        $collected = 0;
        $compiled = 0;
        $compilerClass = 'Mage_Compiler_Model_Process';
        if ($enabled && class_exists($compilerClass)) {
            $compiler = new $compilerClass();
            if (method_exists($compiler, 'getCollectedFilesCount')) {
                $collected = (int) $compiler->getCollectedFilesCount();
                $state = $collected > 0 ? 'Compiled' : 'Not Compiled';
            }
            if (method_exists($compiler, 'getCompiledFilesCount')) {
                $compiled = (int) $compiler->getCompiledFilesCount();
            }
        }
        $data[] = [
            $enabled ? 'Enabled' : 'Disabled',
            $state,
            $collected,
            $compiled,
        ];

        $systemReport['Compiler Status'] = [
            'header' => ['Status', 'State', 'Files Count', 'Scopes Count'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Determine if compiler configured as Enabled
     */
    protected function _isCompilerEnabled(): bool
    {
        try {
            $compilerConfig = $this->_getRootPath() . 'includes' . DIRECTORY_SEPARATOR . 'config.php';
            if (file_exists($compilerConfig)) {
                include_once $compilerConfig;
            }
        } catch (Exception $e) {
            $this->_log($e);
        }
        return defined('COMPILER_INCLUDE_PATH');
    }

    /**
     * Generate Cron Schedules List
     * Can be filtered by cron job code, status and ID
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCronSchedulesData(): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Cron schedule status can\'t be retrieved.');
        }
        $data = $cronSchedules = [];
        $collection = null;
        try {
            /** @var Mage_Cron_Model_Resource_Schedule_Collection $collection */
            $collection = Mage::getModel('cron/schedule')->getCollection();
            $collection->addFieldToFilter('status', Mage_Cron_Model_Schedule::STATUS_ERROR);
        } catch (Exception $e) {
            $this->_log($e);
        }
        if ($collection) {
            $cronSchedules = $collection->load();
        }
        /** @var Mage_Cron_Model_Schedule $schedule */
        foreach ($cronSchedules as $schedule) {
            try {
                $data[] = [
                    $schedule->getId(),
                    $schedule->getJobCode(),
                    $schedule->getStatus(),
                    $schedule->getCreatedAt(),
                    $schedule->getScheduledAt(),
                    $schedule->getExecutedAt(),
                    $schedule->getFinishedAt(),
                ];
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        $systemReport = [];
        $systemReport['Cron Schedules List'] = [
            'header' => [
                'Schedule Id', 'Job Code', 'Status', 'Created At', 'Scheduled At', 'Executed At', 'Finished At',
            ],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate Cron Status Information
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCronStatusData(): array
    {
        $systemReport = [];
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Cron schedule status can\'t be retrieved.');
        }
        // Cron status by status code
        $data = [];
        try {
            $info = $this->_readConnection->fetchAll("
                SELECT COUNT( * ) AS `cnt` , `status`
                FROM `{$this->_getTableName('cron/schedule')}`
                GROUP BY `status`
                ORDER BY `status`
            ");

            if ($info) {
                foreach ($info as $_data) {
                    $data[] = [$_data['status'], $_data['cnt']];
                }
            }

            $systemReport['Cron Schedules by status code'] = [
                'header' => [
                    'Status Code', 'Count',
                ],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        // Cron status by job code
        $data = [];
        try {
            $info = $this->_readConnection->fetchAll("
                SELECT COUNT( * ) AS `cnt` , `job_code`
                FROM `{$this->_getTableName('cron/schedule')}`
                GROUP BY `job_code`
                ORDER BY `job_code`
            ");

            if ($info) {
                foreach ($info as $_data) {
                    $data[] = [$_data['job_code'], $_data['cnt']];
                }
            }

            $systemReport['Cron Schedules by job code'] = [
                'header' => [
                    'Job Code', 'Count',
                ],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }
    /**
     * Generate the most frequent error per each cron job code
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCronErrorsData(): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Cron schedule status can\'t be retrieved.');
        }
        $collection = null;
        $cronSchedules = [];
        try {
            /** @var Mage_Cron_Model_Resource_Schedule_Collection $collection */
            $collection = Mage::getModel('cron/schedule')->getCollection();
            $collection->addFieldToFilter('status', Mage_Cron_Model_Schedule::STATUS_ERROR);
        } catch (Exception $e) {
            $this->_log($e);
        }
        if ($collection) {
            $cronSchedules = $collection->load();
        }

        $jobs = $data = [];
        /** @var Mage_Cron_Model_Schedule $schedule */
        foreach ($cronSchedules as $schedule) {
            try {
                $messages = (string) $schedule->getMessages();
                $jobData = [
                    $schedule->getId(),
                    $schedule->getJobCode(),
                    $messages,
                    1,
                    $schedule->getCreatedAt(),
                    $schedule->getScheduledAt(),
                    $schedule->getExecutedAt(),
                    $schedule->getFinishedAt(),
                ];
                // Calculate error message occurrence rate
                if (preg_match('~^exception (.+)$~im', $messages, $matches)) {
                    $exceptionMessage = $matches[1];
                    if (empty($jobs[$schedule->getJobCode()][$exceptionMessage])) {
                        $jobs[$schedule->getJobCode()][$exceptionMessage]['cnt'] = 1;
                    } else {
                        $jobs[$schedule->getJobCode()][$exceptionMessage]['cnt']++;
                    }
                    $jobs[$schedule->getJobCode()][$exceptionMessage]['data'] = $jobData;
                } else {
                    $data[] = $jobData;
                }
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        foreach ($jobs as $messages) {
            $counts = [];
            foreach ($messages as $messageData) {
                $counts[] = $messageData['cnt'];
            }
            array_multisort($counts, SORT_DESC, $messages);
            $topMessage = current($messages);
            $topMessage['data'][3] = $topMessage['cnt'];
            $data[] = $topMessage['data'];
        }

        $systemReport = [];
        $systemReport['Errors in Cron Schedules Queue'] = [
            'header' => [
                'Schedule Id', 'Job Code', 'Error', 'Count', 'Created At', 'Scheduled At', 'Executed At', 'Finished At',
            ],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate all cron jobs information
     *
     * @return array<mixed>
     */
    protected function _generateAllCronJobsData(): array
    {
        $systemReport = [];
        $systemReport['All Global Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('global'),
        ];

        $systemReport['All Configurable Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('configurable'),
        ];

        return $systemReport;
    }

    /**
     * Generate core cron jobs information
     *
     * @return array<mixed>
     */
    protected function _generateCoreCronJobsData(): array
    {
        $systemReport = [];
        $systemReport['Core Global Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('global', 'core'),
        ];

        $systemReport['Core Configurable Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('configurable', 'core'),
        ];

        return $systemReport;
    }

    /**
     * Generate enterprise cron jobs information
     *
     * @return array<mixed>
     */
    protected function _generateEnterpriseCronJobsData(): array
    {
        $systemReport = [];
        $systemReport['Enterprise Global Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('global', 'enterprise'),
        ];

        $systemReport['Enterprise Configurable Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('configurable', 'enterprise'),
        ];

        return $systemReport;
    }

    /**
     * Generate custom cron jobs information
     *
     * @return array<mixed>
     */
    protected function _generateCustomCronJobsData(): array
    {
        $systemReport = [];
        $systemReport['Custom Global Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('global', 'custom'),
        ];

        $systemReport['Custom Configurable Cron Jobs'] = [
            'header' => ['Job Code', 'Cron Expression', 'Run Class', 'Run Method'],
            'data' => $this->_getCronJobs('configurable', 'custom'),
        ];

        return $systemReport;
    }

    /**
     * Collect Cron Jobs by specified scope and type
     *
     * @return array<mixed>
     */
    protected function _getCronJobs(string $scope, string $type = 'all'): array
    {
        $scope = in_array($scope, ['configurable', 'global'], true) ? $scope : 'global';
        $type = in_array($type, ['all', 'core', 'enterprise', 'custom'], true) ? $type : 'all';
        /** @var array<string, array<int, string>> $jobsData */
        $jobsData = [];
        $coreNamespaces = ['Mage', 'Zend', 'Maho'];

        $matchesType = function (string $runClass) use ($type, $coreNamespaces): bool {
            $nameSpace = str_contains($runClass, '_') ? substr($runClass, 0, strpos($runClass, '_')) : $runClass;
            $_className = str_replace($nameSpace . '_', '', $runClass);
            $moduleName = $nameSpace . '_' . (
                str_contains($_className, '_') ? substr($_className, 0, strpos($_className, '_')) : $_className
            );
            return !(($type === 'core' && !in_array($nameSpace, $coreNamespaces, true)
                    && !in_array($moduleName, $this->_additionalCoreModules['community'], true))
                || ($type === 'custom' && (in_array($nameSpace, $coreNamespaces, true)
                    || $nameSpace === 'Enterprise'
                    || in_array($moduleName, $this->_additionalCoreModules['community'], true)))
                || ($type === 'enterprise' && $nameSpace !== 'Enterprise'));
        };

        $jobs = Mage::getConfig()->getNode(($scope === 'configurable' ? 'default/' : '') . 'crontab/jobs');
        if ($jobs instanceof Mage_Core_Model_Config_Element) {
            foreach ($jobs->children() as $jobCode => $jobConfig) {
                $runClass = $runMethod = $cronExpr = 'n/a';
                if ($jobConfig) {
                    if ($jobConfig->run && $jobConfig->run->model) {
                        $modelName = (string) $jobConfig->run->model;
                        if (preg_match(Mage_Cron_Model_Observer::REGEX_RUN_MODEL, $modelName, $run)) {
                            $runClass = Mage::app()->getConfig()->getModelClassName($run[1]);
                            $runMethod = $run[2];
                        }
                    }

                    if ($jobConfig->schedule && $jobConfig->schedule->config_path) {
                        $cronExpr = (string) Mage::getStoreConfig((string) $jobConfig->schedule->config_path);
                    }
                    if ($cronExpr === 'n/a' && $jobConfig->schedule && $jobConfig->schedule->cron_expr) {
                        $cronExpr = (string) $jobConfig->schedule->cron_expr;
                    }
                    if (!$cronExpr) {
                        $cronExpr = 'n/a';
                    }
                }

                if ($runClass !== 'n/a' && !$matchesType($runClass)) {
                    continue;
                }

                $classPath = $this->_getClassPath($runClass, $this->_getModuleCodePoolByClassName($runClass));
                $jobsData[(string) $jobCode] = [
                    (string) $jobCode,
                    (string) $cronExpr,
                    $runClass . "\n" . '{' . $classPath . '}',
                    $runMethod,
                ];
            }
        }

        $compiledJobs = Maho::getCompiledAttributes()['crontab'] ?? [];
        foreach ($compiledJobs as $jobCode => $jobConfig) {
            if (!is_array($jobConfig)) {
                continue;
            }
            $configPath = (string) ($jobConfig['config_path'] ?? '');
            $schedule = $jobConfig['schedule'] ?? null;
            if ($scope === 'configurable') {
                if ($configPath === '') {
                    continue;
                }
                $cronExpr = (string) (Mage::getStoreConfig($configPath) ?? '');
            } else {
                if ($configPath !== '' || !is_string($schedule) || $schedule === '') {
                    continue;
                }
                $cronExpr = $schedule;
            }
            if ($cronExpr === '') {
                $cronExpr = 'n/a';
            }
            $alias = (string) ($jobConfig['alias'] ?? '');
            $runMethod = (string) ($jobConfig['method'] ?? '');
            $runClass = $alias !== '' ? Mage::app()->getConfig()->getModelClassName($alias) : '';
            if ($runClass === '' || $runMethod === '' || !$matchesType($runClass)) {
                continue;
            }
            $classPath = $this->_getClassPath($runClass, $this->_getModuleCodePoolByClassName($runClass));
            $jobCode = (string) $jobCode;
            $jobsData[$jobCode] = [
                $jobCode,
                $cronExpr,
                $runClass . "\n" . '{' . $classPath . '}',
                $runMethod,
            ];
        }

        ksort($jobsData);
        $result = [];
        foreach ($jobsData as $job) {
            $result[] = $job;
        }

        return $result;
    }

    /**
     * Generate category duplicates by URL key
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generateCategoryDuplicates(array $arguments = []): array
    {
        $systemReport = [];

        $systemReport['Duplicate Categories By URL Key'] = [
            'header' => ['ID', 'URL key', 'Name', 'Store'],
            'data' => $this->_getDuplicateUrlKeys('category'),
        ];

        return $systemReport;
    }

    /**
     * Generate corrupted categories data
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generateCorruptedCategoriesData(array $arguments = []): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Corrupted categories data can\'t be retrieved.');
        }
        $connection = $this->_readConnection;
        $data = $systemReport = [];

        try {
            $expected = $connection->fetchAll(
                "SELECT c.entity_id,
                        COUNT(c2.children_count) as `children_count`,
                        (LENGTH(c.path) - LENGTH(REPLACE(c.path,'/',''))) as `level`
                FROM `{$this->_getTableName('catalog/category')}` c
                LEFT JOIN `{$this->_getTableName('catalog/category')}` c2 ON c2.path like CONCAT(c.path,'/%')
                GROUP BY c.path",
            );
            $_expected = $_actual = [];
            foreach ($expected as $row) {
                $_expected[$row['entity_id']] = [
                    'children_count' => $row['children_count'],
                    'level' => $row['level'],
                ];
            }
            $actual = $connection->fetchAll(
                "SELECT `entity_id`, `children_count`, `level`
                FROM `{$this->_getTableName('catalog/category')}`",
            );
            foreach ($actual as $row) {
                $_actual[$row['entity_id']] = [
                    'children_count' => $row['children_count'],
                    'level' => $row['level'],
                ];
            }
            foreach ($_actual as $entityId => $_data) {
                $actualChildrenCount = $_data['children_count'];
                $actualLevel = $_data['level'];
                if (!array_key_exists($entityId, $_expected)) {
                    $data[] = [$entityId, 'n/a', $actualChildrenCount, 'n/a', $actualLevel];
                    continue;
                }
                $expectedChildrenCount = $_expected[$entityId]['children_count'];
                $expectedLevel = $_expected[$entityId]['level'];
                if ($actualChildrenCount == $expectedChildrenCount && $actualLevel == $expectedLevel) {
                    continue;
                }

                $difference = $actualChildrenCount - $expectedChildrenCount;
                if ($difference != 0) {
                    $difference = ' (diff: ' . ($difference > 0 ? '+' : '') . $difference . ')';
                } else {
                    $difference = '';
                }
                $actualChildrenCount .= $difference;

                $difference = $actualLevel - $expectedLevel;
                if ($difference != 0) {
                    $difference = ' (diff: ' . ($difference > 0 ? '+' : '') . $difference . ')';
                } else {
                    $difference = '';
                }
                $actualLevel .= $difference;

                $data[] = [
                    $entityId,
                    $expectedChildrenCount,
                    $actualChildrenCount,
                    $expectedLevel,
                    $actualLevel,
                ];
            }

            $systemReport['Corrupted Categories Data'] = [
                'header' => [
                    'ID',
                    'Expected Children Count',
                    'Actual Children Count',
                    'Expected Level',
                    'Actual Level',
                ],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Generate product duplicates by sku and URL key
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generateProductDuplicates(array $arguments = []): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Product duplicates data can\'t be retrieved.');
        }
        $connection = $this->_readConnection;
        $data = $systemReport = [];

        $systemReport['Duplicate Products By URL Key'] = [
            'header' => ['ID', 'URL key', 'Name', 'Store'],
            'data' => $this->_getDuplicateUrlKeys('product'),
        ];

        try {
            $entityTypeCode = Mage_Catalog_Model_Product::ENTITY;
            $entityTypeId = (int) Mage::getSingleton('eav/config')->getEntityType($entityTypeCode)->getId();

            $entityTable  = $this->_getTableName('catalog/product');
            $varCharTable  = $this->_getTableName(['catalog/product', 'varchar']);

            $nameAttributeId = (int) $connection->fetchOne(
                "SELECT `attribute_id`
                    FROM `{$this->_getTableName('eav/attribute')}`
                    WHERE `attribute_code` = 'name' AND `entity_type_id` = {$entityTypeId}",
            );

            $info = $connection->fetchAll(
                "SELECT COUNT(1) AS `cnt`, `sku`
                FROM `{$entityTable}`
                GROUP BY `sku` HAVING `cnt` > 1 ORDER BY `cnt` DESC, `entity_id`",
            );
            foreach ($info as $row) {
                $entities = $connection->fetchAll(
                    "SELECT `e`.`entity_id`, `n`.`value` as `name`, `e`.`sku`
                        FROM `{$entityTable}` e
                        LEFT JOIN `{$varCharTable}` n
                            ON `e`.`entity_id` = `n`.`entity_id` AND `n`.attribute_id = {$nameAttributeId}
                        WHERE " . $connection->quoteInto('`e`.`sku` = ?', $row['sku']),
                );
                foreach ($entities as $entity) {
                    $data[] = [
                        $entity['entity_id'],
                        $row['sku'],
                        $entity['name'],
                    ];
                }
            }

            $systemReport['Duplicate Products By SKU'] = [
                'header' => ['ID', 'SKU', 'Name',],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Generate order duplicates by Increment ID
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generateOrderDuplicates(array $arguments = []): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Order duplicates data can\'t be retrieved.');
        }
        $connection = $this->_readConnection;
        $data = $systemReport = [];

        try {
            $entityTable  = $this->_getTableName('sales/order');

            $info = $connection->fetchAll(
                "SELECT COUNT(1) AS `cnt`, `increment_id`
                FROM `{$entityTable}`
                GROUP BY `increment_id` HAVING `cnt` > 1 ORDER BY `cnt` DESC, `entity_id`",
            );
            foreach ($info as $row) {
                $entities = $connection->fetchAll(
                    "SELECT `e`.`entity_id`, `e`.`store_id` , `e`.`customer_id`, `e`.`increment_id`, `e`.`created_at`,
                            `s`.`name` as `store_name`
                    FROM `{$entityTable}` e
                    LEFT JOIN `{$this->_getTableName('core/store')}` s USING(store_id)
                    WHERE " . $connection->quoteInto('`e`.`increment_id` = ?', $row['increment_id']),
                );

                foreach ($entities as $entity) {
                    $data[] = [
                        $entity['entity_id'],
                        $row['increment_id'],
                        $entity['store_name'] . ' {ID:' . $entity['store_id'] . '}',
                        $entity['created_at'],
                        $entity['customer_id'],
                    ];
                }
            }

            $systemReport['Duplicate Orders By Increment ID'] = [
                'header' => ['ID', 'Increment ID', 'Store', 'Created At', 'Customer ID'],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Generate user duplicates by email
     *
     * @param array<mixed> $arguments
     *
     * @throws Exception
     * @return array<mixed>
     */
    protected function _generateUserDuplicates(array $arguments = []): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. User duplicates data can\'t be retrieved.');
        }
        $connection = $this->_readConnection;
        $data = $systemReport = [];

        try {
            $entityTable  = $this->_getTableName('customer/entity');

            $info = $connection->fetchAll(
                "SELECT COUNT(1) AS `cnt`, `email`
                FROM `{$entityTable}`
                GROUP BY `email` HAVING `cnt` > 1 ORDER BY `cnt` DESC, `entity_id`",
            );
            foreach ($info as $row) {
                $entities = $connection->fetchAll(
                    "SELECT `e`.`entity_id`, `e`.`email`, `e`.`website_id`, `e`.`created_at`,
                            `w`.`name` as `website_name`
                    FROM `{$entityTable}` e
                    LEFT JOIN `{$this->_getTableName('core/website')}` w USING(website_id)
                    WHERE " . $connection->quoteInto('`e`.`email` = ?', $row['email']),
                );

                foreach ($entities as $entity) {
                    $data[] = [
                        $entity['entity_id'],
                        $row['email'],
                        $entity['website_name'] . ' {ID:' . $entity['website_id'] . '}',
                        $entity['created_at'],
                    ];
                }
            }

            $systemReport['Duplicate Users By Email'] = [
                'header' => ['ID', 'Email', 'Website', 'Created At'],
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Collect duplicate URL keys for specified entity type
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    protected function _getDuplicateUrlKeys(string $entityType): array
    {
        if (!$this->_readConnection) {
            throw new Exception('Cant\'t connect to DB. Duplicate URL keys data can\'t be retrieved.');
        }
        $connection = $this->_readConnection;
        $data = [];

        switch ($entityType) {
            case 'product':
                $entityTypeCode = Mage_Catalog_Model_Product::ENTITY;
                $table = 'catalog/product';
                break;
            case 'category':
                $entityTypeCode = Mage_Catalog_Model_Category::ENTITY;
                $table = 'catalog/category';
                break;
            default:
                throw new Exception('Unsupported entity type: "' . (string) $entityType . '"');
        }

        try {
            $entityTypeId = (int) Mage::getSingleton('eav/config')->getEntityType($entityTypeCode)->getId();
            $nameAttributeId = (int) $connection->fetchOne(
                "SELECT `attribute_id`
                FROM `{$this->_getTableName('eav/attribute')}`
                WHERE `attribute_code` = 'name' AND `entity_type_id` = {$entityTypeId}",
            );
            $urlKeyAttributeId = (int) $connection->fetchOne(
                "SELECT `attribute_id`
                FROM `{$this->_getTableName('eav/attribute')}`
                WHERE `attribute_code` = 'url_key' AND `entity_type_id` = {$entityTypeId}",
            );

            $urlKeyTable = $varCharTable = $this->_getTableName([$table, 'varchar']);
            if ($this->_isEnterpriseUrlRewriteEnabled()) {
                $urlKeyTable  = $this->_getTableName([$table, 'url_key']);
            }

            $info = $connection->fetchAll(
                "SELECT COUNT(1) AS `cnt`, `value`
                FROM `{$urlKeyTable}`
                WHERE `attribute_id` = {$urlKeyAttributeId}
                GROUP BY `value` HAVING `cnt` > 1 ORDER BY `cnt` DESC, `entity_id`",
            );
            foreach ($info as $row) {
                $entities = $connection->fetchAll(
                    "SELECT `u`.`entity_id`, `n`.`value` as `name`, `u`.`store_id`, `s`.`name` as `store_name`
                    FROM `{$urlKeyTable}` u
                    LEFT JOIN `{$this->_getTableName('core/store')}` s ON `u`.`store_id` = `s`.`store_id`
                    LEFT JOIN `{$varCharTable}` n
                        ON `u`.`entity_id` = `n`.`entity_id` AND
                           `u`.`store_id` = `n`.`store_id` AND
                           `n`.attribute_id = {$nameAttributeId}
                    WHERE `u`.`attribute_id` = {$urlKeyAttributeId}
                        AND " . $connection->quoteInto('`u`.`value` = ?', $row['value']),
                );
                foreach ($entities as $entity) {
                    $data[] = [
                        $entity['entity_id'],
                        $row['value'],
                        $entity['name'],
                        $entity['store_name'] . ' {ID:' . $entity['store_id'] . '}',
                    ];
                }
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $data;
    }

    /**
     * Generate websites tree
     * Collect detailed and most useful information about all websites, stores and store views
     *
     * @return array<mixed>
     */
    protected function _generateWebsitesTreeData(): array
    {
        $data = [];

        try {
            $websites = Mage::app()->getWebsites();
            $categories = $this->_getRootCategories();

            /** @var Mage_Core_Model_Website $website */
            foreach ($websites as $websiteId => $website) {
                $name = $website->getName() . ($website->getIsDefault() ? ' [*] ' : '');
                $data[] = [
                    $websiteId,
                    $name,
                    $website->getCode(),
                    'website',
                    '',
                ];
                $defaultStoreId = $website->getDefaultGroupId();
                $stores = $website->getGroups() ?? [];
                /** @var Mage_Core_Model_Store_Group $store */
                foreach ($stores as $storeId => $store) {
                    $name = '    ' . $store->getName() . ($defaultStoreId == $storeId ? ' [*]' : '');
                    $data[] = [
                        $storeId,
                        $name,
                        '',
                        'store',
                        $categories[$store->getRootCategoryId()] ?? 'n/a',
                    ];
                    $defaultStoreViewId = $store->getDefaultStoreId();
                    $storeViews = $store->getStores() ?? [];
                    /** @var Mage_Core_Model_Store $storeView */
                    foreach ($storeViews as $storeViewId => $storeView) {
                        $name = '        '
                            . (!$storeView->getIsActive() ? '-disabled- ' : '')
                            . $storeView->getName()
                            . ($defaultStoreViewId == $storeViewId ? ' [*]' : '');
                        $data[] = [
                            $storeId,
                            $name,
                            $storeView->getCode(),
                            'store view',
                            '',
                        ];
                    }
                }
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Websites Tree'] = [
            'header' => ['ID', 'Name', 'Code', 'Type', 'Root Category'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate websites list with default store and default store view
     *
     * @return array<mixed>
     */
    protected function _generateWebsitesData(): array
    {
        $data = [];

        try {
            $websites = Mage::app()->getWebsites();
            /** @var Mage_Core_Model_Website $website */
            foreach ($websites as $id => $website) {
                $defaultStore = $website->getDefaultGroup();
                $defaultStoreView = $website->getDefaultStore();
                $data[] = [
                    $id,
                    $website->getName(),
                    $website->getCode(),
                    $website->getIsDefault() ? 'Yes' : 'No',
                    $defaultStore
                        ? $defaultStore->getName() . ' {ID:' . $defaultStore->getId() . '}'
                        : 'n/a',
                    $defaultStoreView
                        ? $defaultStoreView->getName() . ' {ID:' . $defaultStoreView->getId() . '}'
                        : 'n/a',
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Websites List'] = [
            'header' => ['ID', 'Name', 'Code', 'Is Default', 'Default Store', 'Default Store View'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate stores list with root category and default store view
     *
     * @return array<mixed>
     */
    protected function _generateStoresData(): array
    {
        $data = [];

        try {
            $stores = Mage::app()->getGroups();
            $categories = $this->_getRootCategories();

            /** @var Mage_Core_Model_Store_Group $store */
            foreach ($stores as $id => $store) {
                $defaultStoreView = $store->getDefaultStore();
                $data[] = [
                    $id,
                    $store->getName(),
                    (
                        $categories[$store->getRootCategoryId()] ?? 'n/a'
                    )
                    . ' {ID:' . $store->getRootCategoryId() . '}',
                    $defaultStoreView
                        ? $defaultStoreView->getName() . ' {ID:' . $defaultStoreView->getId() . '}'
                        : 'n/a',
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Stores List'] = [
            'header' => ['ID', 'Name', 'Root Category', 'Default Store View'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Collect store root categories
     *
     * @return array<mixed>
     */
    protected function _getRootCategories(): array
    {
        /** @var Mage_Catalog_Model_Resource_Category_Collection $categoryCollection */
        $categoryCollection = Mage::getResourceModel('catalog/category_collection');
        $categoryCollection->addAttributeToSelect('name')
            ->addFieldToFilter('path', ['neq' => '1'])
            ->addFieldToFilter('level', ['lteq' => '1'])
            ->load();

        $categories = [];
        foreach ($categoryCollection as $category) {
            if (!$category instanceof Mage_Catalog_Model_Category) {
                continue;
            }
            $categories[$category->getId()] = (string) $category->getData('name');
        }

        return $categories;
    }

    /**
     * Generate store views list with sore
     *
     * @return array<mixed>
     */
    protected function _generateStoreViewsData(): array
    {
        $data = [];

        try {
            $storeViews = Mage::app()->getStores();
            /** @var Mage_Core_Model_Store $storeView */
            foreach ($storeViews as $id => $storeView) {
                $defaultStore = $storeView->getGroup();
                $data[] = [
                    $id,
                    $storeView->getName(),
                    $storeView->getCode(),
                    $storeView->getIsActive() ? 'Yes' : 'No',
                    $defaultStore
                        ? $defaultStore->getName() . ' {ID:' . $defaultStore->getId() . '}'
                        : 'n/a',
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Store Views List'] = [
            'header' => ['ID', 'Name', 'Code', 'Enabled', 'Store'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate design themes config data
     *
     * @return array<mixed>
     */
    protected function _generateDesignThemeConfigData(): array
    {
        $configPaths = [
            // text, STORE VIEW
            ['path' => 'design/package/name', 'name' => 'Current Package Name'],
            // text, STORE VIEW
            ['path' => 'design/theme/default', 'name' => 'Default Theme'],
            // text, STORE VIEW
            ['path' => 'design/theme/locale', 'name' => 'Translations Theme'],
            // text, STORE VIEW
            ['path' => 'design/theme/layout', 'name' => 'Layouts Theme'],
            // text, STORE VIEW
            ['path' => 'design/theme/template', 'name' => 'Templates Theme'],
            // text, STORE VIEW
            ['path' => 'design/theme/skin', 'name' => 'Skin (Images / CSS)'],
        ];
        $data = [];
        try {
            $configData = $this->_getConfigValues($configPaths);
            foreach ($configData as $info) {
                $data[] = [
                    $info['name'],
                    $info['value'],
                    $info['scope'],
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        $systemReport = [];
        $systemReport['Design Themes Config'] = [
            'header' => ['Name', 'Value', 'Scope'],
            'data' => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate design themes list
     *
     * @return array<mixed>
     */
    protected function _generateDesignThemeListData(): array
    {
        $systemReport = [];
        try {
            $reports = $this->_getDesignList();
            foreach ($reports as $reportName => $data) {
                $reportName = ucwords($reportName);
                $systemReport[$reportName . ' Themes List'] = [
                    'header' => ['Name', 'Type'],
                    'data' => $data,
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Generate skins list
     *
     * @return array<mixed>
     */
    protected function _generateDesignSkinsListData(): array
    {
        $systemReport = [];
        try {
            $reports = $this->_getDesignList('skin');
            foreach ($reports as $reportName => $data) {
                if (empty($data)) {
                    continue;
                }
                $reportName = ucwords($reportName);
                $systemReport[$reportName . ' Skins List'] = [
                    'header' => ['Name', 'Type'],
                    'data' => $data,
                ];
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $systemReport;
    }

    /**
     * Collect themes or skins list with default mark for frontend area
     *
     * @return array<mixed>
     */
    protected function _getDesignList(string $type = 'design'): array
    {
        $type = $type == 'design' || $type == 'skin' ? $type : 'design';
        $configInfo = ['path' => 'design/package/name'];
        $defaultPackage = Mage::getStoreConfig($configInfo['path'], Mage_Core_Model_App::DISTRO_STORE_ID);
        $defaultPackage = $this->_prepareConfigValue($configInfo, $defaultPackage);

        if ($type == 'design') {
            $configInfo = ['path' => 'design/theme/default'];
        } else {
            $configInfo = ['path' => 'design/theme/skin'];
        }
        $defaultDesign = Mage::getStoreConfig($configInfo['path'], Mage_Core_Model_App::DISTRO_STORE_ID);
        $defaultDesign = $this->_prepareConfigValue($configInfo, $defaultDesign);

        $designDirectory = Mage::getBaseDir($type) . DIRECTORY_SEPARATOR;
        $entries = $this->_getFilesList($designDirectory, 2, self::REPORT_FILE_LIST_DIRS);
        $results = [];
        foreach ($entries as $entry) {
            $entry = substr($entry, strlen($designDirectory));
            if (preg_match('~\..+~', $entry)) {
                continue;
            }
            $parts = explode(DIRECTORY_SEPARATOR, $entry);
            $partsSize = sizeof($parts);
            if ($partsSize == 1) {
                $results[$parts[0]] = [];
            } elseif ($partsSize == 2) {
                $name = $parts[1];
                if ($parts[0] == 'frontend') {
                    $name = $defaultPackage == $name ? $name . ' [*]' : $name;
                }
                $results[$parts[0]][] = [$name, 'package'];
            } elseif ($partsSize == 3) {
                $name = $parts[2];
                if ($parts[0] == 'frontend' && $defaultPackage == $parts[1]) {
                    $name = $defaultDesign == $name ? $name . ' [*]' : $name;
                }
                $results[$parts[0]][] = [
                    '    ' . $name,
                    $type == 'design' ? 'theme' : 'skin',
                ];
            }
        }
        ksort($results);

        return $results;
    }

    /**
     * Generate all entity types list
     *
     * @param array<mixed> $arguments
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateAllEntityTypesData(array $arguments = []): array
    {
        $data = [];
        $entityTypeModel = Mage::getModel('eav/entity_type');
        if (!$entityTypeModel instanceof Mage_Eav_Model_Entity_Type) {
            throw new Exception('Unable to load entity type model.');
        }
        $types = $entityTypeModel->getResourceCollection()->load();
        foreach ($types as $type) {
            if (!$type instanceof Mage_Eav_Model_Entity_Type) {
                continue;
            }
            $entityTable = (string) ($type->getEntityTable() ?? '');
            try {
                if ($entityTable !== '') {
                    $entityTable = $this->_getTableName($entityTable);
                }
            } catch (Exception $e) {
                // Keep the raw table name
            }

            $additionalAttrTable = (string) ($type->getAdditionalAttributeTable() ?? '');
            try {
                if ($additionalAttrTable !== '') {
                    $additionalAttrTable = $this->_getTableName($additionalAttrTable);
                }
            } catch (Exception $e) {
                // Keep the raw table name
            }

            try {
                $data[] = [
                    $type->getId(),
                    $type->getEntityTypeCode(),
                    $this->_generateModelClassValueByModelFactoryName($type->getEntityModel()),
                    $this->_generateModelClassValueByModelFactoryName($type->getAttributeModel()),
                    $this->_generateModelClassValueByModelFactoryName($type->getIncrementModel()),
                    $entityTable,
                    $additionalAttrTable,
                ];
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        $systemReport = [];
        $systemReport['Entity Types'] = [
            'header' => [
                'ID', 'Code', 'Model', 'Attribute Model', 'Increment Model', 'Main Table', 'Additional Attribute Table',
            ],
            'data'   => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate all EAV attributes list
     *
     * @param array<mixed> $arguments
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateAllEavAttributesData(array $arguments = []): array
    {
        $data = $systemReport = [];
        $attributes = $this->_getEavAttributes('all');
        foreach ($attributes as $attrId => $attrData) {
            $data[] = [
                $attrId,
                $attrData['code'] . "\n"
                . '{frontend: ' . $attrData['frontend_type'] . ', backend: ' . $attrData['backend_type'] . '}',
                $attrData['is_user_defined'] ? 'Yes' : 'No',
                $attrData['entity_type_code'] ?: 'n/a',
                $this->_generateModelClassValueByModelFactoryName($attrData['source_model']),
                $this->_generateModelClassValueByModelFactoryName($attrData['backend_model']),
                $this->_generateModelClassValueByModelFactoryName($attrData['frontend_model']),
            ];
        }

        $systemReport['All Eav Attributes'] = [
            'header' => [
                'ID', 'Code', 'User Defined', 'Entity Type Code', 'Source Model', 'Backend Model', 'Frontend Model',
            ],
            'data'   => $data,
        ];

        return $systemReport;
    }

    /**
     * Generate new EAV attributes list
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateNewEavAttributesData(): array
    {
        if (!$this->_isReferenceFileAvailable(self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK)) {
            return $this->_getReferenceUnavailableReport(
                'New Eav Attributes',
                self::REPORT_DB_STRUCTURE_SNAPSHOT_REF_FILE_MASK,
            );
        }
        $systemReport = [];

        $systemReport['New Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('new'),
        ];

        return $systemReport;
    }

    /**
     * Generate user defined EAV attributes list
     *
     * @return array<mixed>
     */
    protected function _generateUserDefinedEavAttributesData(): array
    {
        $systemReport = [];

        $systemReport['User Defined Eav Attributes'] = [
            'header' => ['ID', 'Code', 'Entity Type Code', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('user_defined'),
        ];

        return $systemReport;
    }

    /**
     * Generate category EAV attributes list
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCategoryEavAttributesData(): array
    {
        $systemReport = [];
        $systemReport['Category Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('category'),
        ];

        return $systemReport;
    }

    /**
     * Generate product EAV attributes list
     *
     * @return array<mixed>
     */
    protected function _generateProductEavAttributesData(): array
    {
        $systemReport = [];
        $systemReport['Product Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('product'),
        ];

        return $systemReport;
    }

    /**
     * Generate customer EAV attributes list
     *
     * @return array<mixed>
     * @throws Exception
     */
    protected function _generateCustomerEavAttributesData(): array
    {
        $systemReport = [];
        $systemReport['Customer Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('customer'),
        ];

        return $systemReport;
    }

    /**
     * Generate customer address EAV attributes list
     *
     * @return array<mixed>
     */
    protected function _generateCustomerAddressEavAttributesData(): array
    {
        $systemReport = [];
        $systemReport['Customer Address Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('customer_address'),
        ];

        return $systemReport;
    }

    /**
     * Generate customer EAV attributes list
     *
     * @return array<mixed>
     */
    protected function _generateRmaItemEavAttributesData(): array
    {
        $systemReport = [];
        if (!class_exists('Enterprise_Rma_Model_Item')) {
            return $systemReport;
        }

        $systemReport['Rma Item Eav Attributes'] = [
            'header' => ['ID', 'Code', 'User Defined', 'Source Model', 'Backend Model', 'Frontend Model'],
            'data'   => $this->_prepareAttributesListAsReportData('rma_item'),
        ];

        return $systemReport;
    }

    /**
     * Decorate attributes list data and prepare as report format
     *
     * @return array<mixed>
     */
    protected function _prepareAttributesListAsReportData(string $type): array
    {
        $data = [];
        $attributes = $this->_getEavAttributes($type);
        foreach ($attributes as $attrId => $attrData) {
            $_data = [
                $attrId,
                $attrData['code'] . "\n"
                . '{frontend: ' . $attrData['frontend_type'] . ', backend: ' . $attrData['backend_type'] . '}',
            ];
            if ($type == 'user_defined') {
                $_data[] = $attrData['entity_type_code'] ?: 'n/a';
            } else {
                $_data[] = $attrData['is_user_defined'] ? 'Yes' : 'No';
            }
            $_data[] = $this->_generateModelClassValueByModelFactoryName($attrData['source_model']);
            $_data[] = $this->_generateModelClassValueByModelFactoryName($attrData['backend_model']);
            $_data[] = $this->_generateModelClassValueByModelFactoryName($attrData['frontend_model']);
            $data[]  = $_data;
        }

        return $data;
    }

    /**
     * Get eav attributes list by specified attributes type (group)
     * Available types: all, new, user_defined, rma_item, category, product, customer, customer_address
     *
     * Return format:
     * Array (
     *     attr_id => Array (
     *          'id' => attr_id,
     *          'code' => attr_code,
     *          'entity_type_code' => entity_type_code,
     *          'is_user_defined' => is_user_defined,
     *          'frontend_type' => frontend_type,
     *          'backend_type' => backend_type,
     *          'source_model' => source_model,
     *          'backend_model' => backend_model,
     *          'frontend_model' => frontend_model
     *      )
     * )
     *
     * @return array<mixed>
     */
    protected function _getEavAttributes(string $type = 'all'): array
    {
        $data = [];
        if ($type === 'rma_item' && !class_exists('Enterprise_Rma_Model_Item')) {
            return $data;
        }

        if ($type === 'new') {
            $structure = $this->_getDbStructureData('eav_attributes');

            return array_diff_key($structure['local_data'], $structure['reference_data']);
        }

        $attributeModel = Mage::getModel('eav/entity_attribute');
        if (!$attributeModel instanceof Mage_Eav_Model_Entity_Attribute) {
            return $data;
        }
        /** @var Mage_Eav_Model_Resource_Entity_Attribute_Collection $attributes */
        $attributes = $attributeModel->getResourceCollection()
            ->setOrder('attribute_code', Maho\Data\Collection::SORT_ORDER_ASC);

        switch ($type) {
            case 'user_defined':
                $attributes->addFieldToFilter('is_user_defined', 1);
                break;
            case 'category':
            case 'product':
            case 'rma_item':
            case 'customer':
            case 'customer_address':
                $entityCode = $type;
                if ($type == 'product') {
                    $entityCode = Mage_Catalog_Model_Product::ENTITY;
                }
                if ($type == 'category') {
                    $entityCode = Mage_Catalog_Model_Category::ENTITY;
                }
                if ($type === 'rma_item') {
                    $entityCode = 'rma_item';
                }
                /** @var null|Mage_Eav_Model_Entity_Type $entityType */
                $entityType = null;
                try {
                    $entityType = Mage::getSingleton('eav/config')->getEntityType($entityCode);
                } catch (Exception) {
                    //
                }
                if ($entityType) {
                    $attributes->addFieldToFilter('entity_type_id', (int) $entityType->getId());
                }
                break;
            case 'all':
            default:
                break;
        }

        $attributes->load();

        /** @var Mage_Eav_Model_Entity_Attribute $attribute */
        foreach ($attributes as $attribute) {
            if (!$attribute instanceof Mage_Eav_Model_Entity_Attribute) {
                continue;
            }
            /** @var null|Mage_Eav_Model_Entity_Type $entityType */
            $entityType = null;
            try {
                $entityType = $attribute->getEntityType();
            } catch (Exception $e) {
                //
            }

            try {
                $data[$attribute->getId()] = [
                    'id'                => $attribute->getId(),
                    'code'              => $attribute->getAttributeCode(),
                    'entity_type_code'  => $entityType ? $entityType->getEntityTypeCode() : null,
                    'is_user_defined'   => (bool) $attribute->getIsUserDefined(),
                    'frontend_type'     => $attribute->getFrontendInput(),
                    'backend_type'      => $attribute->getBackendType(),
                    'source_model'      => $attribute->getSourceModel(),
                    'backend_model'     => $attribute->getBackendModel(),
                    'frontend_model'    => $attribute->getFrontendModel(),
                ];
            } catch (Exception $e) {
                $this->_log($e);
            }
        }

        return $data;
    }

    /**
     * Generate class name and class file path by specified factory model name
     *
     * @param string $model
     */
    protected function _generateModelClassValueByModelFactoryName(mixed $model): string
    {
        $model = (string) $model;
        if (empty($model)) {
            return '';
        }
        $className = Mage::getConfig()->getModelClassName($model);
        $classPath = $this->_getClassPath(
            $className,
            $this->_getModuleCodePoolByClassName($className),
        );

        return $className . "\n" . '{' . $classPath . '}';
    }

    /**
     * Generate relative path to class file by its name and code pool
     */
    protected function _getClassPath(string $className, string $codePool): string
    {
        if (empty($className) || $className == 'n/a') {
            return '';
        }
        return 'app' . DIRECTORY_SEPARATOR . 'code' . DIRECTORY_SEPARATOR . $codePool . DIRECTORY_SEPARATOR
        . implode(DIRECTORY_SEPARATOR, explode('_', $className)) . '.php';
    }

    /**
     * Get module code pool by specified class name
     */
    protected function _getModuleCodePoolByClassName(string $className): string
    {
        $moduleConfig = $this->_getModuleConfigByClassName($className);
        if (!empty($moduleConfig)) {
            return (string) $moduleConfig['code_pool'];
        }

        return 'n/a';
    }

    /**
     * Get module code pool by specified class name
     */
    protected function _isModuleActiveByClassName(string $className): bool
    {
        $moduleConfig = $this->_getModuleConfigByClassName($className);
        if (!empty($moduleConfig)) {
            return (bool) $moduleConfig['is_active'];
        }

        return false;
    }

    /**
     * Get module config (active, codePool, version) by specified class name
     *
     * @return array<string, bool|string>
     */
    protected function _getModuleConfigByClassName(string $className): array
    {
        /** @var array<string, array<string, bool|string>> $config */
        static $config = [];
        $result = [];
        $_classParts = explode('_', $className);
        if (isset($_classParts[0]) && isset($_classParts[1])) {
            $module = $_classParts[0] . '_' . $_classParts[1];
            if (array_key_exists($module, $config)) {
                $result = $config[$module];
            } else {
                $modulesNode = Mage::app()->getConfig()->getNode('modules');
                if ($modulesNode) {
                    $moduleConfig = $modulesNode->$module;
                    if ($moduleConfig) {
                        $config[$module] = [
                            'is_active' => strtolower((string) $moduleConfig->active) === 'true',
                            'code_pool' => (string) $moduleConfig->codePool,
                            'version'   => (string) $moduleConfig->version,
                        ];
                        $result = $config[$module];
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Prepare, filter, validate and set input commands to run
     *
     * @param string|array<int, string> $commandsList
     *
     * @return list<string>
     */
    protected function _setInputCommands(array|string $commandsList): array
    {
        if (!is_array($commandsList)) {
            $commandsList = array_map(trim(...), explode(',', $commandsList));
        }
        $this->_inputCommands = array_values(array_unique(
            array_intersect(array_keys($this->_supportedCommands), $commandsList),
        ));
        if (count($this->_inputCommands) === 0) {
            Mage::throwException(Mage::helper('enterprise_support')->__('Input command to run list is empty'));
        }

        return $this->_inputCommands;
    }

    /**
     * Retrieve DB table name
     *
     * @param string|array<mixed> $factoryName
     */
    protected function _getTableName(string|array $factoryName): string
    {
        if (!$this->_resourceModel) {
            throw new Exception('Resource model is not initialized.');
        }
        return $this->_resourceModel->getTable($factoryName);
    }

    /**
     * Get Magento Root path (with directory separator in the end)
     */
    protected function _getRootPath(): string
    {
        if (is_null($this->_rootPath)) {
            $this->_rootPath = Mage::getBaseDir();
            if (substr($this->_rootPath, -1, 1) != DS) {
                $this->_rootPath .= DS;
            }
        }
        return $this->_rootPath;
    }

    /**
     * Log exception or regular message into self::REPORT_LOG_FILE file or/and output it into STDOUT
     *
     * @param null|mixed $message
     */
    protected function _log(?Throwable $exception = null, mixed $message = null): void
    {
        if ($this->_debug) {
            if ($exception instanceof Throwable) {
                Mage::log($exception->__toString(), Mage::LOG_ERROR, self::REPORT_LOG_FILE, true);
            } elseif ($message !== null) {
                Mage::log(is_scalar($message) ? (string) $message : print_r($message, true), null, self::REPORT_LOG_FILE, true);
            }
        }
    }

    /**
     * Collect files list in specified directory recursively according to specified nesting level
     *
     * @param array<mixed> $openOnlyDirs array of directory paths to browse in only
     * @param string|null $fileMask REGEXP
     *
     * @return array<mixed>
     */
    protected function _getFilesList(
        string $directory,
        int $nestLevel = 1,
        int $listMode = self::REPORT_FILE_LIST_FILES,
        array $openOnlyDirs = [],
        ?string $fileMask = null,
        bool $resetStaticData = true,
    ): array {
        if (substr($directory, -1, 1) != DS) {
            $directory .= DS;
        }
        $directoryHandler = opendir($directory);
        $data = [];
        static $currentLevel = 0;
        if ($resetStaticData) {
            $currentLevel = 0;
        }

        if ($directoryHandler) {
            while (($entry = readdir($directoryHandler)) !== false) {
                $file = $directory . $entry;
                if (
                    (
                        $listMode == self::REPORT_FILE_LIST_ALL
                        || ($listMode == self::REPORT_FILE_LIST_FILES && is_file($file))
                        || ($listMode == self::REPORT_FILE_LIST_DIRS && is_dir($file))
                    )
                    && (empty($fileMask) || preg_match('~' . $fileMask . '~', $entry))
                    && $entry != '.' && $entry != '..'
                ) {
                    $data[] = $file;
                }

                if ($entry != '.' && $entry != '..' && is_dir($file)) {
                    if ((!empty($openOnlyDirs) && in_array($file, $openOnlyDirs, true))
                        || empty($openOnlyDirs)
                    ) {
                        if ($currentLevel < $nestLevel) {
                            $currentLevel++;
                            $data = array_merge(
                                $data,
                                $this->_getFilesList(
                                    $file,
                                    $nestLevel,
                                    $listMode,
                                    $openOnlyDirs,
                                    $fileMask,
                                    false,
                                ),
                            );
                        }
                    }
                }
            }
            $currentLevel--;
            closedir($directoryHandler);
        }

        sort($data);
        return $data;
    }

    /**
     * Determine size of specified file
     */
    protected function _getFileSize(string $file): ?int
    {
        $size = @filesize($file);
        if ($size === false) {
            return null;
        }

        return $size;
    }

    /**
     * Format specified bits|bytes to human readable string
     *
     * @param int|float $val
     * @param int $digits how match digits must be used when round result
     * @param string $mode SI'|'IEC': if SI, then division factor will be 1000, other way - 1024
     * @param string $bB 'b'|'B': if b, then result will be in bits, other way in bytes
     */
    protected function _formatBytes(int|float|string $val, int $digits = 3, string $mode = 'SI', string $bB = 'B'): string
    {
        $val = is_numeric($val) ? (float) $val : 0.0;
        $iec = ['', 'k', 'M', 'G', 'T', 'P', 'E', 'Z', 'Y'];
        $si = ['', 'Ki', 'Mi', 'Gi', 'Ti', 'Pi', 'Ei', 'Zi', 'Yi'];
        $nums = 9;
        $mode = strtoupper($mode);
        $mode = $mode !== 'SI' && $mode !== 'IEC' ? 'SI' : $mode;
        if ($mode === 'SI') {
            $factor = 1000;
            $symbols = $si;
        } else {
            $factor = 1024;
            $symbols = $iec;
        }
        if ($bB === 'b') {
            $val *= 8;
        } else {
            $bB = 'B';
        }
        $i = 0;
        for (; $i < $nums - 1 && $val >= $factor; $i++) {
            $val /= $factor;
        }
        $p = strpos((string) $val, '.');
        if ($p !== false && $p > $digits) {
            $val = round($val);
        } elseif ($p !== false) {
            $val = round($val, $digits - $p);
        }

        return round($val, $digits) . ' ' . $symbols[$i] . $bB;
    }

    /**
     * Retrieve directory size recursively
     *
     * @throws Exception
     */
    protected function _getDirSize(string $directory): int
    {
        $size = 0;
        try {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                $size += $file->getSize();
            }
        } catch (Exception $e) {
            $this->_log($e);
        }

        return $size;
    }

    /**
     * Determine if given file is link. It is "Windows OS" compatible.
     */
    protected function _isLink(string $filename): bool
    {
        if (is_link($filename)) {
            return true;
        }
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if (strtolower($ext) == 'lnk') {
            return ($this->_readlink($filename) ? true : false);
        }

        return false;
    }

    /**
     * Read link. It is "Windows OS" compatible.
     *
     * @return string|false
     */
    protected function _readlink(string $filename): string|false
    {
        if (file_exists($filename)) {
            if (is_link($filename)) {
                return readlink($filename);
            }
            if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
                return false;
            }
            if (!is_readable($filename)) {
                return false;
            }
            // Get file content
            $handle = fopen($filename, 'rb');
            $buffer = [];
            while (!feof($handle)) {
                $buffer[] = fread($handle, 1);
            }
            fclose($handle);

            // Test magic value and GUID
            if (count($buffer) < 20) {
                return false;
            }
            if ($buffer[0] != 'L') {
                return false;
            }

            if ((ord($buffer[4]) != 0x01)
                || (ord($buffer[5]) != 0x14)
                || (ord($buffer[6]) != 0x02)
                || (ord($buffer[7]) != 0x00)
                || (ord($buffer[8]) != 0x00)
                || (ord($buffer[9]) != 0x00)
                || (ord($buffer[10]) != 0x00)
                || (ord($buffer[11]) != 0x00)
                || (ord($buffer[12]) != 0xC0)
                || (ord($buffer[13]) != 0x00)
                || (ord($buffer[14]) != 0x00)
                || (ord($buffer[15]) != 0x00)
                || (ord($buffer[16]) != 0x00)
                || (ord($buffer[17]) != 0x00)
                || (ord($buffer[18]) != 0x00)
                || (ord($buffer[19]) != 0x46)
            ) {
                return false;
            }

            $i = 20;
            if (count($buffer) < ($i + 4)) {
                return false;
            }

            $flags = ord($buffer[$i]);
            $flags = $flags | (ord($buffer[++$i]) << 8);
            $flags = $flags | (ord($buffer[++$i]) << 16);
            $flags = $flags | (ord($buffer[++$i]) << 24);

            $hasShellItemIdList = ($flags & 0x00000001) ? true : false;
            $pointsToFileOrDir  = ($flags & 0x00000002) ? true : false;

            if (!$pointsToFileOrDir) {
                return false;
            }

            $a = 0;
            if ($hasShellItemIdList) {
                $i = 76;
                if (count($buffer) < ($i + 2)) {
                    return false;
                }
                $a = ord($buffer[$i]);
                $a = $a | (ord($buffer[++$i]) << 8);

            }

            $i = 78 + 4 + $a;
            if (count($buffer) < ($i + 4)) {
                return false;
            }

            $b = ord($buffer[$i]);
            $b = $b | (ord($buffer[++$i]) << 8);
            $b = $b | (ord($buffer[++$i]) << 16);
            $b = $b | (ord($buffer[++$i]) << 24);

            $i = 78 + $a + $b;
            if (count($buffer) < ($i + 4)) {
                return false;
            }

            $c = ord($buffer[$i]);
            $c = $c | (ord($buffer[++$i]) << 8);
            $c = $c | (ord($buffer[++$i]) << 16);
            $c = $c | (ord($buffer[++$i]) << 24);

            $i = 78 + $a + $b + $c;
            if (count($buffer) < ($i + 1)) {
                return false;
            }

            $linkedTarget = '';
            $bufSize = sizeof($buffer);
            for (;$i < $bufSize; ++$i) {
                if (!ord($buffer[$i])) {
                    break;
                }
                $linkedTarget .= $buffer[$i];
            }

            if (empty($linkedTarget)) {
                return false;
            }

            return $linkedTarget;
        }

        return false;
    }

    /**
     * Get file owner
     */
    protected function _getFileOwner(string $filename): string
    {
        if (!function_exists('posix_getpwuid')) {
            return 'unknown';
        }

        $ownerId = @fileowner($filename);
        $groupId = @filegroup($filename);
        if ($ownerId === false || $groupId === false) {
            return 'unknown';
        }
        $owner = posix_getpwuid($ownerId);
        $groupInfo = posix_getgrnam((string) $groupId);
        $group = $groupInfo ? $groupInfo['name'] : (string) $groupId;

        return ($owner['name'] ?? 'unknown') . ' / ' . $group;
    }

    /**
     * Convert integer permissions format into human readable one
     */
    protected function _parsePermissions(int $mode): string
    {
        /* FIFO pipe */
        if ($mode & 0x1000) {
            $type = 'p';
        }
        /* Character special */ elseif ($mode & 0x2000) {
            $type = 'c';
        }
        /* Directory */ elseif ($mode & 0x4000) {
            $type = 'd';
        }
        /* Block special */ elseif ($mode & 0x6000) {
            $type = 'b';
        }
        /* Regular */ elseif ($mode & 0x8000) {
            $type = '-';
        }
        /* Symbolic Link */ elseif ($mode & 0xA000) {
            $type = 'l';
        }
        /* Socket */ elseif ($mode & 0xC000) {
            $type = 's';
        }
        /* Unknown */ else {
            $type = 'u';
        }

        /* Determine permissions */
        $owner = $group = $world = [];
        $owner['read']      = ($mode & 00400) ? 'r' : '-';
        $owner['write']     = ($mode & 00200) ? 'w' : '-';
        $owner['execute']   = ($mode & 00100) ? 'x' : '-';
        $group['read']      = ($mode & 00040) ? 'r' : '-';
        $group['write']     = ($mode & 00020) ? 'w' : '-';
        $group['execute']   = ($mode & 00010) ? 'x' : '-';
        $world['read']      = ($mode & 00004) ? 'r' : '-';
        $world['write']     = ($mode & 00002) ? 'w' : '-';
        $world['execute']   = ($mode & 00001) ? 'x' : '-';

        /* Adjust for SUID, SGID and sticky bit */
        if ($mode & 0x800) {
            $owner['execute'] = ($owner['execute'] == 'x') ? 's' : 'S';
        }
        if ($mode & 0x400) {
            $group['execute'] = ($group['execute'] == 'x') ? 's' : 'S';
        }
        if ($mode & 0x200) {
            $world['execute'] = ($world['execute'] == 'x') ? 't' : 'T';
        }

        $s = sprintf('%1s', $type);
        $s .= sprintf('%1s%1s%1s', $owner['read'], $owner['write'], $owner['execute']);
        $s .= sprintf('%1s%1s%1s', $group['read'], $group['write'], $group['execute']);
        $s .= sprintf('%1s%1s%1s', $world['read'], $world['write'], $world['execute']);

        return trim($s);
    }

    /**
     * Parse and validate FTP, RSYNC, FILE, HTTP or HTTPS url and return its components
     * More convenient then parse_url()
     *
     * Potential keys within this array are:
     *     scheme - e.g. http
     *     host
     *     tld
     *     port
     *     user
     *     pass
     *     path
     *     query - after the question mark ?
     *     fragment - after the hashmark #
     *
     * @return array<string, string>|false
     */
    protected function _parseUrl(string $url): array|false
    {
        $url   = (string) $url;
        $parts = $result = [];

        if (preg_match('/\A
                #scheme
                (?:(rsync|ftp|file|https?):\/\/)?
                #userinfo
                (?:
                    ([-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF.,\'@$*^=%:&amp;~+?#"()\[\]]+)@
                )?
                #host or ip
                (?:
                    #ip
                    ((?:(?:[0-9]|[1-9][0-9]|1[0-9][0-9]|2[0-4][0-9]|25[0-5])\.){3}(?:[0-9]|[1-9][0-9]|1[0-9][0-9]|2[0-4][0-9]|25[0-5]))
                    |
                    #host
                    (
                        (?:[-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF]+\.)+
                        #tld
                        ([\x41-\x5A\x61-\x7A]{2,8})?
                        |
                        [-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF]+
                    )
                )
                #port
                (?:
                    :(0|[1-9][0-9]?[0-9]?[0-9]?|[1-5][0-9][0-9][0-9][0-9]|6[0-4][0-9][0-9][0-9]|65[0-4][0-9][0-9]|655[0-2][0-9]|6553[0-5])
                )?
                #path
                (?:
                    \/([-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF.,\'@$*^=%:;\/~+"()\[\]]+)?
                )?
                #query
                (?:
                    \?([-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF.,\'@$*^=%:&amp;\/~+?"()\[\]]+)+
                )?
                #fragment
                (?:
                    \#([-0-9_\x41-\x5A\x61-\x7A\xA5\xA8\xAA\xAF\xB2\xB3\xB4\xB8\xBA\xBF-\xFF.,\'@$*^=%:&amp;\/~+?#"()\[\]]+)
                )?\Z/x', $url, $parts)
        ) {
            $result['url'] = $parts[0];
            if (!empty($parts[1])) {
                $result['scheme'] = $parts[1];
            }
            if (!empty($parts[2])) {
                $userinfo = explode(':', $parts[2], 2);
                $result['user'] = $userinfo[0];
                if (!empty($userinfo[1])) {
                    $result['pass'] = $userinfo[1];
                }
            }
            if (!empty($parts[3])) {
                $result['ip'] = $parts[3];
            }
            if (!empty($parts[4])) {
                $result['host'] = $parts[4];
            }
            if (!empty($parts[5])) {
                $result['tld'] = $parts[5];
            }
            if (!empty($parts[6])) {
                $result['port'] = $parts[6];
            }
            if (!empty($parts[7])) {
                $result['path'] = $parts[7];
            }
            if (!empty($parts[8])) {
                $result['query'] = $parts[8];
            }
            if (!empty($parts[9])) {
                $result['fragment'] = $parts[9];
            }

            return $result;
        }
        return false;
    }
}
