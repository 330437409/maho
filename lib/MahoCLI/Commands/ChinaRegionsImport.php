<?php

/**
 * Import China administrative regions from a JSON or CSV file.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package MahoCLI
 */

declare(strict_types=1);

namespace MahoCLI\Commands;

use Mage;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'china-regions:import',
    description: 'Import China administrative regions from a JSON or CSV file',
)]
class ChinaRegionsImport extends BaseMahoCommand
{
    public function __invoke(
        OutputInterface $output,
        #[Argument(description: 'Path to a JSON or CSV file')]
        string $file,
        #[Option(name: 'dry-run', description: 'Validate only, do not save')]
        bool $dryRun = false,
        #[Option(name: 'update', description: 'Update existing regions')]
        bool $update = false,
    ): int {
        $this->initMaho();

        /** @var \Maho_ChinaRegions_Service_Region $service */
        $service = Mage::getService('chinaregions/region');
        $result = $service->importFile($file, $dryRun, $update);

        $output->writeln(sprintf(
            'Created: %d, updated: %d, skipped: %d',
            $result['created'],
            $result['updated'],
            $result['skipped'],
        ));

        foreach ($result['errors'] as $error) {
            $output->writeln(sprintf('<error>%s: %s</error>', $error['adcode'], $error['message']));
        }

        return $result['errors'] === [] ? Command::SUCCESS : Command::FAILURE;
    }
}
