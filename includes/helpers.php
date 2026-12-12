<?php
// helper funcs to reduce code redundancy

// escapes text so HTML characters cannot break the page or inject scripts.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function peso($amount)
{
    return '&#8369;' . number_format((float) $amount);
}

// marks an <option> as selected when it matches the current filter value.
function selected($current, $value)
{
    return (string) $current === (string) $value ? ' selected' : '';
}

// builds a full site URL starting from BASE_URL (e.g., url('catalog.php') to /bruce-wheels/catalog.php).
function url($path = '')
{
    return BASE_URL . ltrim((string) $path, '/');
}

// checks whether a vehicle photo file actually exists on disk.
function photo_exists($path)
{
    if (!$path) {
        return false;
    }

    return file_exists(ROOT_PATH . '/' . ltrim($path, '/'));
}

// redirects the browser to another page on the site.
function redirect($path)
{
    $target = str_starts_with($path, '/') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

// saves a one-time alert message in the session
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// reads and deletes the one-time alert message.
function get_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Authentication and Role-based access
function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function current_role()
{
    return $_SESSION['role'] ?? null;
}

function is_customer()
{
    return is_logged_in() && current_role() === 'customer';
}

function is_staff_or_admin()
{
    return is_logged_in() && in_array(current_role(), ['staff', 'admin'], true);
}

function is_admin()
{
    return is_logged_in() && current_role() === 'admin';
}
