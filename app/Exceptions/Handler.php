<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    public function render($request, Throwable $e)
    {
        $customer = \App\Support\PortalContext::guard($request) === 'users';
        if ($customer) {
            app()->setLocale(\App\Http\Middleware\SetCustomerLocale::resolve($request));
            \Carbon\Carbon::setLocale(app()->getLocale());
        }

        $response = parent::render($request, $e);
        if ($customer) {
            $response->headers->set('Content-Language', app()->getLocale());
        }

        return $response;
    }

    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    protected function prepareResponse($request, Throwable $e)
    {
        // Customer pages use a recovery screen even when local debugging is enabled.
        // The original exception is still reported by Laravel before rendering.
        if (\App\Support\PortalContext::guard($request) === 'users' && !$this->isHttpException($e)) {
            $e = new HttpException(500, '', $e);
        }

        return parent::prepareResponse($request, $e);
    }
}
