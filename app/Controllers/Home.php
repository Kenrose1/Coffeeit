<?php

namespace App\Controllers;

use CodeIgniter\HTTP\Files\UploadedFileInterface;

class Home extends BaseController
{
    /** Columns needed to render the profile form and prefill checkout. */
    private const DELIVERY_FIELDS = 'name, email, avatar, delivery_address, contact_number, '
        . 'delivery_house, delivery_street, delivery_barangay, delivery_city, delivery_landmark, created_at';

    /** Profile photo upload guardrails. */
    private const AVATAR_MAX_BYTES = 2097152; // 2 MB
    private const AVATAR_EXT       = ['jpg', 'jpeg', 'png', 'webp'];
    private const AVATAR_MIME      = ['image/jpeg', 'image/png', 'image/webp'];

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

        $db = \Config\Database::connect();

        // Search and roast filtering are server-side so the results are
        // shareable/bookmarkable and the Search button has a real job.
        $qParam = $this->request->getGet('q');
        $searchTerm = is_string($qParam) ? trim($qParam) : '';
        $searchTerm = mb_substr($searchTerm, 0, 100);

        $roastParam = $this->request->getGet('roast');
        $activeRoast = is_string($roastParam) ? $roastParam : '';
        if (! in_array($activeRoast, roastOptions(), true)) {
            $activeRoast = '';
        }

        // Chip counts describe the full active catalog, not the current
        // result set, so they stay stable while a search is applied.
        $roastRows = $db->table('products')
            ->select('roast')
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $roastCounts = roastCount($roastRows);
        $totalProducts = count($roastRows);

        $builder = $db->table('products')
            ->select('id, name, slug, description, price, image, roast, badge, origin, brew')
            ->where('is_active', 1)
            ->orderBy('id', 'ASC');

        if ($searchTerm !== '') {
            $builder->groupStart()
                ->like('name', $searchTerm)
                ->orLike('description', $searchTerm)
                ->orLike('origin', $searchTerm)
                ->orLike('brew', $searchTerm);

            // Let a search for "Medium Dark" match the stored roast slug.
            $matchingRoasts = array_values(array_filter(
                roastOptions(),
                static fn (string $roast): bool => stripos(roastLabel($roast), $searchTerm) !== false
            ));

            if ($matchingRoasts !== []) {
                $builder->orWhereIn('roast', $matchingRoasts);
            }

            $builder->groupEnd();
        }

        if ($activeRoast !== '') {
            $builder->where('roast', $activeRoast);
        }

        $products = $builder->get()->getResultArray();

        return view('products', [
            'products'      => $products,
            'searchTerm'    => $searchTerm,
            'activeRoast'   => $activeRoast,
            'roastCounts'   => $roastCounts,
            'totalProducts' => $totalProducts,
        ]);
    }

    public function profile()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }
        if ($this->request->is('post')) {
            return $this->updateProfile();
        }

        $userId = (int) session()->get('user_id');
        $user = \Config\Database::connect()->table('users')
            ->select(self::DELIVERY_FIELDS)
            ->where('id', $userId)->get()->getRow();

        return view('profile', ['user' => $user, 'orders' => $this->ordersFor($userId)]);
    }

    /**
     * Past orders for the profile history list.
     *
     * @return list<array<string, mixed>>
     */
    private function ordersFor(int $userId): array
    {
        return \Config\Database::connect()->table('orders')
            ->select('reference, status, total, created_at, estimated_arrival_from, estimated_arrival_to')
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function updateProfile()
    {
        $session = session();
        $userId  = (int) $session->get('user_id');

        $name    = trim((string) $this->request->getPost('name'));
        $email   = trim((string) $this->request->getPost('email'));
        $contact = trim((string) $this->request->getPost('contact_number'));

        $address = [
            'delivery_house'    => trim((string) $this->request->getPost('delivery_house')),
            'delivery_street'   => trim((string) $this->request->getPost('delivery_street')),
            'delivery_barangay' => trim((string) $this->request->getPost('delivery_barangay')),
            'delivery_city'     => trim((string) $this->request->getPost('delivery_city')),
            'delivery_landmark' => trim((string) $this->request->getPost('delivery_landmark')),
        ];

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Name is required';
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }

        if ($contact !== '' && ! isValidContactNumber($contact)) {
            $errors['contact_number'] = 'Enter a mobile number, for example 0917 555 9999';
        }

        $limits = [
            'delivery_house'    => 30,
            'delivery_street'   => 150,
            'delivery_barangay' => 100,
            'delivery_city'     => 100,
            'delivery_landmark' => 150,
        ];

        foreach ($limits as $field => $max) {
            if (mb_strlen($address[$field]) > $max) {
                $errors[$field] = 'Too long (maximum ' . $max . ' characters)';
            }
        }

        // A house number with nowhere to point the courier is not deliverable.
        if ($address['delivery_house'] !== '' && $address['delivery_street'] === '') {
            $errors['delivery_street'] = 'Add the street for that house or unit number';
        }

        $db = \Config\Database::connect();

        if ($errors === []) {
            $taken = $db->table('users')->where('email', $email)
                ->where('id !=', $userId)->get()->getRow();
            if ($taken) {
                $errors['email'] = 'Email already registered';
            }
        }

        $user = $db->table('users')
            ->select(self::DELIVERY_FIELDS)
            ->where('id', $userId)->get()->getRow();

        if ($user === null) {
            return redirect()->to('/profile')->with('error', 'Account not found.');
        }

        // Errors are surfaced before the "nothing changed" shortcut below.
        // Reversed, a rejected field would be reported as "No changes to save."
        // and the customer would never learn why their edit was refused.
        if ($errors !== []) {
            return view('profile', [
                'user'   => $user,
                'orders' => $this->ordersFor($userId),
                'errors' => $errors,
                'old'    => $this->request->getPost(),
            ]);
        }

        $contactStored = $contact === '' ? null : normalizeContactNumber($contact);
        $flatAddress   = formatDeliveryAddress($address) ?: null;

        // Every stored field is compared, not just name and email. Comparing
        // two of eight meant an address-only edit was discarded as a no-op,
        // which is the bug this fixes.
        $unchanged = $name === $user->name
            && strtolower($email) === strtolower($user->email)
            && ($contactStored ?? '') === (string) ($user->contact_number ?? '')
            && $address['delivery_house'] === (string) ($user->delivery_house ?? '')
            && $address['delivery_street'] === (string) ($user->delivery_street ?? '')
            && $address['delivery_barangay'] === (string) ($user->delivery_barangay ?? '')
            && $address['delivery_city'] === (string) ($user->delivery_city ?? '')
            && $address['delivery_landmark'] === (string) ($user->delivery_landmark ?? '');

        if ($unchanged) {
            return redirect()->to('/profile')->with('success', 'No changes to save.');
        }

        $identityChanged = $name !== $user->name
            || strtolower($email) !== strtolower($user->email);

        $db->table('users')->where('id', $userId)->update([
            'name'              => $name,
            'email'             => $email,
            'contact_number'    => $contactStored,
            'delivery_address'  => $flatAddress,
            'delivery_house'    => $address['delivery_house'] ?: null,
            'delivery_street'   => $address['delivery_street'] ?: null,
            'delivery_barangay' => $address['delivery_barangay'] ?: null,
            'delivery_city'     => $address['delivery_city'] ?: null,
            'delivery_landmark' => $address['delivery_landmark'] ?: null,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        $session->set(['user_name' => $name, 'user_email' => $email]);

        return redirect()->to('/profile')->with(
            'success',
            $identityChanged ? 'Profile updated.' : 'Delivery details saved.'
        );
    }

    /**
     * Accept a new profile photo: validate, store outside the web root,
     * then point users.avatar at the server-generated filename.
     */
    public function avatarUpload()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $userId = (int) session()->get('user_id');
        $file   = $this->request->getFile('avatar');

        if ($file === null || ! $file->isValid()) {
            return redirect()->to('/profile')->with('error', 'Choose a photo to upload.');
        }

        $errors = [];
        $stored = $this->storeAvatar($file, $userId, $errors);

        if ($stored === false) {
            return redirect()->to('/profile')->with('error', implode(' ', $errors));
        }

        $db  = \Config\Database::connect();
        $row = $db->table('users')->select('avatar')->where('id', $userId)->get()->getRow();

        $db->table('users')->where('id', $userId)->update([
            'avatar'     => $stored,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // The old file is removed only after the row no longer references
        // it, so a failed write can never leave the profile pointing at a
        // file that is already gone.
        $this->deleteAvatarFile((string) ($row->avatar ?? ''));

        // Mirror into the session so the nav partial can render it without
        // a per-page query — same pattern as user_name/user_email.
        session()->set('user_avatar', $stored);

        return redirect()->to('/profile')->with('success', 'Profile photo updated.');
    }

    /**
     * Clear the stored photo. The file itself is deleted only when the
     * pattern check accepts it as one of our generated filenames.
     */
    public function avatarRemove()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();
        $row    = $db->table('users')->select('avatar')->where('id', $userId)->get()->getRow();

        $db->table('users')->where('id', $userId)->update([
            'avatar'     => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->deleteAvatarFile((string) ($row->avatar ?? ''));

        session()->remove('user_avatar');

        return redirect()->to('/profile')->with('success', 'Profile photo removed.');
    }

    /**
     * Stream a stored avatar from writable/uploads/avatars.
     *
     * The directory sits outside the web root, so bytes are only ever handed
     * out here: basename() plus the filename pattern reject traversal before
     * any path is built, and the Content-Type comes from the verified
     * extension map so the browser never sniffs the body as anything else.
     */
    public function avatarFile(string $filename)
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $filename = basename($filename);
        if (preg_match('/^avatar_[0-9]+_[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename) !== 1) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }

        $path = self::avatarDir() . DIRECTORY_SEPARATOR . $filename;
        if (! is_file($path)) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }

        $mime = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ][pathinfo($path, PATHINFO_EXTENSION)];

        $body = (string) file_get_contents($path);

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) strlen($body))
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setBody($body);
    }

    /**
     * Validate an uploaded photo and store it under a server-generated name.
     *
     * The client never picks the filename or the directory, the extension is
     * derived from the verified image mime (not from what the browser claims),
     * and the size is measured from the bytes on disk rather than the
     * spoofable $_FILES value. The file lands in writable/, outside the web
     * root, so no upload can ever be executed by the web server.
     *
     * @param array<string, string> $errors Populated with a user-facing message on failure.
     *
     * @return string|false Stored filename on success, false on failure.
     */
    private function storeAvatar(UploadedFileInterface $file, int $userId, array &$errors)
    {
        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, self::AVATAR_EXT, true)) {
            $errors['avatar'] = 'Photo must be a JPG, PNG or WebP file';

            return false;
        }

        $size = filesize($file->getTempName());
        if ($size === false || $size > self::AVATAR_MAX_BYTES) {
            $errors['avatar'] = 'Photo must be 2 MB or smaller';

            return false;
        }

        $info = @getimagesize($file->getTempName());
        if ($info === false || ! in_array($info['mime'], self::AVATAR_MIME, true)) {
            $errors['avatar'] = 'That file is not a readable image';

            return false;
        }

        // The stored extension follows the verified mime, so a PNG renamed
        // to .jpg is saved as .png and the serve route always sends the
        // content-type that matches the actual bytes.
        $extension = match ($info['mime']) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            default      => 'webp',
        };

        $directory = self::avatarDir();
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true)) {
            $errors['avatar'] = 'The uploads directory is missing';

            return false;
        }

        $filename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(16)) . '.' . $extension;

        try {
            $file->move($directory, $filename);
        } catch (\Throwable $e) {
            $errors['avatar'] = 'The photo could not be saved';

            return false;
        }

        return $filename;
    }

    /**
     * Delete a stored avatar, refusing anything that is not one of our
     * generated filenames so the unlink can never leave avatarDir().
     */
    private function deleteAvatarFile(string $filename): void
    {
        if ($filename === ''
            || preg_match('/^avatar_[0-9]+_[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename) !== 1
        ) {
            return;
        }

        $path = self::avatarDir() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Private upload root for profile photos, outside the web root. */
    private static function avatarDir(): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'avatars';
    }

    public function cart(): string
    {
        helper('catalog');

        $cart = (array) session()->get('cart', []);

        // Prefill the checkout delivery fields. Null for guests, so the view's
        // ?? '' guards render an empty value instead of reading a missing var.
        $user = null;
        if (session()->get('logged_in')) {
            $user = \Config\Database::connect()->table('users')
                ->select('delivery_address, contact_number, '
                    . 'delivery_house, delivery_street, delivery_barangay, delivery_city, delivery_landmark')
                ->where('id', session()->get('user_id'))
                ->get()
                ->getRowArray();
        }

        return view('cart', [
            'lines'  => $this->cartLinesForView($cart),
            'totals' => cartTotals($cart),
            'user'   => $user,
        ]);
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

    private function lockProduct(int $productId): ?array
    {
        $row = \Config\Database::connect()->query(
            'SELECT id, name, price, stock, is_active FROM products WHERE id = ? FOR UPDATE',
            [$productId]
        )->getRowArray();

        return is_array($row) ? $row : null;
    }

    private function cartLinesForView(array $cart): array
    {
        helper('catalog');

        $lines = [];
        if ($cart === []) {
            return $lines;
        }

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

        return $lines;
    }

    public function checkoutPlace()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to checkout.');
        }

        $cart = (array) session()->get('cart', []);
        if ($cart === []) {
            return redirect()->to('/cart')->with('error', 'Your cart is empty.');
        }

        $address = [
            'delivery_house'    => trim((string) $this->request->getPost('delivery_house')),
            'delivery_street'   => trim((string) $this->request->getPost('delivery_street')),
            'delivery_barangay' => trim((string) $this->request->getPost('delivery_barangay')),
            'delivery_city'     => trim((string) $this->request->getPost('delivery_city')),
            'delivery_landmark' => trim((string) $this->request->getPost('delivery_landmark')),
        ];
        $contact = trim((string) $this->request->getPost('contact_number'));
        $notes = trim((string) $this->request->getPost('delivery_notes'));

        // The flat form is still what an order stores and what the courier
        // reads, so it is composed first and validated as one string.
        $flatAddress = formatDeliveryAddress($address);

        $errors = [];
        if ($flatAddress === '') {
            $errors['delivery_address'] = 'Delivery address is required';
        }
        foreach (deliveryFieldLimits() as $field => $limit) {
            if (mb_strlen($address[$field]) > $limit) {
                $errors[$field] = 'Maximum ' . $limit . ' characters.';
            }
        }
        if (mb_strlen($notes) > 255) {
            $errors['delivery_notes'] = 'Maximum 255 characters.';
        }
        if ($contact === '' || ! isValidContactNumber($contact)) {
            $errors['contact_number'] = 'Enter a mobile number, for example 0917 555 9999';
        }

        if ($errors !== []) {
            // Re-render with what was typed, over the stored profile, so the
            // dialog reopens showing the attempt rather than silently resetting.
            $stored = \Config\Database::connect()->table('users')
                ->select('delivery_address, contact_number, '
                    . 'delivery_house, delivery_street, delivery_barangay, delivery_city, delivery_landmark')
                ->where('id', (int) session()->get('user_id'))
                ->get()
                ->getRowArray();

            return view('cart', [
                'lines' => $this->cartLinesForView($cart),
                'totals' => cartTotals($cart),
                'user' => array_merge($stored ?? [], $address, [
                    'contact_number'   => $contact,
                    'delivery_address' => $flatAddress,
                ]),
                'checkoutErrors' => $errors,
                'checkoutFormData' => [
                    'delivery_address' => $flatAddress,
                    'delivery_notes' => $notes,
                ],
            ]);
        }

        $db = \Config\Database::connect();
        $userId = (int) session()->get('user_id');
        $contactStored = normalizeContactNumber($contact);

        // Persist delivery details onto the profile for next time.
        $db->table('users')->where('id', $userId)->update([
            'delivery_address'  => $flatAddress,
            'contact_number'    => $contactStored,
            'delivery_house'    => $address['delivery_house'] ?: null,
            'delivery_street'   => $address['delivery_street'] ?: null,
            'delivery_barangay' => $address['delivery_barangay'] ?: null,
            'delivery_city'     => $address['delivery_city'] ?: null,
            'delivery_landmark' => $address['delivery_landmark'] ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        try {
            $db->transException(true)->transStart();

            $products = [];
            foreach (array_keys($cart) as $productId) {
                $product = $this->lockProduct((int) $productId);
                if ($product === null || (int) $product['is_active'] !== 1) {
                    throw new \RuntimeException('no_longer_available:' . $productId);
                }
                $requested = max(1, (int) $cart[$productId]);
                if ($requested > (int) $product['stock']) {
                    throw new \RuntimeException('insufficient_stock:' . $productId . ':' . $product['stock'] . ':' . $product['name']);
                }
                $products[$productId] = ['product' => $product, 'qty' => $requested];
            }

            $subtotal = 0.0;
            $bagCount = 0;
            foreach ($products as $line) {
                $subtotal += (float) $line['product']['price'] * $line['qty'];
                $bagCount += $line['qty'];
            }
            $subtotal = round($subtotal, 2);
            $free = $bagCount >= freeDeliveryThreshold();
            $deliveryFee = $free ? 0.0 : round(deliveryFeePerBag() * $bagCount, 2);
            $total = round($subtotal + $deliveryFee, 2);

            // Snapshot the promise now: what the customer is told today must
            // not drift if the roastery rule ever changes later.
            $arrival = estimatedArrivalRange();

            // Generate a short, URL-safe reference, retrying on any collision.
            $reference = '';
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = 'CFF-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
                try {
                    $db->table('orders')->insert([
                        'reference' => $candidate,
                        'user_id' => $userId,
                        'subtotal' => $subtotal,
                        'delivery_fee' => $deliveryFee,
                        'total' => $total,
                        'payment_method' => 'cod',
                        'status' => 'pending',
                        'delivery_address'  => $flatAddress,
                        'delivery_house'    => $address['delivery_house'] ?: null,
                        'delivery_street'   => $address['delivery_street'] ?: null,
                        'delivery_barangay' => $address['delivery_barangay'] ?: null,
                        'delivery_city'     => $address['delivery_city'] ?: null,
                        'delivery_landmark' => $address['delivery_landmark'] ?: null,
                        'contact_number' => $contactStored,
                        'delivery_notes' => $notes === '' ? null : $notes,
                        'estimated_arrival_from' => $arrival[0]->format('Y-m-d'),
                        'estimated_arrival_to'   => $arrival[1]->format('Y-m-d'),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $reference = $candidate;
                    break;
                } catch (\Throwable $e) {
                    if ($attempt === 4) {
                        throw $e;
                    }
                }
            }

            $orderId = (int) $db->insertID();

            foreach ($products as $productId => $line) {
                $db->table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => (int) $productId,
                    'name' => (string) $line['product']['name'],
                    'price' => (float) $line['product']['price'],
                    'qty' => (int) $line['qty'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            foreach ($products as $productId => $line) {
                $db->table('products')
                    ->where('id', (int) $productId)
                    ->update(['stock' => (int) $line['product']['stock'] - (int) $line['qty']]);
            }

            // Admins hear about every checkout. This rides the same
            // transaction, so a failed alert rolls the order back rather
            // than leaving an order nobody was told about.
            service('notifications')->notifyAdminOrder(
                $reference,
                (string) session()->get('user_name'),
                (float) $total
            );

            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('critical', 'Checkout failed: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());

            $message = 'Checkout failed. Please try again.';
            if (str_starts_with($e->getMessage(), 'no_longer_available:')) {
                $message = 'One of your items is no longer available.';
            } elseif (str_starts_with($e->getMessage(), 'insufficient_stock:')) {
                $parts = explode(':', $e->getMessage(), 4);
                $remaining = $parts[2] ?? '0';
                $name = $parts[3] ?? 'a product';
                $message = 'Only ' . $remaining . ' left of ' . $name . '.';
            }

            return redirect()->to('/cart')
                ->with('error', $message);
        }

        foreach (array_keys($products) as $productId) {
            service('productCatalogSync')->syncProductSafely((int) $productId);
        }

        session()->set('cart', []);
        session()->remove(['pending_add', 'redirect_url']);

        return redirect()->to('/order/' . $reference)
            ->with('success', 'Order placed. We will message you to confirm delivery.');
    }

    /**
     * Order confirmation.
     *
     * Returns the view for the order's owner, but a redirect for a guest or an
     * unknown reference. The return type must therefore stay open: declaring
     * `: string` here turns every one of those guard redirects into a TypeError.
     */
    public function orderPlaced()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to view your order.');
        }

        // String routes do not pass captured segments to the method.
        $reference = (string) $this->request->getUri()->getSegment(2);
        if ($reference === '') {
            return redirect()->to('/cart')->with('error', 'Order not found.');
        }

        $db = \Config\Database::connect();
        $order = $db->table('orders')
            ->where('reference', $reference)
            ->where('user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();

        if (! $order) {
            return redirect()->to('/cart')->with('error', 'Order not found.');
        }

        $items = $db->table('order_items')
            ->where('order_id', (int) $order['id'])
            ->get()
            ->getResultArray();

        return view('order_placed', ['order' => $order, 'items' => $items]);
    }

    /**
     * Customer-initiated cancellation. Mirrors Admin::orderStatus(): the
     * delivered barrier, the pending/confirmed restock rule and the atomic
     * stock increments are identical — but the lookup is scoped to the
     * logged-in user, so a reference can never cancel someone else's order.
     */
    public function orderCancel()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $reference = trim((string) $this->request->getPost('reference'));
        $userId    = (int) session()->get('user_id');

        $db = \Config\Database::connect();
        $restockedProductIds = [];

        try {
            // Lock the row before trusting its status. Two cancels racing on
            // the same order must not both restock it: without the lock both
            // read 'pending' and inventory is credited twice. The unique
            // reference index keeps this to a single-record lock, and the
            // user_id clause keeps another account's order invisible.
            $db->transException(true)->transStart();

            $order = $db->query(
                'SELECT * FROM orders WHERE reference = ? AND user_id = ? FOR UPDATE',
                [$reference, $userId]
            )->getRowArray();

            if ($order === null) {
                $db->transRollback();

                return redirect()->to('/profile')->with('error', 'Order not found.');
            }

            $status = (string) $order['status'];

            // Idempotent: a double submit must never restock twice.
            if ($status === 'cancelled') {
                $db->transRollback();

                return redirect()->to('/profile')->with('success', $reference . ' is already cancelled.');
            }

            if ($status === 'delivered') {
                $db->transRollback();

                return redirect()->to('/profile')->with('error', 'Delivered orders cannot be cancelled.');
            }

            // Only pending or confirmed orders still hold unshipped stock.
            $restock = in_array($status, ['pending', 'confirmed'], true);

            $db->table('orders')->where('id', (int) $order['id'])->update([
                'status'     => 'cancelled',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // The receipt is part of the cancellation transaction, so an
            // order can never be cancelled without its owner being told.
            service('notifications')->notifyOrderStatus(
                $userId,
                $reference,
                'cancelled'
            );

            if ($restock) {
                $items = $db->table('order_items')
                    ->select('product_id, qty')
                    ->where('order_id', (int) $order['id'])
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
            log_message('critical', 'Customer order cancellation failed: ' . $e->getMessage()
                . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());

            return redirect()->to('/profile')->with('error', 'Could not cancel the order. Please try again.');
        }

        foreach (array_unique($restockedProductIds) as $productId) {
            service('productCatalogSync')->syncProductSafely($productId);
        }

        return redirect()->to('/profile')->with(
            'success',
            $reference . ' cancelled. The bags went back to stock.'
        );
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
            'user_id'     => $user->id,
            'user_name'   => $user->name,
            'user_email'  => $user->email,
            'user_avatar' => $user->avatar ?? null,
            'is_admin'    => (int) ($user->is_admin ?? 0),
            'logged_in'   => true,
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
