<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Mirrors the public product catalog from MySQL to Firebase.
 * MySQL remains authoritative; Firebase failures are logged and can be
 * repaired by running `php spark firebase:sync-products`.
 */
class ProductCatalogSync
{
    private const DATABASE_PATH = 'catalog/products';

    private BaseConnection $db;
    private FirebaseDatabaseService $firebase;

    public function __construct(?BaseConnection $db = null, ?FirebaseDatabaseService $firebase = null)
    {
        $this->db = $db ?? db_connect();
        $this->firebase = $firebase ?? service('firebaseDatabase', false);
    }

    /** Synchronize one product, or remove its public record if it is retired. */
    public function syncProduct(int $productId): void
    {
        $product = $this->db->table('products')->where('id', $productId)->get()->getRowArray();

        if ($product === null || (int) ($product['is_active'] ?? 1) !== 1) {
            $this->removeCatalogRecord($productId);

            return;
        }

        $record = [
            'id'          => (int) $product['id'],
            'name'        => (string) $product['name'],
            'slug'        => (string) $product['slug'],
            'description' => (string) $product['description'],
            'price'       => number_format((float) $product['price'], 2, '.', ''),
            'currency'    => 'PHP',
            'roast'       => (string) $product['roast'],
            'badge'       => $product['badge'] === null ? null : (string) $product['badge'],
            'origin'      => $product['origin'] === null ? null : (string) $product['origin'],
            'brew'        => $product['brew'] === null ? null : (string) $product['brew'],
            'in_stock'    => (int) $product['stock'] > 0,
        ];

        $this->firebase->database()
            ->getReference(self::DATABASE_PATH . '/' . $productId)
            ->set($record);
    }

    /**
     * Import the current catalog and remove records for retired/deleted
     * products. Per-product errors are returned so the command can report
     * them while continuing to sync other products.
     *
     * @return array{synced:int, removed:int, errors:list<string>}
     */
    public function syncAll(): array
    {
        $errors = [];
        $synced = 0;
        $activeProductIds = [];
        $products = $this->db->table('products')->get()->getResultArray();

        foreach ($products as $product) {
            $id = (int) $product['id'];

            if ((int) ($product['is_active'] ?? 1) !== 1) {
                continue;
            }

            $activeProductIds[$id] = true;

            try {
                $this->syncProduct($id);
                $synced++;
            } catch (Throwable $e) {
                $errors[] = 'Product ' . $id . ': ' . $e->getMessage();
            }
        }

        $removed = $this->removeStaleCatalogRecords(array_keys($activeProductIds), $errors);

        return ['synced' => $synced, 'removed' => $removed, 'errors' => $errors];
    }

    /** Remove the Firebase record after a hard product deletion. */
    public function deleteProduct(int $productId): void
    {
        $this->removeCatalogRecord($productId);
    }

    /** Run after a MySQL write so a Firebase outage cannot undo the website action. */
    public function syncProductSafely(int $productId): void
    {
        try {
            $this->syncProduct($productId);
        } catch (Throwable $e) {
            log_message('error', 'Firebase catalog sync failed for product ' . $productId . ': ' . $e->getMessage());
        }
    }

    /** Run after a committed hard delete; reconciliation can remove leftovers. */
    public function deleteProductSafely(int $productId): void
    {
        try {
            $this->deleteProduct($productId);
        } catch (Throwable $e) {
            log_message('error', 'Firebase catalog cleanup failed for product ' . $productId . ': ' . $e->getMessage());
        }
    }

    private function removeCatalogRecord(int $productId): void
    {
        $this->firebase->database()
            ->getReference(self::DATABASE_PATH . '/' . $productId)
            ->remove();
    }

    /** @param list<int|string> $knownProductIds @param list<string> $errors */
    private function removeStaleCatalogRecords(array $knownProductIds, array &$errors): int
    {
        try {
            $reference = $this->firebase->database()->getReference(self::DATABASE_PATH);
            $existing = $reference->getValue() ?? [];
            $known = array_fill_keys(array_map('strval', $knownProductIds), true);
            $removed = 0;

            foreach (array_keys((array) $existing) as $id) {
                if (! isset($known[(string) $id])) {
                    $reference->getChild((string) $id)->remove();
                    $removed++;
                }
            }

            return $removed;
        } catch (Throwable $e) {
            $errors[] = 'Could not reconcile stale Realtime Database records: ' . $e->getMessage();

            return 0;
        }
    }
}
