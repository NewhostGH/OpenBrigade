<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * A page with tabs always names its tab in the URL (docs/dev/conventions.md §11 URLs):
     * the bare URL redirects to ?tab=<first tab>, the other query parameters kept.
     */
    protected function requireTab(Request $request, string $tab): void
    {
        if ($request->isMethod('GET') && ! $request->has('tab') && ! $request->expectsJson()) {
            throw new HttpResponseException(redirect()->to($request->fullUrlWithQuery(['tab' => $tab])));
        }
    }
}
