<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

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
        return view('chat.index', [
            'canDelete' => $request->user()->hasPermission(14),
            'rooms' => $this->chat->rooms($request->user()),
        ]);
    }

    /** Poll: messages after ?after=, who is on the page; marks them read. */
    public function messages(Request $request): JsonResponse
    {
        $room = (string) $request->string('room', 'all');
        $messages = $this->chat->messages($request->user(), max(0, (int) $request->integer('after')), $room);
        if ($messages !== []) {
            $this->chat->markRead($request->user(), (int) end($messages)['id'], $room);
        }

        return response()->json(['messages' => $messages, 'online' => $this->chat->presence($request->user())]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:'.ChatService::MAX], 'room' => ['nullable', 'string', 'max:20']]);

        return response()->json(['id' => $this->chat->post($request->user(), (string) $data['text'], (string) ($data['room'] ?? 'all'))]);
    }

    /** The summary: rooms with unread counts. */
    public function rooms(Request $request): JsonResponse
    {
        return response()->json($this->chat->rooms($request->user()));
    }

    /** Who or which section to write to. */
    public function search(Request $request): JsonResponse
    {
        return response()->json(['results' => $this->chat->search($request->user(), (string) $request->string('q'))]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->hasPermission(14), 403);
        $this->chat->delete($id);

        return response()->json(['deleted' => $id]);
    }
}
