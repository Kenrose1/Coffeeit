<?php

namespace App\Libraries;

use Kreait\Firebase\Database;
use Kreait\Firebase\Factory;
use RuntimeException;

class FirebaseDatabaseService
{
    public function database(): Database
    {
        $databaseUrl = env('firebase.database.url');

        if (! is_string($databaseUrl) || $databaseUrl === '') {
            throw new RuntimeException('Firebase Realtime Database URL is not configured.');
        }

        return $this->factory()
            ->withDatabaseUri($databaseUrl)
            ->createDatabase();
    }

    private function factory(): Factory
    {
        $credentialsPath = env('firebase.credentials.path');

        if (! is_string($credentialsPath) || $credentialsPath === '' || ! is_file($credentialsPath)) {
            throw new RuntimeException('Firebase service account JSON file was not found.');
        }

        return (new Factory())->withServiceAccount($credentialsPath);
    }
}
