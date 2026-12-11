<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Services\Stock;

final class ProductController extends Controller
{
    public function index(): void
    {
        $f = [
            'q'        => (string) input('q', ''),
            'category' => (string) input('category', ''),
            'status'   => in_array(input('status'), ['active', 'inactive', 'all'], true) ? input('status') : 'active',
            'stock'    => in_array(input('stock'), ['low', 'out'], true) ? input('stock') : '',
        ];
        [$products, $pager] = Product::list(Auth::branchId(), $f);
        $this->view('products/index', [
            'title'      => 'Products & stock',
            'products'   => $products,
            'pager'      => $pager,
            'f'          => $f,
            'categories' => Category::all(),
        ]);
    }

    public function show(int $id): void
    {
        $p = Product::find($id) ?? $this->notFound('Product not found.');
        [$movements] = Stock::movements(Auth::branchId(), ['product' => $id], 20);
        $this->view('products/show', [
            'title'     => $p['name'],
            'product'   => $p,
            'stock'     => Stock::byBranch($id),
            'movements' => $movements,
        ]);
    }

    public function create(): void
    {
        $this->view('products/form', [
            'title'      => 'New product',
            'product'    => null,
            'categories' => Category::all(true),
            'categoryId' => (int) input('category', 0),
        ]);
    }

    public function store(): void
    {
        $data = $this->validated(null);
        $opening = (int) input('opening_stock', 0);
        $branchId = $opening > 0 ? $this->requireBranch('/products/create') : null;
        $cat = Category::find($data['category_id']);
        $data['created_by'] = Auth::id();

        $id = DB::transaction(function () use ($data, $cat, $opening, $branchId) {
            $id = Product::create($data, $cat['sku_prefix']);
            if ($opening > 0 && $data['track_stock']) {
                Stock::move($branchId, $id, 'opening', $opening, 'Opening stock', null, null, (float) $data['cost_price']);
            }
            return $id;
        });
        AuditLog::log('product.create', 'product', $id, [
            'name' => $data['name'], 'cost_price' => $data['cost_price'], 'sale_price' => $data['sale_price'], 'opening_stock' => $opening,
        ]);
        // "+ New product" on Receive goods: give the new product straight back to that page.
        modal_created([
            'type' => 'product', 'id' => $id, 'sku' => Product::find($id)['sku'], 'name' => $data['name'],
            'cost_price' => (float) $data['cost_price'], 'sale_price' => (float) $data['sale_price'],
            'quantity' => Auth::branchId() ? Stock::quantity((int) Auth::branchId(), $id) : 0,
            'track_stock' => (bool) $data['track_stock'],
        ]);
        flash('success', 'Product "' . $data['name'] . '" created.');
        if (input('save_new')) {
            redirect('/products/create?category=' . $data['category_id']);
        }
        if (is_modal_request()) {
            // Popup on the products list: close it and refresh the list.
            header('X-Modal-Navigate: ' . url('/products'));
            echo '<div data-modal-fragment></div>';
            exit;
        }
        redirect('/products/' . $id);
    }

    public function edit(int $id): void
    {
        $p = Product::find($id) ?? $this->notFound('Product not found.');
        $this->view('products/form', [
            'title'      => 'Edit product',
            'product'    => $p,
            'categories' => Category::all(),
            'categoryId' => (int) $p['category_id'],
        ]);
    }

    public function update(int $id): void
    {
        $p = Product::find($id) ?? $this->notFound('Product not found.');
        $data = $this->validated($id);
        Product::update($id, $data);

        // Price changes get their own audit entry (required by spec).
        $price = [];
        foreach (['cost_price', 'sale_price'] as $k) {
            if (abs((float) $p[$k] - (float) $data[$k]) > 0.001) {
                $price[$k] = [$p[$k], $data[$k]];
            }
        }
        if ($price) {
            AuditLog::log('product.price', 'product', $id, $price + ['name' => $p['name']]);
        }
        $other = AuditLog::diff($p, array_diff_key($data, ['cost_price' => 1, 'sale_price' => 1]));
        if ($other) {
            AuditLog::log('product.update', 'product', $id, $other);
        }
        flash('success', 'Product updated.');
        redirect('/products/' . $id);
    }

    public function destroy(int $id): void
    {
        $p = Product::find($id) ?? $this->notFound('Product not found.');
        $qty = Product::totalStock($id);
        if ($qty !== 0) {
            flash('error', "This product still has $qty in stock. Adjust the stock to 0 first, or just mark it inactive.");
            redirect('/products/' . $id);
        }
        Product::softDelete($id);
        AuditLog::log('product.delete', 'product', $id, ['sku' => $p['sku'], 'name' => $p['name']]);
        flash('success', 'Product ' . $p['sku'] . ' deleted.');
        redirect('/products');
    }

    /** JSON search for product pickers (stock-in now, POS later). */
    public function search(): void
    {
        $q = trim((string) input('q', ''));
        if (mb_strlen($q) < 1) {
            $this->json([]);
        }
        $rows = Product::search($q, Auth::branchId());
        $showCost = can('products.manage');
        $this->json(array_map(fn ($r) => [
            'id'          => (int) $r['id'],
            'sku'         => $r['sku'],
            'name'        => $r['name'],
            'detail'      => implode(' · ', array_filter([$r['category_name'], $r['brand'], $r['model'], $r['color'], $r['size']])),
            'sale_price'  => (float) $r['sale_price'],
            'cost_price'  => $showCost ? (float) $r['cost_price'] : null,
            'quantity'    => (int) $r['quantity'],
            'track_stock' => (bool) $r['track_stock'],
            'is_lens'     => (bool) $r['is_lens'],
        ], $rows));
    }

    private function validated(?int $id): array
    {
        $fallback = $id ? "/products/$id/edit" : (input('pick') ? '/products/create?pick=1' : '/products/create');
        $v = Validator::make($_POST, [
            'name'          => 'required|max:150',
            'category_id'   => 'required|integer',
            'barcode'       => 'max:50',
            'brand'         => 'max:100',
            'model'         => 'max:100',
            'color'         => 'max:50',
            'size'          => 'max:50',
            'description'   => 'max:2000',
            'cost_price'    => 'required|numeric|min:0|maxval:1000000',
            'sale_price'    => 'required|numeric|min:0|maxval:1000000',
            'reorder_level' => 'integer|min:0|maxval:100000',
            'opening_stock' => 'integer|min:0|maxval:100000',
        ], ['category_id' => 'Category', 'cost_price' => 'Cost price', 'sale_price' => 'Sale price', 'reorder_level' => 'Reorder level']);

        $cat = Category::find((int) input('category_id'));
        if (!$cat) {
            $v->addError('category_id', 'Choose a category.');
        }
        $barcode = trim((string) input('barcode', ''));
        if ($barcode !== '' && Product::barcodeExists($barcode, $id)) {
            $v->addError('barcode', 'Another product already has this barcode.');
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), $fallback);
        }

        $attrs = null;
        if ($cat['is_lens']) {
            $coatings = array_values(array_intersect((array) ($_POST['coatings'] ?? []), array_keys(Product::COATINGS)));
            $a = array_filter([
                'lens_type'   => isset(Product::LENS_TYPES[input('lens_type')]) ? input('lens_type') : null,
                'material'    => mb_substr((string) input('material', ''), 0, 50) ?: null,
                'coatings'    => $coatings ?: null,
                'power_range' => mb_substr((string) input('power_range', ''), 0, 50) ?: null,
            ]);
            $attrs = $a ? json_encode($a, JSON_UNESCAPED_UNICODE) : null;
        }

        return [
            'name'          => preg_replace('/\s+/', ' ', (string) input('name')),
            'category_id'   => (int) $cat['id'],
            'barcode'       => $barcode ?: null,
            'brand'         => input('brand') ?: null,
            'model'         => input('model') ?: null,
            'color'         => input('color') ?: null,
            'size'          => input('size') ?: null,
            'description'   => input('description') ?: null,
            'cost_price'    => number_format((float) input('cost_price'), 2, '.', ''),
            'sale_price'    => number_format((float) input('sale_price'), 2, '.', ''),
            'reorder_level' => (int) input('reorder_level', 0),
            'track_stock'   => input('track_stock') ? 1 : 0,
            'attributes'    => $attrs,
            'active'        => input('active') ? 1 : 0,
        ];
    }
}
