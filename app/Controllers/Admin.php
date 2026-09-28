<?php

namespace App\Controllers;

// Admin panel: logged-in administrators only.
class Admin extends BaseController
{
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
        $userCount = \Config\Database::connect()->table('users')->countAllResults();
        $stats = [
            ['label' => 'Revenue', 'value' => '₱0', 'note' => 'Checkout not live yet'],
            ['label' => 'Orders', 'value' => '0', 'note' => 'No orders placed'],
            ['label' => 'Products', 'value' => '3', 'note' => 'Active listings'],
            ['label' => 'Users', 'value' => (string) $userCount, 'note' => 'Registered accounts'],
        ];

        $activity = [
            ['text' => 'Order system not connected yet. Activity will appear here.', 'time' => 'Not yet'],
            ['text' => 'Product catalog is static. Edits arrive with the functional build.', 'time' => 'Not yet'],
        ];

        return view('admin/overview', ['title' => 'Overview', 'stats' => $stats, 'activity' => $activity]);
    }

    public function products()
    {
        if ($response = $this->requireAdmin()) {
            return $response;
        }
        $products = [
            ['name' => 'Signature House Blend', 'price' => '₱430.00', 'badge' => 'Best Seller', 'badge_class' => 'admin-badge-gold', 'stock' => 'Pending'],
            ['name' => 'Ethiopian Yirgacheffe G1', 'price' => '₱520.00', 'badge' => 'Top Pick', 'badge_class' => 'admin-badge-light', 'stock' => 'Pending'],
            ['name' => 'Highland Drip Bag Bundle', 'price' => '₱380.00', 'badge' => 'New Arrival', 'badge_class' => 'admin-badge-green', 'stock' => 'Pending'],
        ];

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
}
