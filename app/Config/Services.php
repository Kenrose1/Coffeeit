<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /**
     * Firebase Realtime Database connection factory.
     *
     * @return \App\Libraries\FirebaseDatabaseService
     */
    public static function firebaseDatabase(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('firebaseDatabase');
        }

        return new \App\Libraries\FirebaseDatabaseService();
    }

    /**
     * One-way MySQL-to-Firebase product catalog synchronization.
     *
     * @return \App\Libraries\ProductCatalogSync
     */
    public static function productCatalogSync(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('productCatalogSync');
        }

        return new \App\Libraries\ProductCatalogSync();
    }

    /**
     * Persistent in-app notifications: creation, unread counts, and read
     * receipts. Shared so calls made inside an order transaction reuse the
     * same database connection and commit or roll back with it.
     *
     * @return \App\Libraries\NotificationService
     */
    public static function notifications(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('notifications');
        }

        return new \App\Libraries\NotificationService();
    }
}
