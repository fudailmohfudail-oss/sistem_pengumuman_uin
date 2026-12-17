<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class VerifyCsrfToken extends PreventRequestForgery
{
    /**
     * Nonaktifkan cookie XSRF-TOKEN (non-HttpOnly) karena seluruh form
     * memakai hidden input @csrf dan tidak ada script klien yang membaca XSRF-TOKEN.
     * Menghilangkan peringatan ZAP "Cookie No HttpOnly Flag" tanpa mengurangi proteksi CSRF.
     *
     * @var bool
     */
    protected $addHttpCookie = false;
}
