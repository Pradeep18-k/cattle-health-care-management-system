<?php
/**
 * Front Controller
 *
 * This is the only PHP file that should be opened directly in the browser.
 * It starts the session, decides which internal page is allowed, and then
 * loads that page with require_once so real file paths stay hidden.
 */

session_start();

require_once __DIR__ . '/includes/routes.php';

$publicRoutes = [
    'login' => __DIR__ . '/login.php',
    'register' => __DIR__ . '/register.php',
    'forgot' => __DIR__ . '/forgot.php',
    'verify-otp' => __DIR__ . '/verify-otp.php',
    'reset-password' => __DIR__ . '/reset-password.php',
    'ajax/form_validation' => __DIR__ . '/ajax/form_validation.php',
];

$protectedRoutes = [
    'admin/dashboard' => ['file' => __DIR__ . '/admin/dashboard.php', 'role' => 'admin'],
    'admin/users' => ['file' => __DIR__ . '/admin/users.php', 'role' => 'admin'],
    'admin/doctor_assignments' => ['file' => __DIR__ . '/admin/doctor_assignments.php', 'role' => 'admin'],
    'admin/diagnosis' => ['file' => __DIR__ . '/admin/diagnosis.php', 'role' => 'admin'],
    'admin/vaccinations' => ['file' => __DIR__ . '/admin/vaccinations.php', 'role' => 'admin'],
    'admin/symptoms' => ['file' => __DIR__ . '/admin/symptoms.php', 'role' => 'admin'],
    'admin/circulars' => ['file' => __DIR__ . '/admin/circulars.php', 'role' => 'admin'],

    'farmer/dashboard' => ['file' => __DIR__ . '/farmer/dashboard.php', 'role' => 'owner'],
    'farmer/my_cattle' => ['file' => __DIR__ . '/farmer/my_cattle.php', 'role' => 'owner'],
    'farmer/add_cattle' => ['file' => __DIR__ . '/farmer/add_cattle.php', 'role' => 'owner'],
    'farmer/report_symptoms' => ['file' => __DIR__ . '/farmer/report_symptoms.php', 'role' => 'owner'],
    'farmer/my_requests' => ['file' => __DIR__ . '/farmer/my_requests.php', 'role' => 'owner'],
    'farmer/diagnosis' => ['file' => __DIR__ . '/farmer/diagnosis.php', 'role' => 'owner'],
    'farmer/payments' => ['file' => __DIR__ . '/farmer/payments.php', 'role' => 'owner'],
    'farmer/pay_invoice' => ['file' => __DIR__ . '/farmer/pay_invoice.php', 'role' => 'owner'],
    'farmer/razorpay_callback' => ['file' => __DIR__ . '/farmer/razorpay_callback.php', 'role' => 'owner'],
    'farmer/vaccinations' => ['file' => __DIR__ . '/farmer/vaccinations.php', 'role' => 'owner'],
    'farmer/insurance' => ['file' => __DIR__ . '/farmer/insurance.php', 'role' => 'owner'],
    'farmer/circulars' => ['file' => __DIR__ . '/farmer/circulars.php', 'role' => 'owner'],

    'vet/dashboard' => ['file' => __DIR__ . '/vet/dashboard.php', 'role' => 'vet'],
    'vet/pending_requests' => ['file' => __DIR__ . '/vet/pending_requests.php', 'role' => 'vet'],
    'vet/all_requests' => ['file' => __DIR__ . '/vet/all_requests.php', 'role' => 'vet'],
    'vet/review_request' => ['file' => __DIR__ . '/vet/review_request.php', 'role' => 'vet'],
    'vet/cattle' => ['file' => __DIR__ . '/vet/cattle.php', 'role' => 'vet'],
    'vet/my_diagnoses' => ['file' => __DIR__ . '/vet/my_diagnoses.php', 'role' => 'vet'],
    'vet/vaccinations' => ['file' => __DIR__ . '/vet/vaccinations.php', 'role' => 'vet'],
    'vet/insurance' => ['file' => __DIR__ . '/vet/insurance.php', 'role' => 'vet'],
    'vet/payment_account' => ['file' => __DIR__ . '/vet/payment_account.php', 'role' => 'vet'],
];

$route = current_route();
$isLoggedIn = !empty($_SESSION['user_id']);

if ($route === 'logout') {
    require_once __DIR__ . '/logout.php';
    exit;
}

if (!$isLoggedIn) {
    if ($route === '') {
        // The landing page currently lives here and already uses router-safe links.
        require_once __DIR__ . '/vet/index.php';
        exit;
    }

    // Public pages are loaded through the router so direct PHP paths stay hidden.
    if (isset($publicRoutes[$route])) {
        require_once $publicRoutes[$route];
        exit;
    }

    require_once $publicRoutes['login'];
    exit;
}

if ($route === '' || isset($publicRoutes[$route])) {
    redirect_role_home($_SESSION['role'] ?? null);
}

if (!isset($protectedRoutes[$route])) {
    http_response_code(404);
    echo '<h1>404 - Page Not Found</h1>';
    echo '<p>The requested page is not available.</p>';
    exit;
}

$target = $protectedRoutes[$route];

if (($_SESSION['role'] ?? '') !== $target['role']) {
    redirect_role_home($_SESSION['role'] ?? null);
}

require_once $target['file'];
