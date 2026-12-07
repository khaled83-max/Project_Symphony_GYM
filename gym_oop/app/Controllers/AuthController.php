<?php
// ============================================================
//  GymPulse OOP — AuthController
//  Handles login, register, logout.
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\UserModel;

class AuthController extends Controller
{
    private UserModel $users;

    public function __construct()
    {
        Session::start();
        $this->users = new UserModel();
    }

    // ---- Pages -----------------------------------------------

    public function showLogin(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirect('dashboard.php');
        }
        $this->render('user/login', ['pageTitle' => 'Login', 'activePage' => 'login']);
    }

    public function showRegister(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirect('dashboard.php');
        }
        $this->render('user/register', ['pageTitle' => 'Register', 'activePage' => 'register']);
    }

    // ---- Actions ---------------------------------------------

    public function login(): void
    {
        $email    = trim($this->post('email'));
        $password = $this->post('password');

        $user = $this->users->authenticate($email, $password);

        if (!$user) {
            Session::flash('error', 'Invalid email or password.');
            $this->redirect('login.php');
        }

        Session::loginUser($user);

        if ($user['role'] === 'admin') {
            $this->redirect('admin/dashboard.php');
        } else {
            $this->redirect('dashboard.php');
        }
    }

    public function register(): void
    {
        $result = $this->users->register(
            trim($this->post('name')),
            trim($this->post('email')),
            $this->post('password'),
            $this->post('confirm')
        );

        if (isset($result['error'])) {
            Session::flash('error', $result['error']);
            $this->redirect('register.php');
        }

        Session::flash('success', 'Account created! Please log in.');
        $this->redirect('login.php');
    }

    public function logout(): void
    {
        Session::destroy();
        $this->redirect('login.php');
    }
}
