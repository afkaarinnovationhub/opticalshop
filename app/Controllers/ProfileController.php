<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\User;

/** Any logged-in user: change own password. */
final class ProfileController extends Controller
{
    public function password(): void
    {
        $this->view('profile/password', ['title' => 'Change password']);
    }

    public function updatePassword(): void
    {
        $user = Auth::user();
        $v = Validator::make($_POST, [
            'current_password' => 'required',
            'password'         => 'required|minlen:8|max:100|confirmed',
        ], ['password' => 'New password']);

        if (!$v->fails() && !password_verify((string) $_POST['current_password'], $user['password_hash'])) {
            $v->addError('current_password', 'Current password is incorrect.');
        }
        if (!$v->fails() && password_verify((string) $_POST['password'], $user['password_hash'])) {
            $v->addError('password', 'New password must be different from the current one.');
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), '/profile/password');
        }

        User::setPassword((int) $user['id'], (string) $_POST['password'], false);
        Session::regenerate();
        AuditLog::log('user.password_change', 'user', (int) $user['id']);
        flash('success', 'Password changed.');
        redirect('/');
    }
}
