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

use App\Http\Controllers\Concerns\FormModals;
use App\Jobs\SendQueuedMail;
use App\Models\ObGroup;
use App\Services\NotificationEngine;
use App\Services\OrganisationSetupService;
use App\Support\Audit;
use App\Support\Notifications\DefaultNotifications;
use App\Support\Notifications\EmailHtmlSanitizer;
use App\Support\Notifications\NotificationCatalogue;
use App\Support\Notifications\NotificationContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administration ▸ Notifications (#116): notifications and their targets,
 * HTML templates, the shared layout and the mail queue. Permission 14.
 */
class NotificationAdminController extends Controller
{
    use FormModals;

    // ── Notifications ─────────────────────────────────────────────────────────

    public function index(): View
    {
        $this->formModal(request(), add: [fn () => $this->create(request())], edit: [fn (string $id) => $this->edit(request(), (int) $id)]);
        $rows = DB::table('ob_notification as n')
            ->leftJoin('ob_notification_template as t', 't.id', '=', 'n.template_id')
            ->orderBy('n.event_key')->orderBy('n.name')
            ->get(['n.id', 'n.event_key', 'n.name', 'n.is_active', 't.name as template_name']);
        $targetCounts = DB::table('ob_notification_target')->selectRaw('notification_id, count(*) as c')
            ->groupBy('notification_id')->pluck('c', 'notification_id');

        $events = NotificationCatalogue::events();
        $grouped = $rows->groupBy(fn ($r) => $events[$r->event_key]['group'] ?? 'autre');

        return view('admin.notifications.index', compact('grouped', 'targetCounts'));
    }

    public function create(Request $request): View
    {
        $event = (string) $request->query('event', array_key_first(NotificationCatalogue::events()));
        abort_unless(NotificationCatalogue::has($event), 404);

        $notification = (object) ['id' => null, 'event_key' => $event, 'name' => __('notification.event.'.$event), 'is_active' => true, 'template_id' => null];

        return view('admin.notifications.edit', $this->formData($notification, collect()));
    }

    public function edit(Request $request, int $id): View
    {
        $notification = DB::table('ob_notification')->where('id', $id)->first();
        abort_if($notification === null, 404);
        $event = (string) $request->query('event', $notification->event_key);
        abort_unless(NotificationCatalogue::has($event), 404);
        $notification->event_key = $event;

        $targets = DB::table('ob_notification_target')->where('notification_id', $id)->get();

        return view('admin.notifications.edit', $this->formData($notification, $targets));
    }

    public function store(Request $request): RedirectResponse
    {
        $id = DB::transaction(function () use ($request) {
            $data = $this->validateNotification($request);
            $id = DB::table('ob_notification')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            $this->saveTargets($id, $request, $data['event_key']);

            return $id;
        });
        Audit::activity('notification.created', ['notification_id' => $id]);

        return redirect()->route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $id])->with('success', __('notification.saved'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('ob_notification')->where('id', $id)->exists(), 404);
        DB::transaction(function () use ($request, $id) {
            $data = $this->validateNotification($request);
            DB::table('ob_notification')->where('id', $id)->update($data + ['updated_at' => now()]);
            $this->saveTargets($id, $request, $data['event_key']);
        });
        Audit::activity('notification.updated', ['notification_id' => $id]);

        return redirect()->route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $id])->with('success', __('notification.saved'));
    }

    public function toggle(int $id): RedirectResponse
    {
        $active = DB::table('ob_notification')->where('id', $id)->value('is_active');
        abort_if($active === null, 404);
        DB::table('ob_notification')->where('id', $id)->update(['is_active' => ! $active, 'updated_at' => now()]);

        return redirect()->route('admin.notifications', ['tab' => 'notifications']);
    }

    public function reset(int $id): RedirectResponse
    {
        $event = (string) DB::table('ob_notification')->where('id', $id)->value('event_key');
        abort_unless(array_key_exists($event, DefaultNotifications::definitions()), 404);
        DefaultNotifications::reset($event);
        Audit::activity('notification.reset', ['event' => $event]);

        $newId = (int) DB::table('ob_notification')->where('event_key', $event)->orderByDesc('id')->value('id');

        return redirect()->route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $newId])->with('success', __('notification.reset_done'));
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('ob_notification')->where('id', $id)->delete();
        Audit::activity('notification.deleted', ['notification_id' => $id]);

        return redirect()->route('admin.notifications', ['tab' => 'notifications'])->with('success', __('notification.deleted'));
    }

    // ── Templates ─────────────────────────────────────────────────────────────

    public function templates(): View
    {
        $this->formModal(request(), add: [fn () => $this->templateCreate()], edit: [fn (string $id) => $this->templateEdit((int) $id)]);
        $templates = DB::table('ob_notification_template')->orderBy('name')->get(['id', 'name', 'subject']);
        $usedBy = DB::table('ob_notification')->whereNotNull('template_id')->get(['template_id', 'name'])->groupBy('template_id');

        return view('admin.notifications.templates', compact('templates', 'usedBy'));
    }

    public function templateCreate(): View
    {
        $template = (object) ['id' => null, 'name' => '', 'subject' => '', 'body_html' => '<p>Bonjour ##destinataire.prenom##,</p><p></p>', 'body_text' => null];

        return view('admin.notifications.template-edit', $this->templateData($template));
    }

    public function templateEdit(int $id): View
    {
        $template = DB::table('ob_notification_template')->where('id', $id)->first();
        abort_if($template === null, 404);

        return view('admin.notifications.template-edit', $this->templateData($template));
    }

    public function templateStore(Request $request): RedirectResponse
    {
        $id = DB::table('ob_notification_template')->insertGetId($this->validateTemplate($request) + ['created_at' => now(), 'updated_at' => now()]);
        Audit::activity('notification.template_created', ['template_id' => $id]);

        return redirect()->route('admin.notifications', ['tab' => 'templates', 'modal' => 'edit', 'item' => $id])->with('success', __('notification.template_saved'));
    }

    public function templateUpdate(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('ob_notification_template')->where('id', $id)->exists(), 404);
        DB::table('ob_notification_template')->where('id', $id)->update($this->validateTemplate($request) + ['updated_at' => now()]);
        Audit::activity('notification.template_updated', ['template_id' => $id]);

        return redirect()->route('admin.notifications', ['tab' => 'templates', 'modal' => 'edit', 'item' => $id])->with('success', __('notification.template_saved'));
    }

    public function templateDestroy(int $id): RedirectResponse
    {
        if (DB::table('ob_notification')->where('template_id', $id)->exists()) {
            return redirect()->route('admin.notifications', ['tab' => 'templates'])->with('error', __('notification.template_in_use'));
        }
        DB::table('ob_notification_template')->where('id', $id)->delete();

        return redirect()->route('admin.notifications', ['tab' => 'templates'])->with('success', __('notification.template_deleted'));
    }

    /** Render a template or the layout with sample data (JSON: subject, html). */
    public function preview(Request $request, NotificationEngine $engine): JsonResponse
    {
        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'body_html' => ['nullable', 'string', 'max:200000'],
            'body_text' => ['nullable', 'string', 'max:200000'],
        ]);

        $sample = NotificationCatalogue::sample();
        $context = new NotificationContext($request->user());
        $context->tags = $sample['tags'];
        $context->lists = $sample['lists'];
        $user = $request->user();
        $recipient = ['person_id' => null, 'email' => '', 'first_name' => (string) $user?->P_PRENOM, 'last_name' => mb_strtoupper((string) $user?->P_NOM)];

        if ($request->boolean('layout')) {
            // Layout screen: unsaved layout around a factory message.
            $layout = (object) [
                'header_html' => $this->cleanOrNull($request->input('header_html')),
                'signature_html' => $this->cleanOrNull($request->input('signature_html')),
                'footer_html' => $this->cleanOrNull($request->input('footer_html')),
                'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $request->input('accent_color')) === 1 ? $request->input('accent_color') : '#2B2350',
                'show_logo' => $request->boolean('show_logo'),
            ];
            [, $subject, $intro] = DefaultNotifications::definitions()['activite.validation'];
            $mail = $engine->render($subject, DefaultNotifications::body('activite.validation', $intro), null, $context, $recipient, $layout);
        } else {
            $mail = $engine->render((string) ($data['subject'] ?? ''), EmailHtmlSanitizer::clean($data['body_html'] ?? ''), $data['body_text'] ?? null, $context, $recipient);
        }

        return response()->json(['subject' => $mail['subject'], 'html' => $mail['html'], 'text' => $mail['text']]);
    }

    // ── Layout ────────────────────────────────────────────────────────────────

    public function layout(NotificationEngine $engine): View
    {
        return view('admin.notifications.layout', ['layout' => $engine->layout(), 'tags' => NotificationCatalogue::COMMON_TAGS]);
    }

    public function layoutUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'header_html' => ['nullable', 'string', 'max:60000'],
            'signature_html' => ['nullable', 'string', 'max:60000'],
            'footer_html' => ['nullable', 'string', 'max:60000'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $values = [
            'header_html' => $this->cleanOrNull($data['header_html'] ?? null),
            'signature_html' => $this->cleanOrNull($data['signature_html'] ?? null),
            'footer_html' => $this->cleanOrNull($data['footer_html'] ?? null),
            'accent_color' => $data['accent_color'],
            'show_logo' => $request->boolean('show_logo'),
            'updated_at' => now(),
        ];

        $id = DB::table('ob_notification_layout')->orderBy('id')->value('id');
        if ($id === null) {
            DB::table('ob_notification_layout')->insert($values + ['created_at' => now()]);
        } else {
            DB::table('ob_notification_layout')->where('id', $id)->update($values);
        }
        Audit::activity('notification.layout_updated');

        return redirect()->route('admin.notifications', ['tab' => 'layout'])->with('success', __('notification.layout_saved'));
    }

    // ── Queue ─────────────────────────────────────────────────────────────────

    public function queue(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'sent', 'failed'], true) ? (string) $request->query('status') : null;
        $mails = DB::table('ob_mail_queue')
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(50, ['id', 'event_key', 'recipient', 'recipient_name', 'subject', 'status', 'attempts', 'last_error', 'created_at', 'sent_at'])
            ->withQueryString();
        $counts = DB::table('ob_mail_queue')->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.notifications.queue', compact('mails', 'counts', 'status'));
    }

    /** The stored HTML document, shown in a sandboxed iframe. */
    public function queueShow(int $id): Response
    {
        $html = DB::table('ob_mail_queue')->where('id', $id)->value('body_html');
        abort_if($html === null, 404);

        return response((string) $html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; img-src * data:; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    public function queueRetry(int $id): RedirectResponse
    {
        $count = $this->requeue(DB::table('ob_mail_queue')->where('id', $id)->where('status', '<>', 'sent'));

        return back()->with('success', trans_choice('notification.queue_retried', $count, ['count' => $count]));
    }

    public function queueRetryFailed(): RedirectResponse
    {
        $count = $this->requeue(DB::table('ob_mail_queue')->where('status', 'failed'));

        return back()->with('success', trans_choice('notification.queue_retried', $count, ['count' => $count]));
    }

    public function queuePurge(): RedirectResponse
    {
        $count = DB::table('ob_mail_queue')->where('status', 'sent')->where('sent_at', '<', now()->subDays(30))->delete();
        Audit::activity('notification.queue_purged', ['count' => $count]);

        return back()->with('success', trans_choice('notification.queue_purged', $count, ['count' => $count]));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function validateNotification(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'event_key' => ['required', Rule::in(array_keys(NotificationCatalogue::events()))],
            'template_id' => ['required', 'integer', 'exists:ob_notification_template,id'],
        ]);

        return $data + ['is_active' => $request->boolean('is_active')];
    }

    private function saveTargets(int $id, Request $request, string $event): void
    {
        $def = NotificationCatalogue::events()[$event];
        $scoped = fn (string $value) => preg_match('/^\d+@([a-z_]+)$/', $value, $m) === 1 && in_array($m[1], $def['scopes'], true);

        $rows = [];
        foreach ((array) $request->input('item_role', []) as $v) {
            if (in_array($v, $def['roles'], true)) {
                $rows[] = ['item_role', $v];
            }
        }
        foreach ((array) $request->input('item_address', []) as $v) {
            if (in_array($v, $def['addresses'], true)) {
                $rows[] = ['item_address', $v];
            }
        }
        foreach (['permission', 'role'] as $type) {
            foreach ((array) $request->input($type, []) as $v) {
                if (is_string($v) && $scoped($v)) {
                    $rows[] = [$type, $v];
                }
            }
        }
        $groups = ObGroup::groups()->pluck('id')->map(fn ($v) => (string) $v)->all();
        foreach ((array) $request->input('group', []) as $v) {
            if (in_array((string) $v, $groups, true)) {
                $rows[] = ['group', (string) $v];
            }
        }
        foreach (preg_split('/[\s,;]+/', (string) $request->input('addresses', '')) ?: [] as $v) {
            if ($v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $rows[] = ['address', strtolower($v)];
            }
        }

        DB::table('ob_notification_target')->where('notification_id', $id)->delete();
        foreach (collect($rows)->unique(fn ($r) => $r[0].'|'.$r[1]) as [$type, $value]) {
            DB::table('ob_notification_target')->insert(['notification_id' => $id, 'type' => $type, 'value' => $value]);
        }
    }

    /**
     * @param  Collection<int, \stdClass>  $targets
     * @return array<string, mixed>
     */
    private function formData(object $notification, Collection $targets): array
    {
        $def = NotificationCatalogue::events()[$notification->event_key];
        $types = array_filter(app(OrganisationSetupService::class)->activeRoleOrgTypes(), fn ($t) => $t !== null);

        return [
            'notification' => $notification,
            'def' => $def,
            'events' => NotificationCatalogue::events(),
            'templates' => DB::table('ob_notification_template')->orderBy('name')->get(['id', 'name']),
            'targets' => $targets->groupBy('type')->map(fn ($g) => $g->pluck('value')->all()),
            'permissions' => DB::table('fonctionnalite')->orderBy('F_ID')->get(['F_ID', 'F_LIBELLE']),
            'roles' => ObGroup::roles()->where(fn ($q) => $q->whereIn('org_type', $types)->orWhereNull('org_type'))
                ->orderBy('ordering')->orderBy('name')->get(['id', 'name']),
            'groups' => ObGroup::groups()->orderBy('ordering')->orderBy('name')->get(['id', 'name']),
        ];
    }

    /** @return array<string, mixed> */
    private function templateData(object $template): array
    {
        $events = NotificationCatalogue::events();
        $usedBy = $template->id !== null
            ? DB::table('ob_notification')->where('template_id', $template->id)->pluck('event_key')->all()
            : [];
        $tags = NotificationCatalogue::COMMON_TAGS;
        $lists = [];
        foreach ($usedBy !== [] ? $usedBy : array_keys($events) as $event) {
            $tags = array_merge($tags, $events[$event]['tags'] ?? []);
            $lists = array_merge($lists, $events[$event]['lists'] ?? []);
        }

        return [
            'template' => $template,
            'usedBy' => $usedBy,
            'tags' => array_values(array_unique($tags)),
            'lists' => array_values(array_unique($lists)),
        ];
    }

    /** @return array<string, mixed> */
    private function validateTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string', 'max:200000'],
            'body_text' => ['nullable', 'string', 'max:200000'],
        ]);

        return [
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body_html' => EmailHtmlSanitizer::clean($data['body_html']),
            'body_text' => filled($data['body_text'] ?? null) ? $data['body_text'] : null,
        ];
    }

    private function cleanOrNull(?string $html): ?string
    {
        $clean = trim(EmailHtmlSanitizer::clean($html));

        return in_array($clean, ['', '<p></p>'], true) ? null : $clean;
    }

    private function requeue(Builder $query): int
    {
        $ids = $query->pluck('id');
        foreach ($ids as $id) {
            DB::table('ob_mail_queue')->where('id', $id)->update(['status' => 'pending', 'last_error' => null, 'updated_at' => now()]);
            SendQueuedMail::dispatch((int) $id);
        }

        return $ids->count();
    }
}
