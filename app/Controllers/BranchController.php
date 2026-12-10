<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Branch;

/** Admin: manage branches. */
final class BranchController extends Controller
{
    public function index(): void
    {
        $this->view('branches/index', ['title' => 'Branches', 'branches' => Branch::all()]);
    }

    public function create(): void
    {
        $this->view('branches/form', ['title' => 'New branch', 'branch' => null]);
    }

    public function store(): void
    {
        $data = $this->validated();
        try {
            $logo = Upload::logo('logo');
        } catch (\RuntimeException $e) {
            $this->failValidation(['logo' => $e->getMessage()], '/branches/create');
            return;
        }
        $data['logo_path'] = $logo;
        $data['created_by'] = Auth::id();
        $id = Branch::create($data);
        AuditLog::log('branch.create', 'branch', $id, ['name' => $data['name'], 'code' => $data['code']]);
        flash('success', 'Branch created.');
        redirect('/branches');
    }

    public function edit(int $id): void
    {
        $branch = Branch::find($id) ?? $this->notFound();
        $this->view('branches/form', ['title' => 'Edit branch', 'branch' => $branch]);
    }

    public function update(int $id): void
    {
        $branch = Branch::find($id) ?? $this->notFound();
        $data = $this->validated($id);

        if (!$data['active'] && $branch['active'] && Branch::countActive($id) === 0) {
            $this->failValidation(['active' => 'At least one branch must stay active.'], "/branches/$id/edit");
        }

        try {
            $logo = Upload::logo('logo');
        } catch (\RuntimeException $e) {
            $this->failValidation(['logo' => $e->getMessage()], "/branches/$id/edit");
            return;
        }
        if ($logo) {
            $data['logo_path'] = $logo;
        } elseif (input('remove_logo')) {
            $data['logo_path'] = null;
        }

        Branch::update($id, $data);
        if (array_key_exists('logo_path', $data) && $branch['logo_path'] && $branch['logo_path'] !== $data['logo_path']) {
            Upload::deleteLogo($branch['logo_path']);
        }
        AuditLog::log('branch.update', 'branch', $id, AuditLog::diff($branch, $data));
        flash('success', 'Branch updated.');
        redirect('/branches');
    }

    private function validated(?int $id = null): array
    {
        $_POST['code'] = strtoupper((string) input('code', ''));
        $v = Validator::make($_POST, [
            'name'           => 'required|max:150',
            'code'           => 'required|max:10|alpha_dash',
            'address'        => 'max:255',
            'phone'          => 'phone',
            'phone2'         => 'phone',
            'receipt_footer' => 'max:500',
        ], ['code' => 'Invoice prefix', 'phone2' => 'Second phone']);

        if (!$v->fails() && Branch::codeExists($_POST['code'], $id)) {
            $v->addError('code', 'This invoice prefix is already used by another branch.');
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), $id ? "/branches/$id/edit" : '/branches/create');
        }
        return [
            'name'           => input('name'),
            'code'           => $_POST['code'],
            'address'        => input('address') ?: null,
            'phone'          => input('phone') ?: null,
            'phone2'         => input('phone2') ?: null,
            'receipt_footer' => input('receipt_footer') ?: null,
            'active'         => input('active') ? 1 : 0,
        ];
    }
}
