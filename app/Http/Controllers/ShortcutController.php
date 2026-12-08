<?php

namespace App\Http\Controllers;

use App\Services\NavigationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShortcutController extends Controller
{
    public function toggle(Request $request, NavigationService $nav): JsonResponse
    {
        $key = $request->input('key', '');
        $user = auth()->user();
        $pinned = $nav->toggleShortcut($user, (string) $key);
        $item = collect($nav->getPinnedShortcuts($user))->firstWhere('key', $key);

        return response()->json(['pinned' => $pinned, 'item' => $item]);
    }
}
