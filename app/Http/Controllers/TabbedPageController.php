<?php

namespace App\Http\Controllers;

use App\Routing\TabbedPages;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A tabbed page whose tabs have their own controller actions (routes/redirects.php): ?tab=<key>
 * runs that action, through its extra middleware (permissions, features). The tab has no route.
 */
class TabbedPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $action = TabbedPages::action((string) $request->route()?->getName(), TabbedPages::requested($request)[0] ?? '');
        abort_if($action === null, 404);

        return TabbedPages::run($request, $action);
    }
}
