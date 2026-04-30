<?php
require_once APP_ROOT . '/app/middleware/auth_passenger.php';
require_once APP_ROOT . '/app/middleware/auth_admin.php';
require_once APP_ROOT . '/app/middleware/auth_driver.php';

// ── SETUP ──────────────────────────────────────────────────────────────────
$router->get('/setup', function() {
    $existing = db()->table('admins')->where('email','admin@sakayxpress.com')->get();
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    if (!$existing) {
        db()->table('admins')->insert(['full_name'=>'Super Admin','email'=>'admin@sakayxpress.com','password'=>$hash]);
        echo '<p>Admin created. <a href="'.url('/login').'">Login</a></p>';
    } else {
        echo '<p>Admin exists. <a href="'.url('/login').'">Login</a></p>';
    }
});

// ── LANG SWITCH ────────────────────────────────────────────────────────────
$router->get('/lang/{code}', function($code) {
    $allowed = array_keys(SUPPORTED_LANGUAGES);
    if (in_array($code, $allowed)) $_SESSION['lang'] = $code;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('/'))); exit;
});

// ── THEME SWITCH ───────────────────────────────────────────────────────────
$router->get('/theme/{t}', function($t) {
    if (in_array($t, ['light','dark'])) setcookie('theme', $t, time()+31536000, '/');
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('/'))); exit;
});

// ── PUBLIC ─────────────────────────────────────────────────────────────────
$router->get('/',          'app/views/homepage');
$router->get('/login',     'app/views/login');
$router->get('/register',  'app/views/register');

$router->post('/login', function() {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Admin check
    $admin = db()->table('admins')->where('email', $email)->get();
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin'] = $admin;
        unset($_SESSION['passenger'], $_SESSION['driver']);
        header('Location: ' . url('/admin/dashboard')); exit;
    }

    // Driver check
    $driverAcc = db()->table('drivers_account')->where('email', $email)->get();
    if ($driverAcc && password_verify($password, $driverAcc['password'])) {
        $driver = db()->table('driver')->where('driver_id', $driverAcc['driver_id'])->get();
        if ($driver && $driver['status'] === 'active') {
            $_SESSION['driver'] = array_merge($driverAcc, ['full_name' => $driver['full_name'], 'driver_info' => $driver]);
            unset($_SESSION['admin'], $_SESSION['passenger']);
            header('Location: ' . url('/driver/dashboard')); exit;
        }
    }

    // Passenger check
    $passenger = db()->table('passenger')->where('email', $email)->get();
    if ($passenger && $passenger['status'] === 'active' && password_verify($password, $passenger['password'])) {
        $_SESSION['passenger'] = $passenger;
        unset($_SESSION['admin'], $_SESSION['driver']);
        header('Location: ' . url('/')); exit;
    }

    $_SESSION['flash_error'] = 'Invalid email or password.';
    header('Location: ' . url('/login')); exit;
});

$router->post('/register', function() {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');
    $address    = trim($_POST['address'] ?? '');

    if (!$full_name || !$email || !$password) {
        $_SESSION['flash_error'] = 'Please fill in all required fields.';
        header('Location: ' . url('/register')); exit;
    }
    if (db()->table('passenger')->where('email', $email)->get()) {
        $_SESSION['flash_error'] = 'Email is already registered.';
        header('Location: ' . url('/register')); exit;
    }
    $res = db()->table('passenger')->insert([
        'full_name'  => $full_name,
        'email'      => $email,
        'password'   => password_hash($password, PASSWORD_DEFAULT),
        'contact_no' => $contact_no,
        'address'    => $address,
        'status'     => 'active',
    ]);
    if ($res) {
        $_SESSION['flash_success'] = 'Account created! Please log in.';
        header('Location: ' . url('/login')); exit;
    }
    $_SESSION['flash_error'] = 'Registration failed. Try again.';
    header('Location: ' . url('/register')); exit;
});

$router->get('/logout', function() {
    session_destroy();
    header('Location: ' . url('/login')); exit;
});

// ── BUS TRACKING (AJAX - public) ───────────────────────────────────────────
$router->get('/api/bus-location', function() {
    header('Content-Type: application/json');
    $trip_id = (int)($_GET['trip_id'] ?? 0);
    $trip = db()->table('trip')->where('trip_id', $trip_id)->get();
    if (!$trip) { echo json_encode(['lat'=>null,'lng'=>null]); exit; }
    $bus = db()->table('bus')->where('bus_id', $trip['bus_id'])->get();
    echo json_encode(['lat'=>$bus['current_lat']??null,'lng'=>$bus['current_lng']??null,'updated'=>$bus['last_updated']??null]);
    exit;
});

// ── PASSENGER PROTECTED ────────────────────────────────────────────────────
$router->get('/trips',             'app/views/user/trips')->middleware('auth_passenger');
$router->get('/trips/{id}/seats',  'app/views/user/seat-selection')->middleware('auth_passenger');
$router->get('/trips/{id}/track',  'app/views/user/track-bus')->middleware('auth_passenger');
$router->get('/cart',              'app/views/user/cart')->middleware('auth_passenger');
$router->get('/profile',           'app/views/user/profile')->middleware('auth_passenger');
$router->get('/ticket/{id}',       'app/views/user/ticket')->middleware('auth_passenger');

$router->post('/cart/add', function() {
    $trip_id = (int)($_POST['trip_id'] ?? 0);
    $seat_id = (int)($_POST['seat_id'] ?? 0);
    if (!$trip_id || !$seat_id) {
        $_SESSION['flash_error'] = 'Invalid selection.';
        header('Location: ' . url('/trips')); exit;
    }
    $already = db()->table('booking')->where('seat_id', $seat_id)->where('trip_id', $trip_id)->get();
    if ($already) {
        $_SESSION['flash_error'] = 'That seat is already booked.';
        header('Location: ' . url('/trips/' . $trip_id . '/seats')); exit;
    }
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    foreach ($_SESSION['cart'] as $item) {
        if ($item['trip_id'] == $trip_id && $item['seat_id'] == $seat_id) {
            $_SESSION['flash_error'] = 'Seat already in your cart.';
            header('Location: ' . url('/cart')); exit;
        }
    }
    $_SESSION['cart'][] = ['trip_id' => $trip_id, 'seat_id' => $seat_id];
    $_SESSION['flash_success'] = 'Seat added to cart!';
    header('Location: ' . url('/cart')); exit;
})->middleware('auth_passenger');

$router->get('/cart/remove/{index}', function($index) {
    if (isset($_SESSION['cart'][$index])) {
        array_splice($_SESSION['cart'], (int)$index, 1);
    }
    header('Location: ' . url('/cart')); exit;
})->middleware('auth_passenger');

$router->post('/cart/checkout', function() {
    if (empty($_SESSION['cart'])) {
        $_SESSION['flash_error'] = 'Your cart is empty.';
        header('Location: ' . url('/cart')); exit;
    }
    $passenger_id    = $_SESSION['passenger']['passenger_id'];
    $payment_method  = trim($_POST['payment_method'] ?? 'Cash');
    $proof_image     = null;
    $reference_no    = trim($_POST['reference_no'] ?? '');
    $bank_name       = trim($_POST['bank_name'] ?? '');

    // Handle proof upload
    if (!empty($_FILES['proof_image']['tmp_name'])) {
        $ext  = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
        $fname = 'proof_' . time() . '_' . $passenger_id . '.' . $ext;
        $dest  = APP_ROOT . '/public/uploads/payment_proofs/' . $fname;
        if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $dest)) {
            $proof_image = $fname;
        }
    }

    $is_cash   = ($payment_method === 'Cash');
    // For online payments, set to pending_confirmation until admin confirms
    // For cash, set to unpaid (pay on board)
    $booking_status = $is_cash ? 'unpaid' : 'pending_confirmation';
    $pay_status = $is_cash ? 'pending' : 'pending';

    $last_booking_id = null;
    $pending_bookings = []; // Track online payment bookings for notification
    foreach ($_SESSION['cart'] as $item) {
        $trip = db()->table('trip')->where('trip_id', $item['trip_id'])->get();
        if (!$trip) continue;
        $existing = db()->table('booking')->where('seat_id',$item['seat_id'])->where('trip_id',$item['trip_id'])->get();
        if ($existing) continue;

        $booking_id = db()->table('booking')->insert([
            'passenger_id'   => $passenger_id,
            'seat_id'        => $item['seat_id'],
            'trip_id'        => $item['trip_id'],
            'booking_date'   => date('Y-m-d H:i:s'),
            'payment_status' => $booking_status,
            'total_amount'   => $trip['fare'],
        ]);
        if ($booking_id) {
            db()->table('payment')->insert([
                'booking_id'     => $booking_id,
                'payment_method' => $payment_method,
                'amount'         => $trip['fare'],
                'payment_date'   => date('Y-m-d H:i:s'),
                'status'         => $pay_status,
                'proof_image'    => $proof_image,
                'bank_name'      => $bank_name ?: null,
                'reference_no'   => $reference_no ?: null,
            ]);
            // For online payments, seat stays as 'booked' but needs confirmation
            // For cash, seat is 'booked' and will be 'taken' after payment on board
            db()->table('seat')->where('seat_id', $item['seat_id'])->update(['status' => 'booked']);
            $last_booking_id = $booking_id;
            
            if (!$is_cash) {
                $pending_bookings[] = $booking_id;
            }
        }
    }
    $_SESSION['cart'] = [];
    $_SESSION['last_booking_id'] = $last_booking_id;
    
    if ($is_cash) {
        $_SESSION['flash_success'] = 'Booking confirmed! Pay on board.';
    } else {
        $_SESSION['flash_success'] = 'Booking placed! Awaiting admin payment confirmation (max 3 minutes).';
        $_SESSION['pending_confirmation'] = true;
    }
    header('Location: ' . url('/profile')); exit;
})->middleware('auth_passenger');

$router->post('/profile/update', function() {
    $pid  = $_SESSION['passenger']['passenger_id'];
    $data = [
        'full_name'  => trim($_POST['full_name'] ?? ''),
        'contact_no' => trim($_POST['contact_no'] ?? ''),
        'address'    => trim($_POST['address'] ?? ''),
    ];
    if (!empty($_POST['password'])) {
        $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }
    db()->table('passenger')->where('passenger_id', $pid)->update($data);
    $_SESSION['passenger'] = db()->table('passenger')->where('passenger_id', $pid)->get();
    $_SESSION['flash_success'] = 'Profile updated!';
    header('Location: ' . url('/profile')); exit;
})->middleware('auth_passenger');

// ── DRIVER PORTAL ──────────────────────────────────────────────────────────
$router->get('/driver/dashboard', 'app/views/driver/dashboard')->middleware('auth_driver');
$router->get('/driver/trip/{id}', 'app/views/driver/trip-detail')->middleware('auth_driver');
$router->get('/driver/profile',   'app/views/driver/profile')->middleware('auth_driver');

$router->get('/driver/logout', function() {
    session_destroy();
    header('Location: ' . url('/')); exit;
});

$router->get('/driver/receipt/{id}', 'app/views/driver/receipt')->middleware('auth_driver');

// Driver: Confirm payment for a booking
$router->get('/driver/confirm-payment/{booking_id}', function($booking_id) {
    require_once APP_ROOT . '/app/middleware/auth_driver.php';
    auth_driver();
    
    $booking_id = (int)$booking_id;
    $booking = db()->table('booking')->where('booking_id', $booking_id)->get();
    
    if (!$booking) {
        $_SESSION['flash_error'] = 'Booking not found.';
        header('Location: ' . url('/driver/dashboard')); exit;
    }
    
    // Verify the trip belongs to this driver
    $trip = db()->table('trip')->where('trip_id', $booking['trip_id'])->where('driver_id', $_SESSION['driver']['driver_id'])->get();
    if (!$trip) {
        $_SESSION['flash_error'] = 'Trip not found.';
        header('Location: ' . url('/driver/dashboard')); exit;
    }
    
    // Update payment status to paid
    // confirmed_by is a FK to admins table, so set NULL for driver-confirmed payments
    db()->table('payment')->where('booking_id', $booking_id)->update([
        'status'       => 'paid',
        'confirmed_by' => null,
        'confirmed_at' => date('Y-m-d H:i:s')
    ]);
    
    // Update booking payment status
    db()->table('booking')->where('booking_id', $booking_id)->update(['payment_status' => 'paid']);
    
    $_SESSION['flash_success'] = 'Payment confirmed for booking #' . pad_id($booking_id);
    header('Location: ' . url('/driver/trip/' . $trip['trip_id'])); exit;
});

// Driver: Add walk-in passenger to a seat
$router->post('/driver/add-passenger', function() {
    require_once APP_ROOT . '/app/middleware/auth_driver.php';
    auth_driver();
    
    $trip_id     = (int)($_POST['trip_id'] ?? 0);
    $seat_id     = (int)($_POST['seat_id'] ?? 0);
    $passenger_name  = trim($_POST['passenger_name'] ?? '');
    $passenger_contact = trim($_POST['passenger_contact'] ?? '');
    $passenger_email  = trim($_POST['passenger_email'] ?? '');
    $boarding_point   = trim($_POST['boarding_point'] ?? '');
    
    if (!$trip_id || !$seat_id || !$passenger_name) {
        $_SESSION['flash_error'] = 'Trip, seat, and passenger name are required.';
        header('Location: ' . url('/driver/trip/' . $trip_id)); exit;
    }
    
    // Verify trip belongs to driver
    $trip = db()->table('trip')->where('trip_id', $trip_id)->where('driver_id', $_SESSION['driver']['driver_id'])->get();
    if (!$trip) {
        $_SESSION['flash_error'] = 'Trip not found.';
        header('Location: ' . url('/driver/dashboard')); exit;
    }
    
    // Check if seat is already actively booked (ignore cancelled)
    $existing = db()->table('booking')->where('trip_id', $trip_id)->where('seat_id', $seat_id)->get();
    if ($existing && $existing['payment_status'] !== 'cancelled') {
        $_SESSION['flash_error'] = 'Seat is already occupied.';
        header('Location: ' . url('/driver/trip/' . $trip_id)); exit;
    }
    
    // Get or create passenger
    $passenger = null;
    if ($passenger_email) {
        $passenger = db()->table('passenger')->where('email', $passenger_email)->get();
    }
    if (!$passenger && $passenger_contact) {
        $passenger = db()->table('passenger')->where('contact_no', $passenger_contact)->get();
    }
    
    if (!$passenger) {
        // Create new passenger
        $passenger_id = db()->table('passenger')->insert([
            'full_name'   => $passenger_name,
            'email'       => $passenger_email ?: 'walkin-' . time() . '@sakayxpress.local',
            'contact_no'  => $passenger_contact,
            'address'     => $boarding_point,
            'status'      => 'active',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $passenger = db()->table('passenger')->where('passenger_id', $passenger_id)->get();
    }
    
    // Create booking
    $booking_id = db()->table('booking')->insert([
        'trip_id'         => $trip_id,
        'passenger_id'    => $passenger['passenger_id'],
        'seat_id'         => $seat_id,
        'total_amount'    => $trip['fare'],
        'payment_status'  => 'paid',
        'booking_date'    => date('Y-m-d H:i:s'),
        'boarding_point'  => $boarding_point,
    ]);
    
    // Create payment record
    db()->table('payment')->insert([
        'booking_id'      => $booking_id,
        'amount'          => $trip['fare'],
        'payment_method'  => 'cash',
        'status'          => 'paid',
        'paid_at'         => date('Y-m-d H:i:s'),
    ]);
    
    // Update seat status — driver walk-in = 'taken'
    db()->table('seat')->where('seat_id', $seat_id)->update(['status' => 'taken']);
    
    $_SESSION['flash_success'] = 'Passenger added successfully!';
    $_SESSION['new_booking_id'] = $booking_id; // used to auto-open receipt
    header('Location: ' . url('/driver/trip/' . $trip_id)); exit;
});

// Driver update bus location (AJAX)
// ── Driver cancel booking (AJAX, JSON response) ──
$router->get('/driver/cancel-booking/{booking_id}/{trip_id}', function($booking_id, $trip_id) {
    header('Content-Type: application/json');
    if (!isset($_SESSION['driver'])) {
        echo json_encode(['ok' => false, 'message' => 'Not authenticated']); exit;
    }
    $booking_id = (int)$booking_id;
    $trip_id    = (int)$trip_id;

    // Verify the trip belongs to this driver
    $trip = db()->table('trip')->where('trip_id', $trip_id)->where('driver_id', $_SESSION['driver']['driver_id'])->get();
    if (!$trip) {
        echo json_encode(['ok' => false, 'message' => 'Trip not found or not authorized']); exit;
    }

    // Get the booking
    $booking = db()->table('booking')->where('booking_id', $booking_id)->where('trip_id', $trip_id)->get();
    if (!$booking) {
        echo json_encode(['ok' => false, 'message' => 'Booking not found']); exit;
    }

    // Cancel booking
    db()->table('booking')->where('booking_id', $booking_id)->update(['payment_status' => 'cancelled']);

    // Free the seat
    db()->table('seat')->where('seat_id', $booking['seat_id'])->update(['status' => 'available']);

    // Update payment record if exists
    db()->table('payment')->where('booking_id', $booking_id)->update(['status' => 'cancelled']);

    echo json_encode(['ok' => true, 'message' => 'Booking cancelled successfully']); exit;
});

$router->post('/driver/update-location', function() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['driver'])) { echo json_encode(['ok'=>false]); exit; }
    $lat     = (float)($_POST['lat'] ?? 0);
    $lng     = (float)($_POST['lng'] ?? 0);
    $trip_id = (int)($_POST['trip_id'] ?? 0);
    $trip    = db()->table('trip')->where('trip_id', $trip_id)->get();
    if ($trip) {
        db()->table('bus')->where('bus_id', $trip['bus_id'])->update([
            'current_lat'  => $lat,
            'current_lng'  => $lng,
            'last_updated' => date('Y-m-d H:i:s'),
        ]);
    }
    echo json_encode(['ok'=>true]);
    exit;
})->middleware('auth_driver');

$router->post('/driver/profile/update', function() {
    $id = $_SESSION['driver']['driver_account_id'];
    $data = ['personal_info' => trim($_POST['personal_info'] ?? '')];
    if (!empty($_POST['password'])) $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    db()->table('drivers_account')->where('driver_account_id', $id)->update($data);
    $_SESSION['flash_success'] = 'Profile updated!';
    header('Location: ' . url('/driver/profile')); exit;
})->middleware('auth_driver');

// ── ADMIN PROTECTED ────────────────────────────────────────────────────────
$router->group(['prefix' => 'admin', 'middleware' => 'auth_admin'], function($router) {

    $router->get('/dashboard',      'app/admin/views/dashboard');
    $router->get('/analytics',      'app/admin/views/analytics');
    $router->get('/bookings',       'app/admin/views/bookings');
    $router->get('/payments',       'app/admin/views/payments');
    $router->get('/history',        'app/admin/views/history');
    $router->get('/profile',        'app/admin/views/profile');
    $router->get('/manage-home',    'app/admin/views/manage-home');
    $router->get('/manage-routes',  'app/admin/views/manage-routes');
    $router->get('/manage-users',   'app/admin/views/manage-users');
    $router->get('/manage-buses',   'app/admin/views/manage-buses');
    $router->get('/manage-drivers', 'app/admin/views/manage-drivers');
    $router->get('/manage-trips',   'app/admin/views/manage-trips');

    $router->get('/logout', function() {
        session_destroy();
        header('Location: ' . url('/login')); exit;
    });

    // ── Booking status ──
    $router->get('/bookings/status/{id}/{status}', function($id, $status) {
        $allowed = ['pending_confirmation','unpaid','paid','cancelled','failed'];
        if (in_array($status, $allowed)) {
            db()->table('booking')->where('booking_id', $id)->update(['payment_status' => $status]);
            if ($status === 'cancelled') {
                $b = db()->table('booking')->where('booking_id', $id)->get();
                if ($b) db()->table('seat')->where('seat_id', $b['seat_id'])->update(['status' => 'available']);
            }
            if ($status === 'paid') {
                $b = db()->table('booking')->where('booking_id', $id)->get();
                if ($b) db()->table('payment')->where('booking_id', $id)->update(['status'=>'paid','confirmed_by'=>$_SESSION['admin']['admin_id'],'confirmed_at'=>date('Y-m-d H:i:s')]);
            }
            if ($status === 'failed') {
                $b = db()->table('booking')->where('booking_id', $id)->get();
                if ($b) {
                    db()->table('payment')->where('booking_id', $id)->update(['status'=>'failed','confirmed_by'=>$_SESSION['admin']['admin_id'],'confirmed_at'=>date('Y-m-d H:i:s')]);
                    db()->table('seat')->where('seat_id', $b['seat_id'])->update(['status' => 'available']);
                }
            }
        }
        header('Location: ' . url('/admin/bookings')); exit;
    });

    // ── Payment confirm ──
    $router->get('/payments/confirm/{id}', function($id) {
        $p = db()->table('payment')->where('payment_id', $id)->get();
        if ($p) {
            db()->table('payment')->where('payment_id', $id)->update([
                'status'       => 'paid',
                'confirmed_by' => $_SESSION['admin']['admin_id'],
                'confirmed_at' => date('Y-m-d H:i:s'),
            ]);
            db()->table('booking')->where('booking_id', $p['booking_id'])->update(['payment_status' => 'paid']);
        }
        $_SESSION['flash_success'] = 'Payment confirmed!';
        header('Location: ' . url('/admin/payments')); exit;
    });

    $router->get('/payments/reject/{id}', function($id) {
        db()->table('payment')->where('payment_id', $id)->update(['status' => 'failed']);
        $_SESSION['flash_success'] = 'Payment marked as failed.';
        header('Location: ' . url('/admin/payments')); exit;
    });

    // ── Profile ──
    $router->post('/profile/update', function() {
        $id   = $_SESSION['admin']['admin_id'];
        $data = ['full_name'=>trim($_POST['full_name']??''),'contact_no'=>trim($_POST['contact_no']??'')];
        if (!empty($_POST['password'])) $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        db()->table('admins')->where('admin_id', $id)->update($data);
        $_SESSION['admin'] = db()->table('admins')->where('admin_id', $id)->get();
        $_SESSION['flash_success'] = 'Profile updated!';
        header('Location: ' . url('/admin/profile')); exit;
    });

    // ── Manage Home ──
    $router->post('/manage-home/update', function() {
        $ex = db()->table('homepage_content')->get();
        $d  = [
            'hero_title'    => $_POST['hero_title']    ?? '',
            'hero_subtitle' => $_POST['hero_subtitle'] ?? '',
            'feature1_title'=> $_POST['feature1_title']?? '',
            'feature1_desc' => $_POST['feature1_desc'] ?? '',
            'feature2_title'=> $_POST['feature2_title']?? '',
            'feature2_desc' => $_POST['feature2_desc'] ?? '',
            'feature3_title'=> $_POST['feature3_title']?? '',
            'feature3_desc' => $_POST['feature3_desc'] ?? '',
        ];
        $ex ? db()->table('homepage_content')->where('id',$ex['id'])->update($d)
            : db()->table('homepage_content')->insert($d);
        $_SESSION['flash_success'] = 'Homepage updated!';
        header('Location: ' . url('/admin/manage-home')); exit;
    });

    // ── Routes CRUD ──
    $router->post('/manage-routes/add', function() {
        db()->table('route')->insert([
            'origin'      => trim($_POST['origin']??''),
            'destination' => trim($_POST['destination']??''),
            'distance'    => (float)($_POST['distance']??0),
            'est_time'    => (int)($_POST['est_time']??0),
            'origin_lat'  => (float)($_POST['origin_lat']??0) ?: null,
            'origin_lng'  => (float)($_POST['origin_lng']??0) ?: null,
            'dest_lat'    => (float)($_POST['dest_lat']??0) ?: null,
            'dest_lng'    => (float)($_POST['dest_lng']??0) ?: null,
        ]);
        $_SESSION['flash_success'] = 'Route added!';
        header('Location: ' . url('/admin/manage-routes')); exit;
    });
    $router->post('/manage-routes/update/{id}', function($id) {
        db()->table('route')->where('route_id',$id)->update([
            'origin'      => trim($_POST['origin']??''),
            'destination' => trim($_POST['destination']??''),
            'distance'    => (float)($_POST['distance']??0),
            'est_time'    => (int)($_POST['est_time']??0),
            'origin_lat'  => (float)($_POST['origin_lat']??0) ?: null,
            'origin_lng'  => (float)($_POST['origin_lng']??0) ?: null,
            'dest_lat'    => (float)($_POST['dest_lat']??0) ?: null,
            'dest_lng'    => (float)($_POST['dest_lng']??0) ?: null,
        ]);
        $_SESSION['flash_success'] = 'Route updated!';
        header('Location: ' . url('/admin/manage-routes')); exit;
    });
    $router->get('/manage-routes/delete/{id}', function($id) {
        db()->table('route')->where('route_id',$id)->delete();
        $_SESSION['flash_success'] = 'Route deleted.';
        header('Location: ' . url('/admin/manage-routes')); exit;
    });

    // ── Buses CRUD ──
    $router->post('/manage-buses/add', function() {
        $capacity = (int)($_POST['capacity'] ?? 0);
        $bus_id = db()->table('bus')->insert([
            'bus_no'   => trim($_POST['bus_no']??''),
            'plate_no' => trim($_POST['plate_no']??''),
            'capacity' => $capacity,
            'status'   => trim($_POST['status']??'active'),
        ]);
        if ($bus_id && $capacity > 0) {
            for ($i = 1; $i <= $capacity; $i++) {
                db()->table('seat')->insert(['bus_id'=>$bus_id,'seat_no'=>$i,'status'=>'available']);
            }
        }
        $_SESSION['flash_success'] = "Bus added with $capacity seats!";
        header('Location: ' . url('/admin/manage-buses')); exit;
    });
    $router->post('/manage-buses/update/{id}', function($id) {
        db()->table('bus')->where('bus_id',$id)->update([
            'bus_no'   => trim($_POST['bus_no']??''),
            'plate_no' => trim($_POST['plate_no']??''),
            'capacity' => (int)($_POST['capacity']??0),
            'status'   => trim($_POST['status']??'active'),
        ]);
        $_SESSION['flash_success'] = 'Bus updated!';
        header('Location: ' . url('/admin/manage-buses')); exit;
    });
    $router->get('/manage-buses/delete/{id}', function($id) {
        db()->table('bus')->where('bus_id',$id)->delete();
        $_SESSION['flash_success'] = 'Bus deleted.';
        header('Location: ' . url('/admin/manage-buses')); exit;
    });

    // ── Drivers CRUD ──
    $router->post('/manage-drivers/add', function() {
        $driver_id = db()->table('driver')->insert([
            'full_name'  => trim($_POST['full_name']??''),
            'address'    => trim($_POST['address']??''),
            'contact_no' => trim($_POST['contact_no']??''),
            'license_no' => trim($_POST['license_no']??''),
            'status'     => trim($_POST['status']??'active'),
        ]);
        // Create driver account if email+password provided
        $email    = trim($_POST['email']??'');
        $password = trim($_POST['password']??'');
        if ($driver_id && $email && $password) {
            db()->table('drivers_account')->insert([
                'driver_id'            => $driver_id,
                'email'                => $email,
                'password'             => password_hash($password, PASSWORD_DEFAULT),
                'qualification_status' => trim($_POST['qualification_status']??'active'),
                'created_by_admin_id'  => $_SESSION['admin']['admin_id'],
                'assigned_bus_id'      => (int)($_POST['assigned_bus_id']??0) ?: null,
            ]);
        }
        $_SESSION['flash_success'] = 'Driver added!';
        header('Location: ' . url('/admin/manage-drivers')); exit;
    });
    $router->post('/manage-drivers/update/{id}', function($id) {
        db()->table('driver')->where('driver_id',$id)->update([
            'full_name'  => trim($_POST['full_name']??''),
            'address'    => trim($_POST['address']??''),
            'contact_no' => trim($_POST['contact_no']??''),
            'license_no' => trim($_POST['license_no']??''),
            'status'     => trim($_POST['status']??'active'),
        ]);
        // Update driver account if exists
        $acc = db()->table('drivers_account')->where('driver_id', $id)->get();
        if ($acc) {
            $upd = ['qualification_status' => trim($_POST['qualification_status']??'active')];
            if (!empty($_POST['assigned_bus_id'])) $upd['assigned_bus_id'] = (int)$_POST['assigned_bus_id'];
            if (!empty($_POST['password'])) $upd['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            db()->table('drivers_account')->where('driver_id', $id)->update($upd);
        }
        $_SESSION['flash_success'] = 'Driver updated!';
        header('Location: ' . url('/admin/manage-drivers')); exit;
    });
    $router->get('/manage-drivers/delete/{id}', function($id) {
        db()->table('driver')->where('driver_id',$id)->delete();
        $_SESSION['flash_success'] = 'Driver deleted.';
        header('Location: ' . url('/admin/manage-drivers')); exit;
    });

    // ── Trips CRUD ──
    $router->post('/manage-trips/add', function() {
        db()->table('trip')->insert([
            'bus_id'         => (int)($_POST['bus_id']??0),
            'driver_id'      => (int)($_POST['driver_id']??0),
            'route_id'       => (int)($_POST['route_id']??0),
            'departure_date' => trim($_POST['departure_date']??''),
            'departure_time' => trim($_POST['departure_time']??''),
            'fare'           => (float)($_POST['fare']??0),
            'status'         => trim($_POST['status']??'active'),
        ]);
        $_SESSION['flash_success'] = 'Trip added!';
        header('Location: ' . url('/admin/manage-trips')); exit;
    });
    $router->post('/manage-trips/update/{id}', function($id) {
        db()->table('trip')->where('trip_id',$id)->update([
            'bus_id'         => (int)($_POST['bus_id']??0),
            'driver_id'      => (int)($_POST['driver_id']??0),
            'route_id'       => (int)($_POST['route_id']??0),
            'departure_date' => trim($_POST['departure_date']??''),
            'departure_time' => trim($_POST['departure_time']??''),
            'fare'           => (float)($_POST['fare']??0),
            'status'         => trim($_POST['status']??'active'),
        ]);
        $_SESSION['flash_success'] = 'Trip updated!';
        header('Location: ' . url('/admin/manage-trips')); exit;
    });
    $router->get('/manage-trips/delete/{id}', function($id) {
        db()->table('trip')->where('trip_id',$id)->delete();
        $_SESSION['flash_success'] = 'Trip deleted.';
        header('Location: ' . url('/admin/manage-trips')); exit;
    });

    // ── Users ──
    $router->get('/manage-users/delete/{id}', function($id) {
        db()->table('passenger')->where('passenger_id',$id)->delete();
        $_SESSION['flash_success'] = 'User deleted.';
        header('Location: ' . url('/admin/manage-users')); exit;
    });
    $router->post('/manage-users/status/{id}', function($id) {
        $status = trim($_POST['status'] ?? 'active');
        db()->table('passenger')->where('passenger_id',$id)->update(['status' => $status]);
        $_SESSION['flash_success'] = 'User status updated.';
        header('Location: ' . url('/admin/manage-users')); exit;
    });
});