<?php

// project: OpenBrigade

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Http\Controllers;

use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Communication ▸ Chat (#121, legacy chat.php / chat_message.php). Permission 51. */
class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): View
    {
        return view('chat.index', ['canDelete' => $request->user()->hasPermission(14)]);
    }

    /** Poll: messages after ?after=, who is on the page; marks them read. */
    public function messages(Request $request): JsonResponse
    {
        $messages = $this->chat->messages($request->user(), max(0, (int) $request->integer('after')));
        if ($messages !== []) {
            $this->chat->markRead($request->user(), (int) end($messages)['id']);
        }

        return response()->json(['messages' => $messages, 'online' => $this->chat->presence($request->user())]);
    }

    public function store(Request $request): JsonResponse
    {
        $text = (string) $request->validate(['text' => ['required', 'string', 'max:500']])['text'];

        return response()->json(['id' => $this->chat->post($request->user(), $text)]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->hasPermission(14), 403);
        $this->chat->delete($id);

        return response()->json(['deleted' => $id]);
    }
}
