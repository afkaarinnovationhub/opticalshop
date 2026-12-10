<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Base controller with common helpers.
 */
abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    /** Flash validation errors + old input and go back to the form. */
    protected function failValidation(array $errors, string $fallback): void
    {
        $old = $_POST;
        unset($old['_token'], $old['password'], $old['password_confirmation'], $old['current_password']);
        Session::flash('errors', $errors);
        Session::flash('old', $old);
        Session::flash('error', 'Please fix the highlighted fields.');
        back($fallback);
    }

    protected function notFound(string $message = 'Record not found.'): void
    {
        View::renderError(404, $message);
        exit;
    }

    protected function forbidden(string $message = 'You do not have permission to do this.'): void
    {
        View::renderError(403, $message);
        exit;
    }

    /**
     * Branch the current action happens in. Admins viewing "All branches"
     * must pick a branch first, because records are always created in one branch.
     */
    protected function requireBranch(string $fallback = '/'): int
    {
        $id = Auth::branchId();
        if ($id === null) {
            Session::flash('warning', 'Choose a branch in the top bar first (you are viewing all branches).');
            back($fallback);
        }
        return (int) $id;
    }

    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }
}
