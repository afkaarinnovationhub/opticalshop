<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Permission;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;

/** Admin: manage staff accounts. */
final class UserController extends Controller
{
    public function index(): void
    {
        $branchFilter = (int) input('branch', Auth::branchId() ?? 0) ?: null;
        $this->view('users/index', [
            'title'    => 'Users',
            'users'    => User::list($branchFilter, input('role') ?: null, input('q') ?: null),
            'branches' => Branch::options(false),
            'filter'   => ['branch' => $branchFilter, 'role' => input('role'), 'q' => input('q')],
        ]);
    }

    public function create(): void
    {
        $this->view('users/form', [
            'title'    => 'New user',
            'user'     => null,
            'branches' => Branch::options(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validated(null);
        $password = (string) $_POST['password'];
        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $data['must_change_password'] = input('must_change_password') ? 1 : 0;
        $data['created_by'] = Auth::id();
        $id = User::create($data);

        AuditLog::log('user.create', 'user', $id, [
            'username' => $data['username'], 'role' => $data['role'], 'branch_id' => $data['branch_id'],
        ]);
        flash('success', 'User created.');
        redirect('/users');
    }

    public function edit(int $id): void
    {
        $user = User::find($id) ?? $this->notFound();
        $this->view('users/form', [
            'title'    => 'Edit user',
            'user'     => $user,
            'branches' => Branch::options(false),
        ]);
    }

    public function update(int $id): void
    {
        $user = User::find($id) ?? $this->notFound();
        $data = $this->validated($id);

        // Safety: never lock the shop out of administration.
        $losingAdmin = $user['role'] === 'admin' && $user['active'] && ($data['role'] !== 'admin' || !$data['active']);
        if ($losingAdmin && User::countActiveAdmins($id) === 0) {
            $this->failValidation(['role' => 'This is the last active admin. Create another admin first.'], "/users/$id/edit");
        }
        if ($id === Auth::id() && !$data['active']) {
            $this->failValidation(['active' => 'You cannot deactivate your own account.'], "/users/$id/edit");
        }

        $changes = AuditLog::diff($user, $data);
        User::update($id, $data);

        if (($_POST['password'] ?? '') !== '') {
            User::setPassword($id, (string) $_POST['password'], (bool) input('must_change_password'));
            $changes['password'] = 'reset';
        }
        if ($changes) {
            AuditLog::log('user.update', 'user', $id, $changes);
        }
        flash('success', 'User updated.');
        redirect('/users');
    }

    private function validated(?int $id): array
    {
        $rules = [
            'full_name' => 'required|max:150',
            'username'  => 'required|max:50|alpha_dash',
            'phone'     => 'phone',
            'role'      => 'required|in:' . implode(',', array_keys(Permission::ROLES)),
            'branch_id' => 'required|integer',
            'password'  => ($id ? '' : 'required|') . 'minlen:8|max:100|confirmed',
        ];
        $v = Validator::make($_POST, $rules, ['branch_id' => 'Branch', 'full_name' => 'Full name']);

        if (!$v->fails()) {
            if (User::usernameExists((string) input('username'), $id)) {
                $v->addError('username', 'This username is already taken.');
            }
            if (!Branch::find((int) input('branch_id'))) {
                $v->addError('branch_id', 'Choose a valid branch.');
            }
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), $id ? "/users/$id/edit" : '/users/create');
        }
        return [
            'full_name' => input('full_name'),
            'username'  => strtolower((string) input('username')),
            'phone'     => input('phone') ?: null,
            'role'      => input('role'),
            'branch_id' => (int) input('branch_id'),
            'active'    => input('active') ? 1 : 0,
        ];
    }
}
