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

namespace App\Http\Controllers;

use App\Exceptions\UploadRejectedException;
use App\Http\Controllers\Concerns\FormModals;
use App\Services\MessageBoardService;
use App\Services\SectionScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Tableau d'affichage: duty instructions (consignes) and news (actualités),
 * with create / edit / delete for their writers (#124, legacy message.php).
 */
class MessageController extends Controller
{
    use FormModals;

    public function __construct(
        private readonly SectionScopeService $sectionScope,
        private readonly MessageBoardService $board,
    ) {}

    /** Tab key (routes/redirects.php) => message kind (M_TYPE). */
    public const TABS = ['news' => 'amicale', 'instructions' => 'consigne', 'all' => 'all'];

    /** The tab of a message kind: ?tab=news for « amicale ». */
    public static function tabOf(string $kind): string
    {
        return (string) (array_search($kind, self::TABS, true) ?: 'news');
    }

    /** Communication ▸ Actualités: the board, news first (one menu item = one page). */
    public function news(Request $request): View
    {
        return $this->index($request);
    }

    public function index(Request $request): View
    {
        $this->formModal($request, add: [fn () => $this->create($request)], edit: [fn (string $id) => $this->edit($request, (int) $id)]);
        $user = $request->user();
        $category = self::TABS[(string) $request->query('tab')] ?? 'consigne';
        // Writers also see the expired messages of their sections (legacy).
        $writer = $this->board->writableKinds($user) !== [];
        $showExpired = $writer && $request->boolean('expired');

        $query = DB::table('message as m')
            ->leftJoin('pompier as p', 'm.P_ID', '=', 'p.P_ID')
            ->leftJoin('type_message as tm', 'tm.TM_ID', '=', 'm.TM_ID')
            ->leftJoin('section as s', 's.S_ID', '=', 'm.S_ID');
        $this->sectionScope->apply($query, 'm.S_ID');
        if (! $showExpired) {
            $query->where(fn ($q) => $q->whereNull('m.M_DUREE')->orWhere('m.M_DUREE', 0)
                ->orWhere(DB::raw('DATE_ADD(DATE(m.M_DATE), INTERVAL m.M_DUREE DAY)'), '>=', now()->toDateString()));
        }
        if ($category !== 'all') {
            $query->where('m.M_TYPE', $category);
        }
        $items = $query->select('m.*', 'tm.TM_LIBELLE', 'tm.TM_COLOR', 'tm.TM_ICON', 's.S_CODE', DB::raw("CONCAT(p.P_PRENOM, ' ', p.P_NOM) as author"))
            ->orderByDesc('m.M_DATE')->paginate(20)->withQueryString();

        $items->getCollection()->transform(function ($m) use ($user) {
            $m->current = $this->board->isCurrent($m);
            $m->editable = $this->board->canWrite($user, (string) $m->M_TYPE, (int) $m->S_ID);

            return $m;
        });

        return view('message.index', [
            'items' => $items,
            'category' => $category,
            'kinds' => $this->board->writableKinds($user),
            'writer' => $writer,
            'showExpired' => $showExpired,
        ]);
    }

    public function create(Request $request): View
    {
        $kinds = $this->board->writableKinds($request->user());
        abort_if($kinds === [], 403);
        $kind = in_array($request->string('kind')->toString(), $kinds, true) ? $request->string('kind')->toString() : $kinds[0];

        return $this->form($request, null, $kind);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        abort_unless($this->board->canWrite($request->user(), $data['kind'], $data['section']), 403);

        try {
            $this->board->save(null, $data, $request->file('file'), $request->user());
        } catch (UploadRejectedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('news.index', ['tab' => self::tabOf($data['kind'])])->with('success', __('message.board_saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $message = $this->writable($request, $id);

        return $this->form($request, $message, (string) $message->M_TYPE);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $message = $this->writable($request, $id);
        $data = $this->validated($request, false) + ['kind' => (string) $message->M_TYPE, 'section' => (int) $message->S_ID];

        try {
            $this->board->save($message, $data, $request->file('file'), $request->user());
        } catch (UploadRejectedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('news.index', ['tab' => self::tabOf($message->M_TYPE)])->with('success', __('message.board_saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $message = $this->writable($request, $id);
        $this->board->delete($message);

        return redirect()->route('news.index', ['tab' => self::tabOf($message->M_TYPE)])->with('success', __('message.board_deleted'));
    }

    public function file(Request $request, int $id): BinaryFileResponse
    {
        $message = $this->board->message($id);
        abort_if($message === null || ! $this->board->canRead($request->user(), $message), 404);
        $path = $this->board->filePath($message);
        abort_if($path === null, 404);

        return response()->download($path, (string) $message->M_FILE);
    }

    private function form(Request $request, ?stdClass $message, string $kind): View
    {
        return view('message.form', [
            'message' => $message,
            'kind' => $kind,
            'kinds' => $this->board->writableKinds($request->user()),
            'sections' => $this->board->sections($request->user(), $kind),
            'types' => $this->board->types(),
            'text' => MessageBoardService::toText($message->M_TEXTE ?? ''),
        ]);
    }

    /** @return array{kind?: string, section?: int, title: string, text: string, duration: int, type: int, notify: bool, remove_file: bool} */
    private function validated(Request $request, bool $creating): array
    {
        $v = $request->validate(array_merge($creating ? [
            'kind' => ['required', 'in:consigne,amicale'],
            'section' => ['required', 'integer'],
        ] : [], [
            'title' => ['required', 'string', 'max:50'],
            'text' => ['required', 'string', 'max:1500'],
            'duration' => ['required', 'integer', 'min:0', 'max:3650'],
            'type' => ['required', 'integer'],
            'file' => ['nullable', 'file'],
        ]));

        return array_merge($creating ? ['kind' => (string) $v['kind'], 'section' => (int) $v['section']] : [], [
            'title' => (string) $v['title'],
            'text' => (string) $v['text'],
            'duration' => (int) $v['duration'],
            'type' => (int) $v['type'],
            'notify' => $request->boolean('notify'),
            'remove_file' => $request->boolean('remove_file'),
        ]);
    }

    private function writable(Request $request, int $id): stdClass
    {
        $message = $this->board->message($id);
        abort_if($message === null, 404);
        abort_unless($this->board->canWrite($request->user(), (string) $message->M_TYPE, (int) $message->S_ID), 403);

        return $message;
    }
}
