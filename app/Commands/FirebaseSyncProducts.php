<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class FirebaseSyncProducts extends BaseCommand
{
    protected $group = 'Firebase';
    protected $name = 'firebase:sync-products';
    protected $description = 'Import and reconcile the public MySQL product catalog in Realtime Database.';
    protected $usage = 'firebase:sync-products';

    public function run(array $params)
    {
        try {
            $result = service('productCatalogSync')->syncAll();
        } catch (Throwable $e) {
            CLI::error('Firebase catalog sync could not start: ' . $e->getMessage());
            exit(1);
        }

        CLI::write('Products synced: ' . $result['synced']);
        CLI::write('Stale catalog records removed: ' . $result['removed']);

        if ($result['errors'] !== []) {
            foreach ($result['errors'] as $error) {
                CLI::error($error);
            }

            exit(1);
        }

        CLI::write('Firebase catalog is up to date.', 'green');
    }
}
