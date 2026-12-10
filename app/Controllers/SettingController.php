<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\Setting;

/** Admin: shop settings + payment methods. */
final class SettingController extends Controller
{
    private const KEYS = ['shop_name', 'shop_phones', 'shop_address', 'exam_fee', 'receipt_footer'];

    public function index(): void
    {
        $this->view('settings/index', [
            'title'    => 'Settings',
            'settings' => Setting::all(),
            'methods'  => PaymentMethod::all(),
        ]);
    }

    public function update(): void
    {
        $v = Validator::make($_POST, [
            'shop_name'      => 'required|max:150',
            'shop_phones'    => 'max:150',
            'shop_address'   => 'max:255',
            'exam_fee'       => 'required|numeric|min:0|maxval:10000',
            'receipt_footer' => 'max:500',
        ]);
        if ($v->fails()) {
            $this->failValidation($v->errors(), '/settings');
        }

        try {
            $logo = Upload::logo('shop_logo');
        } catch (\RuntimeException $e) {
            $this->failValidation(['shop_logo' => $e->getMessage()], '/settings');
            return;
        }

        $before = Setting::all();
        $after = [];
        foreach (self::KEYS as $k) {
            $after[$k] = (string) input($k, '');
        }
        $after['exam_fee'] = number_format((float) $after['exam_fee'], 2, '.', '');

        $oldLogo = $before['shop_logo'] ?? '';
        if ($logo) {
            $after['shop_logo'] = $logo;
        } elseif (input('remove_logo')) {
            $after['shop_logo'] = '';
        }

        foreach ($after as $k => $val) {
            Setting::set($k, $val, Auth::id());
        }
        if (isset($after['shop_logo']) && $oldLogo && $oldLogo !== $after['shop_logo']) {
            Upload::deleteLogo($oldLogo);
        }

        $changes = AuditLog::diff($before, $after);
        if ($changes) {
            AuditLog::log('settings.update', 'settings', null, $changes);
        }
        flash('success', 'Settings saved.');
        redirect('/settings');
    }

    public function storePaymentMethod(): void
    {
        $name = (string) input('name', '');
        if ($name === '' || mb_strlen($name) > 50) {
            flash('error', 'Payment method name is required (max 50 characters).');
            redirect('/settings#payment-methods');
        }
        if (PaymentMethod::nameExists($name)) {
            flash('error', 'That payment method already exists.');
            redirect('/settings#payment-methods');
        }
        $id = PaymentMethod::create($name);
        AuditLog::log('payment_method.create', 'payment_method', $id, ['name' => $name]);
        flash('success', 'Payment method added.');
        redirect('/settings#payment-methods');
    }

    public function updatePaymentMethod(int $id): void
    {
        $m = PaymentMethod::find($id) ?? $this->notFound();
        $name = (string) input('name', $m['name']);
        if ($name === '' || mb_strlen($name) > 50 || PaymentMethod::nameExists($name, $id)) {
            flash('error', 'Invalid or duplicate payment method name.');
            redirect('/settings#payment-methods');
        }
        $data = ['name' => $name, 'active' => input('active') ? 1 : 0];
        if (!$data['active'] && $m['active'] && count(PaymentMethod::all(true)) <= 1) {
            flash('error', 'At least one payment method must stay active.');
            redirect('/settings#payment-methods');
        }
        PaymentMethod::update($id, $data);
        AuditLog::log('payment_method.update', 'payment_method', $id, AuditLog::diff($m, $data));
        flash('success', 'Payment method updated.');
        redirect('/settings#payment-methods');
    }
}
