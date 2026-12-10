<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('auth/login', ['title' => 'Sign in'], 'auth');
    }

    public function login(): void
    {
        $username = (string) input('username', '');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Session::flash('error', 'Enter your username and password.');
            Session::flash('old', ['username' => $username]);
            redirect('/login');
        }

        $error = Auth::attempt($username, $password);
        if ($error !== null) {
            Session::flash('error', $error);
            Session::flash('old', ['username' => $username]);
            redirect('/login');
        }

        $intended = Session::get('intended');
        Session::forget('intended');
        // Only follow local paths
        if (is_string($intended) && $intended !== '' && $intended[0] === '/' && !str_starts_with($intended, '//')) {
            header('Location: ' . $intended);
            exit;
        }
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start();
        Session::flash('success', 'You have been logged out.');
        redirect('/login');
    }
}
