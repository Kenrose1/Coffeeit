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
        return view('cart');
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

        if (!empty($user->is_admin)) {
            return redirect()->to('/admin/overview')->with('success', 'Welcome back, ' . $user->name . '!');
        }
        return redirect()->to('/')->with('success', 'Welcome back, ' . $user->name . '!');
    }
}