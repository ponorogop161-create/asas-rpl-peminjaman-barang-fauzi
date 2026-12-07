
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Memeriksa apakah pengguna sudah login.
 */
function wajib_login()
{
    if (!isset($_SESSION['id_user'])) {
        header("Location: " . BASE_URL . "index.php");
        exit;
    }
}

/**
 * Memeriksa role pengguna.
 */
function wajib_role($role)
{
    wajib_login();

    if ($_SESSION['role'] !== $role) {
        header("Location: " . BASE_URL . "index.php");
        exit;
    }
}

/**
 * Pembatasan akses berdasarkan role.
 */
function wajib_admin()
{
    wajib_role('admin');
}

function wajib_petugas()
{
    wajib_role('petugas');
}

function wajib_peminjam()
{
    wajib_role('peminjam');
}

/**
 * Mengarahkan pengguna ke dashboard sesuai role.
 */
function arahkan_dashboard()
{
    if (!isset($_SESSION['role'])) {
        header("Location: " . BASE_URL . "index.php");
        exit;
    }

    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: " . BASE_URL . "admin/dashboard.php");
            break;

        case 'petugas':
            header("Location: " . BASE_URL . "petugas/dashboard.php");
            break;

        case 'peminjam':
            header("Location: " . BASE_URL . "peminjam/dashboard.php");
            break;

        default:
            session_destroy();
            header("Location: " . BASE_URL . "index.php");
            break;
    }

    exit;
}
