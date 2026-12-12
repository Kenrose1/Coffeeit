<?php

namespace App\Controllers;

use App\Libraries\AdminAnalytics;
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
    private const ADMIN_ORDERS_PAGE_SIZE = 20;

    private function requireAdmin()
    {
        $session = session();
        if (!$session->get('logged_in') || !(int) $session->get('is_admin')) {
            return redirect()->to('/login')->with('error', 'Please log in as an administrator.');
        }
        return null;
    }

    /**
     * Build a local orders-list URL from validated pagination state posted by
     * the table actions. This avoids trusting an arbitrary return URL.
     */
    private function ordersListReturnUrl(): string
    {
        $pageQuery = $this->request->getPost('list_page');
        $page = is_scalar($pageQuery) && ctype_digit((string) $pageQuery)
            ? max(1, (int) $pageQuery)
            : null;

        $barangayQuery = $this->request->getPost('list_barangay');
        $barangay = is_string($barangayQuery) ? trim($barangayQuery) : '';

        $query = [];
        if ($barangay !== '') {
            $query['barangay'] = $barangay;
        }
        if ($page !== null && $page > 1) {
            $query['page'] = $page;
        }

        return '/admin/orders' . ($query === [] ? '' : '?' . http_build_query($query));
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
        $orderCount = $db->table('orders')->countAllResults();
        $cancelledCount = $db->table('orders')->where('status', 'cancelled')->countAllResults();
        // Realized sales: only orders that reached delivery, using the same
        // definition as the Analytics page. COD orders that are still pending
        // or confirmed have not earned money yet.
        $revenue = (float) $db->table('orders')
            ->selectSum('total')
            ->where('status', 'delivered')
            ->where('delivered_at IS NOT NULL', null, false)
            ->get()
            ->getRow()
            ->total;

        $stats = [
            ['label' => 'Delivered sales', 'value' => formatPrice($revenue ?: 0), 'note' => 'Delivered orders'],
            ['label' => 'Orders', 'value' => (string) $orderCount, 'note' => 'All time'],
            ['label' => 'Products', 'value' => (string) $productCount, 'note' => 'Active listings'],
            ['label' => 'Users', 'value' => (string) $userCount, 'note' => 'Registered accounts'],
        ];

        $activity = [
            [
                'text' => $outOfStock > 0
                    ? $outOfStock . ' of ' . $productCount . ' products are out of stock.'
                    : 'Every product is currently in stock.',
                'time' => 'Catalog',
            ],
            [
                'text' => $cancelledCount > 0
                    ? $cancelledCount . ' cancelled order' . ($cancelledCount === 1 ? '' : 's') . ' in order history.'
                    : 'No cancelled orders in order history.',
                'time' => 'Orders',
            ],
        ];

        $recentOrders = $db->table('orders')
            ->select('orders.reference, orders.status, orders.total, orders.created_at, users.name AS customer_name')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->orderBy('orders.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $attention = [];
        if ($outOfStock > 0) {
            $outOfStockNames = $db->table('products')
                ->select('name')
                ->where('stock', 0)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->limit(3)
                ->get()
                ->getResultArray();

            $attention[] = [
                'label' => 'Stock',
                'title' => 'Restocking needed',
                'detail' => implode(', ', array_column($outOfStockNames, 'name')),
                'href' => base_url('admin/products'),
                'tone' => 'warning',
            ];
        }
        if ($cancelledCount > 0) {
            $attention[] = [
                'label' => 'Orders',
                'title' => 'Review cancellations',
                'detail' => $cancelledCount . ' cancelled order' . ($cancelledCount === 1 ? '' : 's') . ' recorded',
                'href' => base_url('admin/orders'),
                'tone' => 'neutral',
            ];
        }
        if ($attention === []) {
            $attention[] = [
                'label' => 'Status',
                'title' => 'All clear',
                'detail' => 'No catalog or order issues need attention',
                'href' => base_url('admin/products'),
                'tone' => 'success',
            ];
        }

        return view('admin/overview', [
            'title' => 'Overview',
            'stats' => $stats,
            'activity' => $activity,
            'recentOrders' => $recentOrders,
            'attention' => $attention,
        ]);
    }

    /**
     * Sales and order analytics, scoped to the signed-in administrator.
     *
     * The range query parameter is whitelisted rather than cast blindly, so a
     * malformed value falls back to the 30-day default.
     */
    public function analytics()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        $range = (string) $this->request->getGet('range');
        $days  = in_array($range, ['7', '30', '90'], true) ? (int) $range : 30;

        $report = (new AdminAnalytics(\Config\Database::connect()))->report($days);

        // By default, keep the table focused on days that had delivered orders.
        // The optional all-days view includes zero-delivery dates without
        // changing the full-period chart or KPIs.
        $includeZeroDays = $this->request->getGet('include_zero') === '1';
        $tableDays = $includeZeroDays
            ? $report['trend']['days']
            : array_values(array_filter(
                $report['trend']['days'],
                static fn (array $day): bool => (int) $day['orders'] > 0
            ));

        // The report is capped at 90 days, so table pagination stays in memory.
        // Keep links native and preserve the date range + active table mode.
        $pageQuery = $this->request->getGet('page');
        $tablePage = is_scalar($pageQuery) && ctype_digit((string) $pageQuery)
            ? max(1, (int) $pageQuery)
            : 1;
        $tablePages = max(1, (int) ceil(count($tableDays) / 10));
        $tablePage  = min($tablePage, $tablePages);

        return view('admin/analytics', [
            'title'           => 'Analytics',
            'report'          => $report,
            'tableDays'       => $tableDays,
            'tablePage'       => $tablePage,
            'tablePages'      => $tablePages,
            'includeZeroDays' => $includeZeroDays,
            'tableOpen'       => $pageQuery !== null || $includeZeroDays,
        ]);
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

        $barangayQuery = $this->request->getGet('barangay');
        $barangay = is_string($barangayQuery) ? trim($barangayQuery) : '';
        $db = \Config\Database::connect();

        $countBuilder = $db->table('orders');
        if ($barangay !== '') {
            $countBuilder->where('delivery_barangay', $barangay);
        }
        $totalOrders = (int) $countBuilder->countAllResults();
        $totalPages = max(1, (int) ceil($totalOrders / self::ADMIN_ORDERS_PAGE_SIZE));

        $pageQuery = $this->request->getGet('page');
        $page = is_scalar($pageQuery) && ctype_digit((string) $pageQuery)
            ? max(1, (int) $pageQuery)
            : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::ADMIN_ORDERS_PAGE_SIZE;

        $builder = $db->table('orders')
            ->select('orders.id, orders.reference, orders.subtotal, orders.delivery_fee, orders.total, '
                . 'orders.status, orders.payment_method, orders.created_at, '
                . 'orders.delivery_address, orders.delivery_house, orders.delivery_street, '
                . 'orders.delivery_barangay, orders.delivery_city, orders.delivery_landmark, '
                . 'users.name AS customer_name')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->orderBy('orders.id', 'DESC');

        if ($barangay !== '') {
            $builder->where('orders.delivery_barangay', $barangay);
        }

        $orders = $builder
            ->get(self::ADMIN_ORDERS_PAGE_SIZE, $offset)
            ->getResultArray();

        // Options for the filter. Structured barangays only, because the flat
        // addresses predating the split cannot be grouped reliably.
        $rows = $db->table('orders')
            ->select('delivery_barangay')
            ->where('delivery_barangay IS NOT NULL', null, false)
            ->where('delivery_barangay !=', '')
            ->distinct()
            ->orderBy('delivery_barangay', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/orders', [
            'title' => 'Orders',
            'orders' => $orders,
            'totalOrders' => $totalOrders,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageSize' => self::ADMIN_ORDERS_PAGE_SIZE,
            'barangays' => array_column($rows, 'delivery_barangay'),
            'activeBarangay' => $barangay,
        ]);
    }

    /**
     * Single-order detail view: receipt items, customer contact, delivery
     * facts, and the same one-click status controls as the table.
     *
     * CI4 passes captured segments only to Closure handlers, so the
     * reference is read from the URI. Segment 3 is absolute even inside
     * the admin group: /admin/orders/{reference}.
     */
    public function orderShow()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        $reference = (string) $this->request->getUri()->getSegment(3);
        $db        = \Config\Database::connect();

        $order = $db->table('orders')
            ->select('orders.*, users.name AS customer_name, users.email AS customer_email')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->where('orders.reference', $reference)
            ->get()
            ->getRowArray();

        if ($order === null) {
            // Same handling as orderStatus(): a stale reference lands the
            // admin back on the table with an explanation.
            return redirect()->to('/admin/orders')->with('error', 'Order not found.');
        }

        $items = $db->table('order_items')
            ->where('order_id', $order['id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Only the next legal step is offered, mirroring the table row.
        $next = match ((string) $order['status']) {
            'pending'   => ['confirmed', 'Confirm'],
            'confirmed' => ['delivered', 'Mark delivered'],
            default     => null,
        };

        return view('admin/order_view', [
            'title' => (string) $order['reference'],
            'order' => $order,
            'items' => $items,
            'next'  => $next,
        ]);
    }

    /**
     * Move an order through its lifecycle.
     *
     * pending -> confirmed -> delivered, with cancelled as the off-ramp.
     * Cancelling releases the stock that checkout consumed, because the sale
     * did not happen. Delivered orders are terminal: restocking one would
     * credit inventory for bags that physically left the shop.
     */
    public function orderStatus($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        // CI4 passes captured segments only to Closure handlers, so the id
        // is read from the URI. Segment 3 is absolute even inside the group.
        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));

        // Table actions submit only the list state, never an arbitrary return
        // URL, so pagination and barangay filtering survive the redirect.
        $listBack = $this->ordersListReturnUrl();

        // The status arrives in a POST body, so it is whitelisted before it
        // ever reaches a query. The whitelist is the helper's canonical list,
        // so a state added there is accepted here with no second edit.
        $status = (string) $this->request->getPost('status');

        if (! in_array($status, orderStatusOptions(), true)) {
            return redirect()->to($listBack)->with('error', 'Unknown order status.');
        }

        $db = \Config\Database::connect();

        // Default landing page, so the catch block always has a target even if
        // the lock query itself is what failed.
        $back = $listBack;
        $restockedProductIds = [];

        try {
            // Lock the order row before reading its state. An admin and a
            // customer (or two admins) can reach this order at the same time;
            // without the lock both read the old status and both restock it,
            // crediting inventory twice for one cancellation.
            $db->transException(true)->transStart();

            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();

            if ($order === null) {
                $db->transRollback();

                return redirect()->to($listBack)->with('error', 'Order not found.');
            }

            // Actions posted from the detail page carry return=detail so the
            // admin lands back on that order. Table actions return to their
            // submitted page and barangay filter.
            $back = $this->request->getPost('return') === 'detail'
                ? '/admin/orders/' . rawurlencode((string) $order['reference'])
                : $listBack;

            if ($order['status'] === $status) {
                $db->transRollback();

                return redirect()->to($back)
                    ->with('success', $order['reference'] . ' is already ' . $status . '.');
            }

            if ($order['status'] === 'delivered' && $status === 'cancelled') {
                $db->transRollback();

                return redirect()->to($back)
                    ->with('error', 'Delivered orders cannot be cancelled.');
            }

            // Only pending or confirmed orders still hold unshipped stock.
            $restock = $status === 'cancelled'
                && in_array($order['status'], ['pending', 'confirmed'], true);

            $updatedAt = date('Y-m-d H:i:s');
            $update = ['status' => $status, 'updated_at' => $updatedAt];

            // Realized-sales reporting needs the first delivered transition.
            // Same-status transitions return above, so this can only run on a
            // real delivery and will not rewrite the timestamp later.
            if ($status === 'delivered' && empty($order['delivered_at'])) {
                $update['delivered_at'] = $updatedAt;
            }

            $db->table('orders')->where('id', $id)->update($update);

            // The alert is part of the same transaction: a failed insert
            // rolls the status back rather than promising a change that did
            // not survive. Same-status submissions return above, so this
            // cannot duplicate on a double submit.
            if (in_array($status, ['confirmed', 'delivered', 'cancelled'], true)) {
                service('notifications')->notifyOrderStatus(
                    (int) $order['user_id'],
                    (string) $order['reference'],
                    $status
                );
            }

            if ($restock) {
                $items = $db->table('order_items')
                    ->select('product_id, qty')
                    ->where('order_id', $id)
                    ->get()
                    ->getResultArray();

                foreach ($items as $item) {
                    // A hard-deleted product has no row left to restock.
                    if ($item['product_id'] === null) {
                        continue;
                    }

                    // Increment in SQL, not read-modify-write, so a concurrent
                    // order cannot clobber the restored count.
                    $db->query(
                        'UPDATE products SET stock = stock + ? WHERE id = ?',
                        [(int) $item['qty'], (int) $item['product_id']]
                    );
                    $restockedProductIds[] = (int) $item['product_id'];
                }
            }

            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('critical', 'Order status change failed: ' . $e->getMessage()
                . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());

            return redirect()->to($back)
                ->with('error', 'Could not update the order. Please try again.');
        }

        foreach (array_unique($restockedProductIds) as $productId) {
            service('productCatalogSync')->syncProductSafely($productId);
        }

        $message = $order['reference'] . ' marked ' . $status . '.';
        if ($restock) {
            $message .= ' Stock returned to the catalog.';
        }

        return redirect()->to($back)->with('success', $message);
    }

    public function users()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        $rows = \Config\Database::connect()->table('users')
            ->select('id, name, email, created_at, is_admin, contact_number, delivery_address')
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
                'contact_number' => $row['contact_number'] ?? '',
                'delivery_address' => $row['delivery_address'] ?? '',
            ];
        }, $rows);

        return view('admin/users', ['title' => 'Users', 'users' => $users]);
    }

    public function userEdit($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        helper('catalog');

        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $user = \Config\Database::connect()->table('users')
            ->select('id, name, email, is_admin, contact_number, delivery_address, '
                . 'delivery_house, delivery_street, delivery_barangay, delivery_city, delivery_landmark, created_at')
            ->where('id', $id)->get()->getRowArray();

        if ($user === null) {
            return redirect()->to('/admin/users')->with('error', 'User not found.');
        }

        return view('admin/user_form', [
            'title' => 'Edit User', 'user' => $user, 'errors' => [], 'old' => [],
            'action' => base_url('admin/users/' . $id),
        ]);
    }

    public function userUpdate($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        helper('catalog');

        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $db = \Config\Database::connect();
        $user = $db->table('users')
            ->select('id, name, email, is_admin, contact_number, delivery_address, '
                . 'delivery_house, delivery_street, delivery_barangay, delivery_city, delivery_landmark, created_at')
            ->where('id', $id)->get()->getRowArray();

        if ($user === null) {
            return redirect()->to('/admin/users')->with('error', 'User not found.');
        }

        $name = trim((string) $this->request->getPost('name'));
        $email = trim((string) $this->request->getPost('email'));
        $contact = trim((string) $this->request->getPost('contact_number'));
        $role = (string) $this->request->getPost('role');
        $password = (string) $this->request->getPost('password');
        $address = [
            'delivery_house' => trim((string) $this->request->getPost('delivery_house')),
            'delivery_street' => trim((string) $this->request->getPost('delivery_street')),
            'delivery_barangay' => trim((string) $this->request->getPost('delivery_barangay')),
            'delivery_city' => trim((string) $this->request->getPost('delivery_city')),
            'delivery_landmark' => trim((string) $this->request->getPost('delivery_landmark')),
        ];

        $errors = [];
        if ($name === '') $errors['name'] = 'Name is required.';
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (! in_array($role, ['customer', 'admin'], true)) $errors['role'] = 'Choose a valid role.';
        if ($contact !== '' && ! isValidContactNumber($contact)) {
            $errors['contact_number'] = 'Enter a valid contact number.';
        }
        if ($address['delivery_house'] !== '' && $address['delivery_street'] === '') {
            $errors['delivery_street'] = 'Add the street for the house or unit number.';
        }
        foreach (deliveryFieldLimits() as $field => $limit) {
            if (mb_strlen($address[$field]) > $limit) $errors[$field] = 'Maximum ' . $limit . ' characters.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        if ($db->table('users')->where('email', $email)->where('id !=', $id)->get()->getRow()) {
            $errors['email'] = 'Email already registered.';
        }

        $isSelf = $id === (int) session()->get('user_id');
        if ($isSelf && $role !== 'admin') {
            $errors['role'] = 'You cannot remove your own administrator access.';
        }

        if ($errors !== []) {
            return view('admin/user_form', [
                'title' => 'Edit User', 'user' => $user, 'errors' => $errors,
                'old' => $this->request->getPost(), 'action' => base_url('admin/users/' . $id),
            ]);
        }

        $data = [
            'name' => $name, 'email' => $email,
            'is_admin' => $role === 'admin' ? 1 : 0,
            'contact_number' => $contact === '' ? null : normalizeContactNumber($contact),
            'delivery_address' => formatDeliveryAddress($address) ?: null,
            'delivery_house' => $address['delivery_house'] ?: null,
            'delivery_street' => $address['delivery_street'] ?: null,
            'delivery_barangay' => $address['delivery_barangay'] ?: null,
            'delivery_city' => $address['delivery_city'] ?: null,
            'delivery_landmark' => $address['delivery_landmark'] ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($password !== '') $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);

        $db->table('users')->where('id', $id)->update($data);
        if ($isSelf) session()->set(['user_name' => $name, 'user_email' => $email, 'is_admin' => 1]);

        return redirect()->to('/admin/users')->with('success', $name . ' was updated.');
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
        $db = \Config\Database::connect();
        $db->table('products')->insert($data);
        service('productCatalogSync')->syncProductSafely((int) $db->insertID());

        // A new product created with a badge joins Popular Picks immediately.
        $newProduct = $this->findProduct((int) $db->insertID());
        if ($newProduct !== null) {
            service('notifications')->notifyPopularPick($newProduct);
        }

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
        service('productCatalogSync')->syncProductSafely($id);

        // Compare against the pre-update row so each alert fires only on a
        // real transition: first badge, zero-to-positive stock, lower price.
        $updatedProduct = array_merge($product, $data);
        $updatedProduct['id'] = $id;

        $oldBadge = (string) ($product['badge'] ?? '');
        $newBadge = (string) ($data['badge'] ?? '');

        if ($oldBadge === '' && $newBadge !== '') {
            service('notifications')->notifyPopularPick($updatedProduct);
        }

        if ((int) ($product['stock'] ?? 0) === 0 && (int) ($data['stock'] ?? 0) > 0) {
            service('notifications')->notifyBackInStock($updatedProduct);
        }

        if ((float) ($data['price'] ?? 0) < (float) ($product['price'] ?? 0)) {
            service('notifications')->notifyPriceDrop(
                $updatedProduct,
                (string) ($product['price'] ?? '')
            );
        }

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
        service('productCatalogSync')->syncProductSafely($id);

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
        service('productCatalogSync')->syncProductSafely($id);

        // Restoring a roast re-announces it to previous buyers, but only
        // when it can actually be bought again: live and in stock. A restore
        // with zero stock waits for the stock edit that makes it real.
        $restored = $this->findProduct($id);
        if ($restored !== null) {
            service('notifications')->notifyPopularPick($restored);
            service('notifications')->notifyBackInStock($restored);
        }

        return redirect()->to('/admin/products')
            ->with('success', $product['name'] . ' is back on the storefront.');
    }

    /**
     * Permanently remove an unused, already-retired product.
     *
     * Order items intentionally keep product_id nullable so historical order
     * snapshots survive this operation. Products that appear in order history
     * are still protected here because deleting a real catalog item would make
     * the admin's product history harder to understand. Retire is the normal
     * reversible removal action.
     */
    public function productDelete($id = null)
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }

        $id = (int) ($id ?? $this->request->getUri()->getSegment(3));
        $db = \Config\Database::connect();
        $product = $this->findProduct($id);

        if ($product === null) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        if ((int) ($product['is_active'] ?? 1) === 1) {
            return redirect()->to('/admin/products/' . $id . '/edit')
                ->with('error', 'Retire the product before permanently deleting it.');
        }

        $usedInOrders = $db->table('order_items')
            ->where('product_id', $id)
            ->countAllResults();

        if ($usedInOrders > 0) {
            return redirect()->to('/admin/products/' . $id . '/edit')
                ->with('error', 'This product appears in order history and cannot be permanently deleted. Retire it instead.');
        }

        try {
            $db->transException(true)->transStart();
            $db->table('products')->where('id', $id)->delete();
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('critical', 'Product delete failed: ' . $e->getMessage()
                . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());

            return redirect()->to('/admin/products/' . $id . '/edit')
                ->with('error', 'Could not delete the product. Please try again.');
        }

        // The filename is generated from the product slug, but basename keeps
        // this cleanup constrained to the uploads directory even if old data
        // contains an unexpected value.
        if (! empty($product['image'])) {
            $imagePath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products'
                . DIRECTORY_SEPARATOR . basename((string) $product['image']);
            if (is_file($imagePath)) {
                @unlink($imagePath);
            }
        }

        service('productCatalogSync')->deleteProductSafely($id);

        return redirect()->to('/admin/products')
            ->with('success', $product['name'] . ' was permanently deleted.');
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
