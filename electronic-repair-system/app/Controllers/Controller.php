<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Core\View;

/**
 * Parent class of every controller.
 *
 * A controller receives the request, asks Models/Services to do the work, and
 * chooses which view to show. Business rules (stock, money, statuses) live in
 * app/Services so they can be tested and reused; controllers stay thin.
 */
abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        echo View::render($template, $data, $layout);
    }

    /**
     * Validate $_POST. If invalid: remember the typed values and errors,
     * then send the user back to the form (the request stops here).
     */
    protected function validate(array $rules, ?array $input = null): array
    {
        try {
            return Validator::validate($input ?? $_POST, $rules);
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
    }

    /** Return to the form showing the error(s) of a ValidationException. */
    protected function failBack(ValidationException $e, ?string $to = null): never
    {
        $old = $_POST;
        unset($old['_token'], $old['password'], $old['password_confirmation'], $old['current_password']);
        Session::flash('old', $old);
        Session::flash('errors', $e->errors);
        flash_error($e->getMessage());
        $to ? redirect($to) : back();
    }

    /**
     * Run a service call. On success: flash the message and redirect.
     * On a business-rule failure (ValidationException): show why and go back.
     */
    protected function attempt(callable $action, string $success, string $redirect): never
    {
        try {
            $action();
        } catch (ValidationException $e) {
            $this->failBack($e, $redirect);
        }
        flash_success($success);
        redirect($redirect);
    }

    /** Throw 404 if a record was not found. */
    protected function orFail(?array $row, string $what = 'Record'): array
    {
        if (!$row) {
            throw new HttpException(404, "$what not found.");
        }
        return $row;
    }

    protected function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
