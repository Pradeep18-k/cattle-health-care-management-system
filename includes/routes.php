<?php
/**
 * Shared routing helpers for the front-controller setup.
 *
 * All browser-visible navigation should point to the app root with a `page`
 * parameter. Internal PHP files are loaded only by the root index.php router.
 */

const APP_BASE = '/cattlev2';

function app_url(string $path = ''): string
{
    return APP_BASE . '/' . ltrim($path, '/');
}

function route_url(string $page = '', array $params = []): string
{
    $query = $params;

    if ($page !== '') {
        $query = ['page' => $page] + $query;
    }

    $url = app_url();

    if (!empty($query)) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
}

function current_route(): string
{
    $page = trim((string) ($_GET['page'] ?? ''), '/');

    if ($page !== '') {
        return $page;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $base = rtrim(APP_BASE, '/');

    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    $route = trim($path, '/');

    return $route === 'index.php' ? '' : $route;
}

function redirect_to_route(string $page = '', array $params = []): void
{
    header('Location: ' . route_url($page, $params));
    exit;
}

function default_route_for_role(?string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard',
        'vet' => 'vet/dashboard',
        default => 'farmer/dashboard',
    };
}

function redirect_role_home(?string $role = null): void
{
    redirect_to_route(default_route_for_role($role ?? ($_SESSION['role'] ?? null)));
}
