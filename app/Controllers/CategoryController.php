<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;
use App\Models\Category;

/** Admin: product categories. Anything in any category can be sold in POS. */
final class CategoryController extends Controller
{
    public function index(): void
    {
        $this->view('categories/index', ['title' => 'Categories', 'categories' => Category::all()]);
    }

    public function store(): void
    {
        $data = $this->validated(null);
        $id = Category::create($data);
        AuditLog::log('category.create', 'category', $id, $data);
        flash('success', 'Category "' . $data['name'] . '" added.');
        redirect('/categories');
    }

    public function update(int $id): void
    {
        $cat = Category::find($id) ?? $this->notFound();
        $data = $this->validated($id);
        Category::update($id, $data);
        $changes = AuditLog::diff($cat, $data);
        if ($changes) {
            AuditLog::log('category.update', 'category', $id, $changes);
        }
        flash('success', 'Category updated.');
        redirect('/categories');
    }

    private function validated(?int $id): array
    {
        $name = trim((string) input('name', ''));
        $prefix = strtoupper(trim((string) input('sku_prefix', '')));
        $error = null;
        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Category name is required (max 100 characters).';
        } elseif (Category::nameExists($name, $id)) {
            $error = "A category named \"$name\" already exists.";
        } elseif (!preg_match('/^[A-Z]{2,6}$/', $prefix)) {
            $error = 'SKU prefix must be 2–6 letters, e.g. WCH.';
        } elseif (Category::prefixExists($prefix, $id)) {
            $error = "SKU prefix $prefix is already used by another category.";
        }
        if ($error) {
            flash('error', $error);
            redirect('/categories');
        }
        return [
            'name'        => $name,
            'sku_prefix'  => $prefix,
            'track_stock' => input('track_stock') ? 1 : 0,
            'is_lens'     => input('is_lens') ? 1 : 0,
            'active'      => $id === null ? 1 : (input('active') ? 1 : 0),
        ];
    }
}
