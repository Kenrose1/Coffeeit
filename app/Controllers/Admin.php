<?php

namespace App\Controllers;

use CodeIgniter\HTTP\Files\UploadedFileInterface;

// Admin panel: logged-in administrators only.
class Admin extends BaseController
{
    /** Maximum accepted upload size, guarding against memory exhaustion. */
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    /** Maximum accepted pixel dimensions, guarding against decompression bombs. */
    private const MAX_IMAGE_EDGE = 4000;

    private const ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_IMAGE_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    private function requireAdmin()
    {
        $session = session();
        if (!$session->get('logged_in') || !(int) $session->get('is_admin')) {
            return redirect()->to('/login')->with('error', 'Please log in as an administrator.');
        }
        return null;
    }

    public function index()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        return redirect()->to('/admin/overview');
    }

    public function overview()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        $db = \Config\Database::connect();
        $userCount = $db->table('users')->countAllResults();
        $productCount = $db->table('products')->countAllResults();
        $outOfStock = $db->table('products')->where('stock', 0)->countAllResults();

        $stats = [
            ['label' => 'Revenue', 'value' => '₱0', 'note' => 'Checkout not live yet'],
            ['label' => 'Orders', 'value' => '0', 'note' => 'No orders placed'],
            ['label' => 'Products', 'value' => (string) $productCount, 'note' => 'Active listings'],
            ['label' => 'Users', 'value' => (string) $userCount, 'note' => 'Registered accounts'],
        ];

        $activity = [
            ['text' => 'Order system not connected yet. Activity will appear here.', 'time' => 'Not yet'],
            [
                'text' => $outOfStock > 0
                    ? $outOfStock . ' of ' . $productCount . ' products are out of stock.'
                    : 'Every product is currently in stock.',
                'time' => 'Catalog',
            ],
        ];

        return view('admin/overview', ['title' => 'Overview', 'stats' => $stats, 'activity' => $activity]);
    }

    public function products()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        $products = \Config\Database::connect()->table('products')
            ->select('id, name, slug, description, price, image, roast, badge, origin, brew, stock, is_active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/products', ['title' => 'Product List', 'products' => $products]);
    }

    public function orders()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        return view('admin/orders', ['title' => 'Orders']);
    }

    public function users()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        $rows = \Config\Database::connect()->table('users')
            ->select('id, name, email, created_at, is_admin')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $users = array_map(static function (array $row): array {
            $isAdmin = (int) $row['is_admin'] === 1;

            return [
                'id'       => $row['id'],
                'name'     => $row['name'],
                'email'    => $row['email'],
                'joined'   => $row['created_at']
                    ? date('M j, Y', strtotime($row['created_at']))
                    : 'Not set',
                'role'     => $isAdmin ? 'Admin' : 'Customer',
                'is_admin' => $isAdmin,
            ];
        }, $rows);

        return view('admin/users', ['title' => 'Users', 'users' => $users]);
    }

    // ------------------------------------------------------------------
    // Product create / edit
    // ------------------------------------------------------------------

    public function productCreate()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        helper('catalog');

        return view('admin/product_form', [
            'title'   => 'Add Product',
            'product' => null,
            'errors'  => [],
            'old'     => [],
            'action'  => base_url('admin/products'),
        ]);
    }

    public function productStore()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        helper(['catalog', 'url']);

        ['errors' => $errors, 'data' => $data] = $this->readProductInput();

        // Only touch the filesystem once every other field is known good, so a
        // rejected form can never leave an orphaned image behind.
        if (empty($errors)) {
            $data['slug'] = $this->uniqueSlug($data['name']);

            $file = $this->request->getFile('image');
            if ($file === null || ! $file->isValid()) {
                $errors['image'] = 'An image is required to create a product';
            } else {
                $stored = $this->storeProductImage($file, $data['slug'], $errors);
                if ($stored !== false) {
                    $data['image'] = $stored;
                }
            }
        }

        if (! empty($errors)) {
            return view('admin/product_form', [
                'title'   => 'Add Product',
                'product' => null,
                'errors'  => $errors,
                'old'     => $this->request->getPost(),
                'action'  => base_url('admin/products'),
            ]);
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('products')->insert($data);

        return redirect()->to('/admin/products')->with('success', 'Product added.');
    }

    public function productEdit($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        // CI4 only passes captured segments to Closure handlers, never to a
        // 'Controller::method' string, so the id is read from the URI here.
        // Segment 3 is absolute even inside the admin group:
        // admin/products/{id}/edit and admin/products/{id} both land on 3.
        $id ??= $this->request->getUri()->getSegment(3);

        $product = $this->findProduct((int) $id);
        if ($product === null) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        return view('admin/product_form', [
            'title'   => 'Edit Product',
            'product' => $product,
            'errors'  => [],
            'old'     => [],
            'action'  => base_url('admin/products/' . $product['id']),
        ]);
    }

    public function productUpdate($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        helper(['catalog', 'url']);

        // See productEdit(): string handlers receive no captured segments.
        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $product = $this->findProduct($id);
        if ($product === null) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        ['errors' => $errors, 'data' => $data] = $this->readProductInput();

        if (empty($errors)) {
            // The slug is deliberately immutable: products.image is derived
            // from it, so regenerating the slug would orphan the file and
            // break the product image on the storefront.
            $data['slug'] = $product['slug'];

            $file = $this->request->getFile('image');
            if ($file !== null && $file->isValid()) {
                $stored = $this->storeProductImage($file, $product['slug'], $errors);
                if ($stored !== false) {
                    $data['image'] = $stored;
                }
            } else {
                // No new file chosen — keep whatever is already there.
                $data['image'] = $product['image'];
            }
        }

        if (! empty($errors)) {
            return view('admin/product_form', [
                'title'   => 'Edit Product',
                'product' => $product,
                'errors'  => $errors,
                'old'     => $this->request->getPost(),
                'action'  => base_url('admin/products/' . $id),
            ]);
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('products')->where('id', $id)->update($data);

        return redirect()->to('/admin/products')->with('success', 'Product updated.');
    }

    // ------------------------------------------------------------------
    // Product retire / restore (soft delete)
    //
    // Retiring flips is_active instead of removing the row, so a mistaken
    // retire is always reversible and the product image is never orphaned.
    // Both actions re-check current state, so a double submit cannot flip
    // the flag twice.
    // ------------------------------------------------------------------

    public function productRetire($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        // CI4 passes captured segments only to Closure handlers, so the id
        // is read from the URI. Segment 3 is absolute even inside the group.
        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $product = $this->findProduct($id);

        if ($product === null) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        if (! (int) ($product['is_active'] ?? 1)) {
            return redirect()->to('/admin/products')
                ->with('error', $product['name'] . ' is already retired.');
        }

        \Config\Database::connect()->table('products')
            ->where('id', $id)
            ->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);

        return redirect()->to('/admin/products')
            ->with('success', $product['name'] . ' retired. Restore it any time.');
    }

    public function productRestore($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $product = $this->findProduct($id);

        if ($product === null) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        if ((int) ($product['is_active'] ?? 1)) {
            return redirect()->to('/admin/products')
                ->with('error', $product['name'] . ' is already live.');
        }

        \Config\Database::connect()->table('products')
            ->where('id', $id)
            ->update(['is_active' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

        return redirect()->to('/admin/products')
            ->with('success', $product['name'] . ' is back on the storefront.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findProduct(int $id): ?array
    {
        return \Config\Database::connect()->table('products')
            ->where('id', $id)
            ->get()
            ->getRowArray();
    }

    /**
     * Read and validate the product form payload.
     *
     * Follows Home::updateProfile(): errors are keyed by field for the benefit
     * of this method, then rendered as a flat list by the view.
     *
     * @return array{errors: array<string, string>, data: array<string, mixed>}
     */
    private function readProductInput(): array
    {
        $errors = [];

        $name        = trim((string) $this->request->getPost('name'));
        $description = trim((string) $this->request->getPost('description'));
        $priceRaw    = trim((string) $this->request->getPost('price'));
        $roast       = (string) $this->request->getPost('roast');
        $badge       = (string) $this->request->getPost('badge');
        $origin      = trim((string) $this->request->getPost('origin'));
        $brew        = trim((string) $this->request->getPost('brew'));
        $stockRaw    = trim((string) $this->request->getPost('stock'));

        if ($name === '') {
            $errors['name'] = 'Name is required';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer';
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = 'Description must be 255 characters or fewer';
        }

        $price = null;
        if ($priceRaw === '') {
            $errors['price'] = 'Price is required';
        } elseif (! is_numeric($priceRaw) || (float) $priceRaw <= 0) {
            $errors['price'] = 'Price must be a number greater than zero';
        } else {
            $price = number_format((float) $priceRaw, 2, '.', '');
        }

        if (! in_array($roast, roastOptions(), true)) {
            $errors['roast'] = 'Choose a roast level';
        }

        if ($badge !== '' && ! array_key_exists($badge, badgeOptions())) {
            $errors['badge'] = 'Choose a valid badge';
        }

        if (mb_strlen($origin) > 100) {
            $errors['origin'] = 'Origin must be 100 characters or fewer';
        }

        if (mb_strlen($brew) > 50) {
            $errors['brew'] = 'Brew method must be 50 characters or fewer';
        }

        $stock = null;
        if ($stockRaw === '' || ! preg_match('/^\d+$/', $stockRaw)) {
            $errors['stock'] = 'Stock must be zero or a positive whole number';
        } else {
            $stock = (int) $stockRaw;
        }

        return [
            'errors' => $errors,
            'data' => [
                'name'        => $name,
                'description' => $description,
                'price'       => $price,
                'roast'       => $roast,
                'badge'       => $badge === '' ? null : $badge,
                'origin'      => $origin === '' ? null : $origin,
                'brew'        => $brew === '' ? null : $brew,
                'stock'       => $stock,
            ],
        ];
    }

    /**
     * Build a slug that no other product is using, suffixing -2, -3, etc.
     */
    private function uniqueSlug(string $name): string
    {
        helper('url');

        $base = url_title($name, '-', true);
        if ($base === '') {
            $base = 'product';
        }

        $db = \Config\Database::connect();
        $slug = $base;
        $suffix = 2;

        while ($db->table('products')->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    /**
     * Re-encode an uploaded file to WebP and store it as {slug}.webp.
     *
     * The file on disk is always a freshly encoded raster image, so whatever
     * was uploaded cannot reach the web root intact — this is what defeats
     * polyglot files and payloads hidden in image headers. The filename comes
     * from the server-generated slug, never from the client, and the slug does
     * not change afterwards, so a re-upload overwrites in place and images
     * never accumulate as orphans.
     *
     * @param array<string, string> $errors Populated with a user-facing message on failure.
     *
     * @return string|false Stored filename on success, false on failure.
     */
    private function storeProductImage(UploadedFileInterface $file, string $slug, array &$errors)
    {
        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, self::ALLOWED_IMAGE_EXT, true)) {
            $errors['image'] = 'Image must be a JPG, PNG or WebP file';

            return false;
        }

        // Measure the bytes actually written to disk rather than the value PHP
        // reports in $_FILES, which can be spoofed and is meant for uploads.
        $size = filesize($file->getTempName());
        if ($size === false || $size > self::MAX_UPLOAD_BYTES) {
            $errors['image'] = 'Image must be 5 MB or smaller';

            return false;
        }

        $temp = $file->getTempName();
        $info = @getimagesize($temp);
        if ($info === false || ! in_array($info['mime'], self::ALLOWED_IMAGE_MIME, true)) {
            $errors['image'] = 'That file is not a readable image';

            return false;
        }

        if ($info[0] > self::MAX_IMAGE_EDGE || $info[1] > self::MAX_IMAGE_EDGE) {
            $errors['image'] = 'Image must be ' . self::MAX_IMAGE_EDGE . ' x ' . self::MAX_IMAGE_EDGE . ' pixels or smaller';

            return false;
        }

        $source = @imagecreatefromstring((string) file_get_contents($temp));
        if ($source === false) {
            $errors['image'] = 'That image could not be read';

            return false;
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, false);
        imagesavealpha($source, true);

        $directory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($directory)) {
            $errors['image'] = 'The uploads directory is missing';
            imagedestroy($source);

            return false;
        }

        $filename = $slug . '.webp';
        $written = imagewebp($source, $directory . DIRECTORY_SEPARATOR . $filename, 80);
        imagedestroy($source);

        if (! $written) {
            $errors['image'] = 'The image could not be saved';

            return false;
        }

        return $filename;
    }
}
