<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {

        // Popular picks are the badged products. With the current catalog that
        // is exactly the three that used to be hardcoded in the view, so the
        // homepage keeps its look while becoming data-driven.
        $products = \Config\Database::connect()
            ->table('products')
            ->select('id, name, slug, description, price, image, roast, badge')
            ->where('badge IS NOT NULL', null, false)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('homepage', ['products' => $products]);
    }

    public function about(): string
    {
        return view('about');
    }

    public function products(): string
    {
        helper('catalog');

        $products = \Config\Database::connect()
            ->table('products')
            ->select('id, name, slug, description, price, image, roast, badge, origin, brew')
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('products', ['products' => $products]);
    }

    public function profile()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }
        if ($this->request->is('post')) {
            return $this->updateProfile();
        }
        $session = session();
        $user = \Config\Database::connect()->table('users')
            ->select('name, email, created_at')
            ->where('id', $session->get('user_id'))->get()->getRow();
        return view('profile', ['user' => $user]);
    }

    private function updateProfile()
    {
        $session = session();
        $userId = $session->get('user_id');
        $name = trim((string) $this->request->getPost('name'));
        $email = trim((string) $this->request->getPost('email'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Name is required';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }

        $db = \Config\Database::connect();

        if (empty($errors)) {
            $taken = $db->table('users')->where('email', $email)
                ->where('id !=', $userId)->get()->getRow();
            if ($taken) {
                $errors['email'] = 'Email already registered';
            }
        }

        $user = $db->table('users')->select('name, email, created_at')
            ->where('id', $userId)->get()->getRow();

        if ($user && $name === $user->name
            && strtolower($email) === strtolower($user->email)) {
            return redirect()->to('/profile')->with('success', 'No changes to save.');
        }

        if (!empty($errors)) {
            return view('profile', ['user' => $user, 'errors' => $errors,
                'old' => $this->request->getPost()]);
        }

        $db->table('users')->where('id', $userId)->update([
            'name'       => $name,
            'email'      => $email,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $session->set(['user_name' => $name, 'user_email' => $email]);

        return redirect()->to('/profile')->with('success', 'Profile updated.');
    }

    public function cart(): string
    {
        helper('catalog');

        $cart  = (array) session()->get('cart', []);
        $lines = [];

        if ($cart !== []) {
            $rows = \Config\Database::connect()->table('products')
                ->select('id, name, description, price, image, roast, stock, is_active')
                ->whereIn('id', array_keys($cart))
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $row['qty'] = max(1, (int) $cart[$row['id']]);
                $row['line_total'] = round((float) $row['price'] * $row['qty'], 2);
                $lines[] = $row;
            }
        }

        return view('cart', ['lines' => $lines, 'totals' => cartTotals($cart)]);
    }

    /**
     * Resolve a cartable product, or null when it is gone, retired or
     * sold out. Every cart write goes through this so stock and the
     * is_active flag are checked in exactly one place.
     *
     * @return array<string, mixed>|null
     */
    private function findCartableProduct(int $productId): ?array
    {
        return \Config\Database::connect()->table('products')
            ->select('id, name, price, stock, is_active')
            ->where('id', $productId)
            ->get()
            ->getRowArray();
    }

    public function cartAdd()
    {
        $productId = (int) $this->request->getPost('product_id');

        // Guests are sent to log in with the intent preserved, so the item
        // lands in their basket the moment they authenticate.
        if (! session()->get('logged_in')) {
            session()->set([
                'pending_add'  => $productId,
                'redirect_url' => '/cart',
            ]);

            return redirect()->to('/login')
                ->with('error', 'Log in to add coffee to your cart.');
        }

        $product = $this->findCartableProduct($productId);

        if ($product === null || (int) $product['is_active'] !== 1) {
            return redirect()->to('/products')
                ->with('error', 'That coffee is no longer available.');
        }

        $cart = (array) session()->get('cart', []);
        $qty  = (int) ($cart[$productId] ?? 0) + 1;

        if ($qty > (int) $product['stock']) {
            return redirect()->to('/cart')
                ->with('error', 'Only ' . (int) $product['stock'] . ' left of ' . $product['name'] . '.');
        }

        $cart[$productId] = $qty;
        session()->set('cart', $cart);

        return redirect()->to('/cart')
            ->with('success', $product['name'] . ' added to your cart.');
    }

    public function cartUpdate()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to view your cart.');
        }

        $productId = (int) $this->request->getPost('product_id');
        $qty       = (int) $this->request->getPost('qty');

        $cart = (array) session()->get('cart', []);
        unset($cart[$productId]);

        if ($qty > 0) {
            $product = $this->findCartableProduct($productId);

            // Clamp to live stock rather than trusting the posted number,
            // and drop the line entirely if the product is gone or retired.
            if ($product !== null && (int) $product['is_active'] === 1 && $qty <= (int) $product['stock']) {
                $cart[$productId] = $qty;
            }
        }

        session()->set('cart', $cart);

        return redirect()->to('/cart');
    }

    public function cartRemove()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to view your cart.');
        }

        $productId = (int) $this->request->getPost('product_id');
        $cart = (array) session()->get('cart', []);
        unset($cart[$productId]);
        session()->set('cart', $cart);

        return redirect()->to('/cart')->with('success', 'Removed from your cart.');
    }

    public function contact(): string
    {
        return view('contact');
    }

    public function login()
    {
        $session = session();
        if ($session->get('logged_in')) {
            return redirect()->to($session->get('is_admin') ? '/admin/overview' : '/');
        }
        if ($this->request->is('post')) {
            return $this->loginPost();
        }
        return view('login');
    }

    private function requireLogin()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to view your profile.');
        }
        return null;
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'You have been logged out.');
    }

    public function signup()
    {
        if ($this->request->is('post')) {
            return $this->signupPost();
        }
        return view('signup');
    }

    private function signupPost()
    {
        $name = $this->request->getPost('name');
        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        $passwordConfirm = $this->request->getPost('password_confirm');

        $errors = [];

        if (empty($name)) {
            $errors['name'] = 'Name is required';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }

        if (empty($password)) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        }

        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            return view('signup', ['errors' => $errors, 'old' => $this->request->getPost()]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('users');

        // Check if email already exists
        $existing = $builder->where('email', $email)->get()->getRow();
        if ($existing) {
            $errors['email'] = 'Email already registered';
            return view('signup', ['errors' => $errors, 'old' => $this->request->getPost()]);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $data = [
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        if ($builder->insert($data)) {
            return redirect()->to('/login')->with('success', 'Account created! Please log in.');
        }

        $errors['general'] = 'Registration failed. Please try again.';
        return view('signup', ['errors' => $errors, 'old' => $this->request->getPost()]);
    }

    private function loginPost()
    {
        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        $errors = [];

        if (empty($email) || empty($password)) {
            $errors['general'] = 'Email and password are required';
        }

        if (!empty($errors)) {
            return view('login', ['errors' => $errors]);
        }

        $db = \Config\Database::connect();
        $user = $db->table('users')->where('email', $email)->get()->getRow();

        if (!$user || !password_verify($password, $user->password_hash)) {
            $errors['general'] = 'Invalid email or password';
            return view('login', ['errors' => $errors]);
        }

        // Set session
        $session = session();
        $session->set([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'is_admin' => (int) ($user->is_admin ?? 0),
            'logged_in' => true,
        ]);

        // Resume an interrupted add-to-cart before the usual landing page,
        // otherwise the customer signs in to find an empty-looking cart.
        if (session()->get('pending_add') !== null) {
            $pending = (int) session()->get('pending_add');
            $target  = (string) session()->get('redirect_url', '/cart');
            session()->remove(['pending_add', 'redirect_url']);

            $product = $this->findCartableProduct($pending);

            if ($product !== null && (int) $product['is_active'] === 1 && (int) $product['stock'] > 0) {
                $cart = (array) session()->get('cart', []);
                $cart[$pending] = min(1 + (int) ($cart[$pending] ?? 0), (int) $product['stock']);
                session()->set('cart', $cart);

                return redirect()->to($target)
                    ->with('success', 'Welcome back, ' . $user->name . '! ' . $product['name'] . ' is in your cart.');
            }

            return redirect()->to($target)->with('success', 'Welcome back, ' . $user->name . '!');
        }

        if (!empty($user->is_admin)) {
            return redirect()->to('/admin/overview')->with('success', 'Welcome back, ' . $user->name . '!');
        }
        return redirect()->to('/')->with('success', 'Welcome back, ' . $user->name . '!');
    }
}