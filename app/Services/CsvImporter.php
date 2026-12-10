<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;

/**
 * CSV import for customers and products (Excel "Save As CSV").
 * Flow: read file -> map columns -> validate every row -> import valid rows.
 * Validation runs again at import time; the preview is never trusted.
 */
final class CsvImporter
{
    public const MAX_ROWS = 5000;

    public const TYPES = ['customers' => 'Customers', 'products' => 'Products (with opening stock)'];

    /** Target fields: key => [label, required, header aliases for auto-mapping]. */
    public static function fields(string $type): array
    {
        if ($type === 'customers') {
            return [
                'full_name'     => ['Full name', true, ['name', 'customer', 'customer name', 'fullname', 'magac']],
                'phone'         => ['Phone', true, ['phone number', 'mobile', 'tel', 'telephone', 'telefoon', 'number']],
                'phone2'        => ['Alternative phone', false, ['phone 2', 'alt phone', 'other phone', 'mobile 2']],
                'gender'        => ['Gender', false, ['sex', 'jinsi']],
                'age'           => ['Age', false, ['years', 'da']],
                'date_of_birth' => ['Date of birth', false, ['dob', 'birth date', 'birthday']],
                'address'       => ['Address', false, ['location', 'area', 'district', 'cinwaan']],
                'notes'         => ['Notes', false, ['note', 'remarks', 'comment']],
            ];
        }
        return [
            'name'          => ['Product name', true, ['product', 'item', 'item name', 'description name', 'title']],
            'category'      => ['Category', true, ['type', 'group', 'category name']],
            'sale_price'    => ['Sale price', true, ['price', 'selling price', 'retail price', 'sell price']],
            'cost_price'    => ['Cost price', false, ['cost', 'purchase price', 'buy price']],
            'opening_stock' => ['Opening stock', false, ['stock', 'qty', 'quantity', 'on hand', 'opening qty']],
            'reorder_level' => ['Reorder level', false, ['reorder', 'min stock', 'minimum']],
            'sku'           => ['SKU (leave empty = auto)', false, ['code', 'item code', 'product code']],
            'barcode'       => ['Barcode', false, ['ean', 'upc']],
            'brand'         => ['Brand', false, ['make']],
            'model'         => ['Model', false, []],
            'color'         => ['Color', false, ['colour']],
            'size'          => ['Size', false, []],
            'description'   => ['Description', false, ['details', 'notes']],
        ];
    }

    /** Header + example rows for the downloadable template. */
    public static function template(string $type): array
    {
        if ($type === 'customers') {
            return [
                ['full_name', 'phone', 'phone2', 'gender', 'age', 'date_of_birth', 'address', 'notes'],
                ['Amina Hassan', '0615551234', '', 'female', '34', '', 'Hodan', ''],
                ['Ali Omar', '0779998888', '0612223333', 'male', '', '15/03/1985', 'Wadajir', 'Prefers WhatsApp'],
            ];
        }
        return [
            ['name', 'category', 'sale_price', 'cost_price', 'opening_stock', 'reorder_level', 'sku', 'barcode', 'brand', 'model', 'color', 'size', 'description'],
            ['Ray-Ban RB5154 Clubmaster', 'Frames', '120.00', '65.00', '4', '1', '', '', 'Ray-Ban', 'RB5154', 'Black', '51-21-145', ''],
            ['CR-39 1.56 Anti-glare lens (pair)', 'Lenses', '25.00', '8.00', '50', '10', '', '', '', '', '', '', 'Single vision'],
            ['Lens cleaning spray 60ml', 'Accessories', '3.00', '1.00', '30', '5', '', '', '', '', '', '', ''],
        ];
    }

    /**
     * Read a CSV file. Detects comma/semicolon/tab, strips the UTF-8 BOM and converts
     * Windows-1252 (plain Excel "CSV") to UTF-8.
     * @return array{0: string[], 1: array<int, string[]>} [headers, rows]
     */
    public static function read(string $path): array
    {
        $raw = (string) file_get_contents($path);
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($raw, "\r\n") ?: '';
        $delims = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        arsort($delims);
        $delim = (string) array_key_first($delims);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $headers = null;
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
            if ($r === [null] || count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // skip blank lines
            }
            $r = array_map(fn ($v) => trim((string) $v), $r);
            if ($headers === null) {
                $headers = $r;
                continue;
            }
            $rows[] = $r;
            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }
        fclose($fh);
        return [$headers ?? [], $rows];
    }

    /** Guess the mapping: field key => column index (or null). */
    public static function guessMapping(string $type, array $headers): array
    {
        $norm = fn ($s) => preg_replace('/[^a-z0-9]+/', ' ', strtolower(trim((string) $s)));
        $cols = array_map($norm, $headers);
        $map = [];
        foreach (self::fields($type) as $key => [$label, , $aliases]) {
            $map[$key] = null;
            foreach (array_merge([$key, $label], $aliases) as $cand) {
                $i = array_search(trim($norm($cand)), array_map('trim', $cols), true);
                if ($i !== false && !in_array($i, $map, true)) {
                    $map[$key] = $i;
                    break;
                }
            }
        }
        return $map;
    }

    /**
     * Validate all rows. Returns list of ['line' => n, 'data' => [...], 'errors' => [...]].
     * $options: allow_duplicates (customers).
     */
    public static function validate(string $type, array $rows, array $map, array $options = []): array
    {
        $out = [];
        $seen = [];
        $ctx = $type === 'products' ? self::productContext() : [];
        foreach ($rows as $i => $r) {
            $get = fn (string $k) => ($map[$k] ?? null) !== null ? trim((string) ($r[$map[$k]] ?? '')) : '';
            [$data, $errors] = $type === 'customers'
                ? self::validateCustomer($get, $options, $seen, $i + 2)
                : self::validateProduct($get, $ctx, $seen);
            $out[] = ['line' => $i + 2, 'data' => $data, 'errors' => $errors]; // +2: header is line 1
        }
        return $out;
    }

    private static function validateCustomer(callable $get, array $options, array &$seen, int $line): array
    {
        $e = [];
        $name = preg_replace('/\s+/', ' ', $get('full_name'));
        if ($name === '') {
            $e[] = 'Full name is required.';
        } elseif (mb_strlen($name) > 150) {
            $e[] = 'Full name is too long.';
        }

        $phone = normalize_phone($get('phone'));
        if (!$phone) {
            $e[] = 'Phone is required.';
        } elseif (!preg_match('/^\+?\d{6,20}$/', $phone)) {
            $e[] = "Phone \"{$get('phone')}\" is not valid.";
        } elseif (empty($options['allow_duplicates'])) {
            if (isset($seen[$phone])) {
                $e[] = "Phone $phone appears twice in the file (line {$seen[$phone]}).";
            } elseif (Customer::findByPhone($phone)) {
                $e[] = "Phone $phone is already registered.";
            }
        }
        if ($phone && !isset($seen[$phone])) {
            $seen[$phone] = $line;
        }

        $phone2 = normalize_phone($get('phone2'));
        if ($phone2 && !preg_match('/^\+?\d{6,20}$/', $phone2)) {
            $e[] = 'Alternative phone is not valid.';
        }

        $g = strtolower($get('gender'));
        $gender = match (true) {
            $g === '' => null,
            in_array($g, ['m', 'male', 'man', 'lab', 'rag'], true) => 'male',
            in_array($g, ['f', 'female', 'woman', 'dhedig', 'naag'], true) => 'female',
            default => false,
        };
        if ($gender === false) {
            $e[] = "Gender \"{$get('gender')}\" not recognised (use male/female).";
            $gender = null;
        }

        $age = null;
        if ($get('age') !== '') {
            if (!ctype_digit($get('age')) || (int) $get('age') > 120) {
                $e[] = 'Age must be a whole number 0–120.';
            } else {
                $age = (int) $get('age');
            }
        }
        $dob = null;
        if ($get('date_of_birth') !== '') {
            $dob = self::parseDate($get('date_of_birth'));
            if (!$dob || $dob > date('Y-m-d')) {
                $e[] = "Date of birth \"{$get('date_of_birth')}\" is not valid (use YYYY-MM-DD or DD/MM/YYYY).";
                $dob = null;
            }
        }
        $address = $get('address');
        if (mb_strlen($address) > 255) {
            $e[] = 'Address is too long.';
        }

        return [[
            'full_name'     => $name,
            'phone'         => $phone,
            'phone2'        => $phone2,
            'gender'        => $gender,
            'age'           => $dob ? null : $age,
            'date_of_birth' => $dob,
            'address'       => $address ?: null,
            'notes'         => mb_substr($get('notes'), 0, 2000) ?: null,
        ], $e];
    }

    private static function productContext(): array
    {
        $cats = [];
        foreach (Category::all() as $c) {
            $cats[mb_strtolower($c['name'])] = $c;
        }
        return ['cats' => $cats];
    }

    private static function validateProduct(callable $get, array $ctx, array &$seen): array
    {
        $e = [];
        $name = preg_replace('/\s+/', ' ', $get('name'));
        if ($name === '') {
            $e[] = 'Product name is required.';
        } elseif (mb_strlen($name) > 150) {
            $e[] = 'Product name is too long.';
        }

        $cat = $ctx['cats'][mb_strtolower($get('category'))] ?? null;
        if ($get('category') === '') {
            $e[] = 'Category is required.';
        } elseif (!$cat) {
            $e[] = "Category \"{$get('category')}\" does not exist. Create it first in Categories.";
        }

        $money = function (string $k, string $label, bool $required) use ($get, &$e) {
            $v = str_replace(['$', ',', ' '], '', $get($k));
            if ($v === '') {
                if ($required) {
                    $e[] = "$label is required.";
                }
                return '0.00';
            }
            if (!is_numeric($v) || (float) $v < 0) {
                $e[] = "$label \"{$get($k)}\" is not a valid amount.";
                return '0.00';
            }
            return number_format((float) $v, 2, '.', '');
        };
        $sale = $money('sale_price', 'Sale price', true);
        $cost = $money('cost_price', 'Cost price', false);

        $int = function (string $k, string $label) use ($get, &$e): int {
            $v = str_replace([',', ' '], '', $get($k));
            if ($v === '') {
                return 0;
            }
            if (!preg_match('/^\d+(\.0+)?$/', $v) || (int) $v > 100000) {
                $e[] = "$label \"{$get($k)}\" must be a whole number.";
                return 0;
            }
            return (int) $v;
        };
        $opening = $int('opening_stock', 'Opening stock');
        $reorder = $int('reorder_level', 'Reorder level');
        if ($cat && !$cat['track_stock'] && $opening > 0) {
            $e[] = "Category \"{$cat['name']}\" does not track stock, so opening stock must be empty.";
        }

        $sku = strtoupper($get('sku'));
        if ($sku !== '') {
            if (!preg_match('/^[A-Z0-9][A-Z0-9_\-\.]{0,29}$/', $sku)) {
                $e[] = "SKU \"$sku\" may only contain letters, numbers, - _ . (max 30).";
            } elseif (isset($seen['sku:' . $sku])) {
                $e[] = "SKU $sku appears twice in the file.";
            } elseif (Product::skuExists($sku)) {
                $e[] = "SKU $sku already exists.";
            }
            $seen['sku:' . $sku] = true;
        }
        $barcode = $get('barcode');
        if ($barcode !== '') {
            if (mb_strlen($barcode) > 50) {
                $e[] = 'Barcode is too long.';
            } elseif (isset($seen['bc:' . $barcode])) {
                $e[] = "Barcode $barcode appears twice in the file.";
            } elseif (Product::barcodeExists($barcode)) {
                $e[] = "Barcode $barcode already exists.";
            }
            $seen['bc:' . $barcode] = true;
        }

        return [[
            'name'          => $name,
            'category_id'   => $cat ? (int) $cat['id'] : null,
            'category_name' => $cat['name'] ?? $get('category'),
            'sku_prefix'    => $cat['sku_prefix'] ?? '',
            'track_stock'   => $cat ? (int) $cat['track_stock'] : 1,
            'sale_price'    => $sale,
            'cost_price'    => $cost,
            'opening_stock' => $opening,
            'reorder_level' => $reorder,
            'sku'           => $sku ?: null,
            'barcode'       => $barcode ?: null,
            'brand'         => mb_substr($get('brand'), 0, 100) ?: null,
            'model'         => mb_substr($get('model'), 0, 100) ?: null,
            'color'         => mb_substr($get('color'), 0, 50) ?: null,
            'size'          => mb_substr($get('size'), 0, 50) ?: null,
            'description'   => mb_substr($get('description'), 0, 2000) ?: null,
        ], $e];
    }

    /** Accepts YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY and Excel serial numbers. */
    private static function parseDate(string $s): ?string
    {
        if (ctype_digit($s) && (int) $s > 1000 && (int) $s < 80000) { // Excel serial date
            return date('Y-m-d', ((int) $s - 25569) * 86400);
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $fmt) {
            $d = \DateTime::createFromFormat('!' . $fmt, $s);
            if ($d && $d->format($fmt) === $s) {
                return $d->format('Y-m-d');
            }
        }
        return null;
    }

    /** Insert all valid rows in ONE transaction. Returns number imported. */
    public static function import(string $type, array $validated, int $branchId): int
    {
        $valid = array_filter($validated, fn ($r) => !$r['errors']);
        return DB::transaction(function () use ($type, $valid, $branchId) {
            $n = 0;
            foreach ($valid as $r) {
                $d = $r['data'];
                if ($type === 'customers') {
                    Customer::create($d + ['branch_id' => $branchId, 'created_by' => Auth::id()]);
                } else {
                    $prefix = $d['sku_prefix'];
                    $opening = $d['opening_stock'];
                    unset($d['category_name'], $d['sku_prefix'], $d['opening_stock']);
                    $d['created_by'] = Auth::id();
                    $id = Product::create($d, $prefix);
                    if ($opening > 0 && $d['track_stock']) {
                        Stock::move($branchId, $id, 'opening', $opening, 'Opening stock (CSV import)', 'import', null, (float) $d['cost_price']);
                    }
                }
                $n++;
            }
            return $n;
        });
    }
}
