<?php

namespace App\Http\Controllers;

use App\Routing\TabbedPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The site root /: the dashboard, or the login page when signed out (routes/redirects.php). */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->to(TabbedPages::home($request));
    }
}
