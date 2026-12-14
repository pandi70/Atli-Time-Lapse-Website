<?php

namespace App\Console\Commands;

use App\Support\Crm\PincodeImporter;
use Illuminate\Console\Command;

class CrmImportPincodes extends Command
{
    protected $signature = 'crm:import-pincodes {file : Path to the India Post pincode directory CSV (data.gov.in)}';

    protected $description = 'Load the India pincode master used for pincode ⇄ state validation';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_readable($file)) {
            $this->error("Cannot read {$file}");

            return self::FAILURE;
        }

        $result = PincodeImporter::import($file);
        $this->info(number_format($result['imported']).' rows imported, '.number_format($result['skipped']).' skipped.');

        return self::SUCCESS;
    }
}
