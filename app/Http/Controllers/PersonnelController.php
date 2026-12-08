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
use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\Dues;
use App\Models\ObGroup;
use App\Models\ObPersonnelGroup;
use App\Models\ObPersonnelSection;
use App\Models\ObUserAssignment;
use App\Models\PaymentType;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\Qualification;
use App\Models\Section;
use App\Models\User;
use App\Rules\Iban;
use App\Rules\Phone;
use App\Services\AttachmentService;
use App\Services\AttestationService;
use App\Services\Auth\SecurityTabService;
use App\Services\CompetenceHierarchyService;
use App\Services\CustomFieldService;
use App\Services\DiplomaService;
use App\Services\DocumentModelService;
use App\Services\FeatureService;
use App\Services\GeocodingService;
use App\Services\ListSearch\Lists\PersonnelList;
use App\Services\ListSearch\Lists\QualificationList;
use App\Services\LocationShareService;
use App\Services\MemberFileService;
use App\Services\NotificationSubscriptionService;
use App\Services\PdfService;
use App\Services\PermissionResolver;
use App\Services\PersonnelExportService;
use App\Services\PreferenceService;
use App\Services\QrCodeService;
use App\Services\QualificationService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use App\Services\UploadSecurityService;
use App\Support\Audit;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PersonnelController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $sectionScope,
        private readonly PermissionResolver $resolver,
    ) {}

    public function index(Request $request, PersonnelList $list): View
    {
        $this->formModal($request, add: [fn () => $this->create(), ['permission:1']]);
        $perPage = $this->perPage($request, 100);

        $items = $this->listSearch($this->scopedQuery($request), $list, $request, fn ($q) => $q->orderBy('pompier.P_NOM'))
            ->with(['section'])
            ->select(self::LIST_SELECT)
            ->paginate($perPage)
            ->withQueryString();

        return view('personnel.index', [
            'items' => $items,
            'searchList' => $list,
            'columns' => $this->shownColumns($list, $this->personnelColumns()),
            'perPage' => $perPage,
        ]);
    }

    /** Columns read by the list and its exports. */
    private const LIST_SELECT = [
        'P_ID', 'P_PHOTO', 'P_CODE', 'P_PRENOM', 'P_NOM', 'P_STATUT', 'P_GRADE',
        'P_SECTION', 'P_EMAIL', 'P_PHONE', 'P_PHONE2', 'P_CIVILITE',
        'P_BIRTHDATE', 'P_DATE_ENGAGEMENT', 'P_OLD_MEMBER', 'GP_ID', 'P_FIN',
        'P_CITY', 'P_ADDRESS', 'P_ZIP_CODE', 'P_PROFESSION', 'P_SEXE',
        'P_LICENCE', 'P_LICENCE_EXPIRY',
    ];

    /** Personnel ▸ Trombinoscope: the member list as photos (same filters and scope). */
    public function trombinoscope(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $items = $this->searchByText($this->buildFilteredQuery($request), $search)
            ->orderBy('P_NOM')
            ->with(['section', 'groupe'])
            ->select(['P_ID', 'P_PHOTO', 'P_PRENOM', 'P_NOM', 'GP_ID', 'P_SECTION', 'P_CIVILITE', 'P_SEXE'])
            ->paginate(48)
            ->withQueryString();

        return view('personnel.photo-directory', ['items' => $items, 'search' => $search]);
    }

    /**
     * Single source of truth for personnel list columns: used by both
     * the index view (via <x-ob-table>) and the XLS/CSV export.
     */
    private function personnelColumns(): array
    {
        $statutMap = Personnel::statutBadgeMap();

        return [
            // ── Always-on columns ──────────────────────────────────────────
            [
                'key' => 'photo',
                'label' => __('personnel.col_photo'),
                'type' => 'avatar',
                'value' => fn ($p) => $p->getAvatarUrl(),
                'imageClass' => 'ob-avatar-sm',
                'cardShow' => true,

                'default' => true,
                'exportable' => false,
            ],
            ...($this->features->isEnabled('grades') ? [[
                'key' => 'grade',
                'sortField' => 'grade',
                'label' => __('personnel.col_grade'),
                'type' => 'image',
                'value' => fn ($p) => route('personnel.grade-image', ['grade' => $p->P_GRADE ?: 'NR']),
                'imageAlt' => fn ($p) => $p->P_GRADE ?: '',
                'imageClass' => 'ob-grade-img',
                'imageError' => "this.outerHTML='<small class=\"text-muted\">' + this.alt + '</small>'",
                'imageLazy' => false,

                'default' => true,
                'exportable' => true,
                'exportValue' => fn ($p) => $p->P_GRADE ?? '',
            ]] : []),
            [
                'key' => 'name',
                'sortField' => 'name',
                'label' => __('personnel.col_name'),
                'type' => 'html',
                'value' => fn ($p) => '<strong>'
                                          .e(mb_strtoupper($p->P_NOM)).' '
                                          .e(Str::ucfirst(mb_strtolower($p->P_PRENOM)))
                                          .'</strong>',
                'cardShow' => true,

                'alwaysVisible' => true,
                'exportable' => true,
                'exportValue' => fn ($p) => mb_strtoupper($p->P_NOM).' '.Str::ucfirst(mb_strtolower($p->P_PRENOM)),
            ],
            [
                'key' => 'prenom',
                'sortField' => 'prenom',
                'label' => __('personnel.col_first_name'),
                'type' => 'text',
                'value' => fn ($p) => Str::ucfirst(mb_strtolower($p->P_PRENOM)),

                'default' => false,
                'exportable' => true,
            ],
            // ── Default-visible optional columns ──────────────────────────
            [
                'key' => 'birthdate',
                'sortField' => 'birthdate',
                'label' => __('personnel.col_birthdate'),
                'type' => 'date',
                'value' => fn ($p) => $p->P_BIRTHDATE,

                'default' => true,
                'exportable' => true,
            ],
            [
                'key' => 'phone',
                'sortField' => 'phone',
                'label' => __('personnel.col_phone'),
                'type' => 'html',
                'value' => fn ($p) => implode('<br>', array_filter([$p->P_PHONE, $p->P_PHONE2])) ?: __('common.empty_value'),

                'default' => true,
                'exportable' => true,
                'exportValue' => fn ($p) => $p->P_PHONE ?? '',
            ],
            [
                'key' => 'code',
                'sortField' => 'code',
                'label' => __('personnel.col_code'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_CODE,

                'default' => true,
                'exportable' => true,
            ],
            // The home/principal section only means something with several sites.
            ...($this->features->isEnabled('multi_site') ? [[
                'key' => 'section',
                'sortField' => 'section',
                'label' => __('personnel.col_section'),
                'type' => 'text',
                'value' => fn ($p) => $p->section?->S_CODE ?: __('common.empty_value'),

                'default' => true,
                'exportable' => true,
                'exportValue' => fn ($p) => $p->section->S_CODE ?? '',
            ]] : []),
            [
                'key' => 'entree',
                'sortField' => 'entree',
                'label' => __('personnel.col_entry'),
                'type' => 'date',
                'value' => fn ($p) => $p->P_DATE_ENGAGEMENT,

                'default' => true,
                'exportable' => true,
            ],
            [
                'key' => 'statut',
                'sortField' => 'statut',
                'label' => __('personnel.col_status'),
                'type' => 'badge',
                'value' => fn ($p) => $p->P_STATUT,
                'badgeMap' => $statutMap,
                'cardShow' => true,

                'default' => true,
                'exportable' => true,
                'exportValue' => fn ($p) => $statutMap[$p->P_STATUT][0] ?? $p->P_STATUT,
            ],
            [
                'key' => 'etat',
                'label' => __('personnel.col_position'),
                'type' => 'badge',
                'value' => fn ($p) => $p->etat,
                'badgeMap' => config('personnel.etat_badges'),

                'default' => true,
                'exportable' => true,
            ],
            // ── Hidden-by-default optional columns ────────────────────────
            [
                'key' => 'email',
                'sortField' => 'email',
                'label' => __('personnel.col_email'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_EMAIL ?? '',

                'default' => false,
                'exportable' => true,
            ],
            [
                'key' => 'phone2',
                'sortField' => 'phone2',
                'label' => __('personnel.col_phone2'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_PHONE2 ?? '',

                'default' => false,
                'exportable' => true,
            ],
            [
                'key' => 'city',
                'sortField' => 'city',
                'label' => __('personnel.col_city'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_CITY ?? '',

                'default' => false,
                'exportable' => true,
                'exportValue' => fn ($p) => trim(implode(' ', array_filter([
                    $p->P_ADDRESS ?? '',
                    ($p->P_ZIP_CODE ?? '').' '.($p->P_CITY ?? ''),
                ]))),
            ],
            [
                'key' => 'zip',
                'sortField' => 'zip',
                'label' => __('personnel.col_zip'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_ZIP_CODE ?? '',

                'default' => false,
                'exportable' => true,
            ],
            [
                'key' => 'profession',
                'sortField' => 'profession',
                'label' => __('personnel.col_profession'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_PROFESSION ?? '',

                'default' => false,
                'exportable' => true,
            ],
            [
                'key' => 'sexe',
                'sortField' => 'sexe',
                'label' => __('personnel.col_sex'),
                'type' => 'text',
                'value' => fn ($p) => $p->P_SEXE ?? '',

                'default' => false,
                'exportable' => true,
                'thWidth' => '50px',
            ],
            [
                'key' => 'fin',
                'sortField' => 'fin',
                'label' => __('personnel.col_end'),
                'type' => 'date',
                'value' => fn ($p) => $p->P_FIN,

                'default' => false,
                'exportable' => true,
            ],
            ...(app(FeatureService::class)->isEnabled('licences') ? [
                [
                    'key' => 'licence',
                    'sortField' => 'licence',
                    'label' => __('personnel.col_licence'),
                    'type' => 'text',
                    'value' => fn ($p) => $p->P_LICENCE ?? '',

                    'default' => false,
                    'exportable' => true,
                ],
                [
                    'key' => 'licenceExpiry',
                    'sortField' => 'licenceExpiry',
                    'label' => __('personnel.col_licence_expiry'),
                    'type' => 'date',
                    'value' => fn ($p) => $p->P_LICENCE_EXPIRY,

                    'default' => false,
                    'exportable' => true,
                ],
            ] : []),
            ...$this->customFieldColumns(),
        ];
    }

    /**
     * One optional column per custom field (hidden by default, exportable).
     * Fields hidden from members are only offered to permission 2. Values are
     * loaded once, on the first cell that needs them.
     */
    private function customFieldColumns(): array
    {
        $service = app(CustomFieldService::class);
        $manager = auth()->user()?->hasPermission(2) ?? false;
        $values = null;
        $valueOf = function ($p, int $cfId, bool $checkbox) use (&$values, $service): string {
            $values ??= $service->valuesByPerson();
            $value = $values[(int) $p->P_ID][$cfId] ?? '';

            return $checkbox ? ($value === '1' ? __('personnel.custom_field_yes') : '') : $value;
        };

        $columns = [];
        foreach ($service->fields(CustomFieldService::PERSONNEL) as $f) {
            if (! $manager && (int) $f->CF_USER_VISIBLE !== 1) {
                continue;
            }
            $cfId = (int) $f->CF_ID;
            $checkbox = $f->CF_TYPE === 'checkbox';
            $columns[] = [
                'key' => 'cf'.$cfId,
                'label' => $f->CF_TITLE,
                'type' => 'text',
                'value' => fn ($p) => $valueOf($p, $cfId, $checkbox),

                'default' => false,
                'exportable' => true,
            ];
        }

        return $columns;
    }

    /**
     * Serve a grade's badge icon: an admin-uploaded G_ICON takes priority,
     * then the static default shipped under public/images/grades/, then a
     * transparent pixel.
     */
    public function gradeImage(string $grade)
    {
        $grade = strtoupper($grade);
        $row = DB::table('grade')->where('G_GRADE', $grade)->first(['G_ICON', 'G_CATEGORY']);
        $icon = $row->G_ICON ?? null;

        if ($icon && str_starts_with($icon, 'grades/') && Storage::disk('public')->exists($icon)) {
            $mime = str_ends_with($icon, '.svg') ? 'image/svg+xml' : Storage::disk('public')->mimeType($icon);

            return response(Storage::disk('public')->get($icon), 200, [
                'Content-Type' => $mime ?: 'application/octet-stream',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        $category = $row->G_CATEGORY ?? 'ALL';
        foreach (['svg', 'png'] as $ext) {
            $staticPath = public_path("images/grades/{$category}_{$grade}.{$ext}");
            if (File::exists($staticPath)) {
                return response()->file($staticPath, [
                    'Content-Type' => $ext === 'svg' ? 'image/svg+xml' : 'image/png',
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        // 1×1 transparent PNG fallback
        return response(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='),
            200,
            ['Content-Type' => 'image/png']
        );
    }

    /**
     * Section rows visible to the current user, for the form's membership
     * multiselect and role-assignment selects (SectionScopeService is the
     * single isolation authority).
     */
    private function visibleSections(): Collection
    {
        $query = Section::query()
            ->orderByRaw('(S_CODE IS NULL), S_CODE, S_DESCRIPTION');

        $visible = $this->sectionScope->visibleSectionIds();
        if ($visible !== null) {
            $query->whereIn('S_ID', $visible);
        }

        return $query->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']);
    }

    /**
     * Qualifications list for the section (expiry tracking).
     */
    public function qualifications(Request $request, QualificationList $list): View
    {
        $items = $this->buildQualificationsQuery($request, $list)->paginate($this->perPage($request))->withQueryString();
        // Row key for the mass actions: member and competence.
        $items->getCollection()->each(fn ($q) => $q->QKEY = $q->P_ID.':'.$q->PS_ID);

        return view('personnel.qualifications', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $this->perPage($request),
            'columns' => $this->shownColumns($list, $this->qualificationsColumns()),
            'canBulk' => app(QualificationService::class)->editablePostes($request->user())->isNotEmpty(),
        ]);
    }

    /**
     * Section-scoped qualifications query with its status and the list search
     * (validity is a criterion), shared by the list and the exports.
     */
    private function buildQualificationsQuery(Request $request, QualificationList $list): Builder
    {
        $sectionId = (int) auth()->user()->P_SECTION;

        $today = now()->toDateString();
        $warn30 = now()->addDays(30)->toDateString();

        $query = DB::table('qualification as q')
            ->join('pompier as p', 'q.P_ID', '=', 'p.P_ID')
            ->join('poste as ps', 'q.PS_ID', '=', 'ps.PS_ID')
            ->where('p.P_SECTION', $sectionId)
            ->where('p.P_OLD_MEMBER', 0)
            ->select('p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'ps.PS_ID', 'ps.TYPE as PS_TYPE', 'q.Q_VAL', 'q.Q_EXPIRATION')
            ->selectRaw("CASE
                    WHEN q.Q_EXPIRATION IS NOT NULL AND q.Q_EXPIRATION < ? THEN 'expired'
                    WHEN q.Q_EXPIRATION IS NOT NULL AND q.Q_EXPIRATION <= ? THEN 'expiring'
                    ELSE 'ok'
                END as status", [$today, $warn30]);

        return $this->listSearch($query, $list, $request,
            fn ($q) => $q->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')->orderBy('ps.TYPE'));
    }

    /** Stream the searched qualifications list (shown columns) as an XLSX download. */
    public function exportQualificationsXls(Request $request, QualificationList $list)
    {
        return $this->exportQualifications($request, $list, 'xlsx');
    }

    /** Stream the searched qualifications list as a CSV download. */
    public function exportQualificationsCsv(Request $request, QualificationList $list)
    {
        return $this->exportQualifications($request, $list, 'csv');
    }

    /** The searched qualifications list as a PDF. */
    public function exportQualificationsPdf(Request $request, QualificationList $list)
    {
        return $this->exportQualifications($request, $list, 'pdf');
    }

    private function exportQualifications(Request $request, QualificationList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->qualificationsColumns());
        $items = $this->buildQualificationsQuery($request, $list)->get();
        $filename = 'Qualifications_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('messages.personnel.competences')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Qualifications', 'freezeHeader' => true]),
        };
    }

    private function qualificationsColumns(): array
    {
        $status = [
            'expired' => [__('personnel.qual_status_expired'), 'ob-badge-bloqued'],
            'expiring' => [__('personnel.qual_status_expiring'), 'ob-badge-ben'],
            'ok' => [__('personnel.qual_status_ok'), 'ob-badge-actif'],
        ];

        return [
            ['key' => 'personnel', 'sortField' => 'personnel', 'label' => __('personnel.qual_col_member'), 'type' => 'html',
                'value' => fn ($q) => '<a href="'.route('personnel.show', $q->P_ID).'" class="text-decoration-none">'.e($q->P_PRENOM.' '.mb_strtoupper($q->P_NOM)).'</a>',
                'exportValue' => fn ($q) => $q->P_PRENOM.' '.$q->P_NOM],
            ['key' => 'type', 'sortField' => 'type', 'label' => __('personnel.qual_col_type'), 'type' => 'text',
                'value' => fn ($q) => $q->PS_TYPE ?? __('common.empty_value'), 'exportValue' => fn ($q) => $q->PS_TYPE ?? ''],
            ['key' => 'valeur', 'sortField' => 'valeur', 'label' => __('personnel.qual_col_value'), 'type' => 'text',
                'value' => fn ($q) => $q->Q_VAL ?? __('common.empty_value'), 'exportValue' => fn ($q) => $q->Q_VAL ?? ''],
            ['key' => 'expiration', 'sortField' => 'expiration', 'label' => __('personnel.qual_col_expiry'), 'type' => 'html',
                'value' => function ($q) {
                    $date = $q->Q_EXPIRATION ? Carbon::parse($q->Q_EXPIRATION)->format('d/m/Y') : __('common.empty_value');

                    return match ($q->status ?? 'ok') {
                        'expired' => Blade::render('<x-ob-stamp>{{ $l }}</x-ob-stamp> {{ $d }}', ['l' => __('personnel.qual_status_expired'), 'd' => $date]),
                        'expiring' => Blade::render('<x-ob-stamp tone="ink">{{ $l }}</x-ob-stamp> {{ $d }}', ['l' => __('personnel.qual_stamp_renew'), 'd' => $date]),
                        default => e($date),
                    };
                }, 'exportValue' => fn ($q) => $q->Q_EXPIRATION ? Carbon::parse($q->Q_EXPIRATION)->format('d/m/Y') : ''],
            ['key' => 'statut', 'label' => __('personnel.qual_col_status'), 'type' => 'badge',
                'value' => fn ($q) => $q->status ?? 'ok', 'badgeMap' => $status, 'exportValue' => fn ($q) => $status[$q->status ?? 'ok'][0]],
        ];
    }

    public function photo(Personnel $personnel)
    {
        $filename = trim((string) $personnel->P_PHOTO);

        $noCache = [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        // Profile pictures live in private storage; a missing one shows the default avatar below.
        if ($filename !== '') {
            $path = storage_path('app/private/profile_pictures/'.basename($filename));
            if (File::exists($path)) {
                return response()->file($path, $noCache);
            }
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64" fill="#e2e8f0"/><circle cx="32" cy="24" r="12" fill="#94a3b8"/><rect x="14" y="40" width="36" height="18" rx="9" fill="#94a3b8"/></svg>';

        return response($svg, 200)->withHeaders($noCache)->header('Content-Type', 'image/svg+xml');
    }

    public function show(Personnel $personnel, MemberFileService $files): View
    {
        $this->formModal(request(), edit: [fn () => $this->edit($personnel)]);
        $personnel->load(['section', 'groupe', 'groupe2', 'qualifications.poste', 'cotisations.typePaiement']);

        // Linked company
        $company = $personnel->C_ID
            ? DB::table('company')->where('C_ID', $personnel->C_ID)->first(['C_ID', 'C_NAME'])
            : null;

        // Participation: last 50 events (dates come from evenement_horaire)
        $participation = DB::table('evenement_participation as ep')
            ->join('evenement as e', 'ep.E_CODE', '=', 'e.E_CODE')
            ->leftJoin(
                DB::raw('(SELECT E_CODE, MIN(EH_DATE_DEBUT) as first_date FROM evenement_horaire GROUP BY E_CODE) as eh'),
                'e.E_CODE', '=', 'eh.E_CODE'
            )
            ->where('ep.P_ID', $personnel->P_ID)
            ->select(
                'e.E_CODE', 'e.E_LIBELLE',
                'eh.first_date as E_DATE_DEBUT',
                'ep.EP_DUREE', 'ep.EP_ABSENT', 'ep.EP_EXCUSE', 'ep.EP_KM'
            )
            ->orderByDesc('eh.first_date')
            ->limit(50)
            ->get();

        // GDPR: who opened another member's record.
        if ((int) auth()->id() !== (int) $personnel->P_ID) {
            Audit::activity('personnel.viewed', ['person' => (int) $personnel->P_ID, 'by' => (int) auth()->id()]);
        }
        $qualificationService = app(QualificationService::class);
        $postes = Position::query()
            ->orderBy('TYPE')
            ->get(['PS_ID', 'TYPE', 'DESCRIPTION', 'PS_EXPIRABLE', 'PS_DIPLOMA', 'PS_RECYCLE', 'F_ID', 'PS_USER_MODIFIABLE']);
        // Competences the viewer may grant to this member (poste.F_ID in their section).
        $editableCompetences = $postes->filter(fn ($p) => $qualificationService->canEdit(auth()->user(), (object) $p->getAttributes(), (int) $personnel->P_ID, (int) $personnel->P_SECTION))
            ->pluck('PS_ID')->map(fn ($id) => (int) $id)->all();

        $formations = DB::table('personnel_formation as pf')
            ->join('type_formation as tf', 'tf.TF_CODE', '=', 'pf.TF_CODE')
            ->join('poste as ps', 'ps.PS_ID', '=', 'pf.PS_ID')
            ->where('pf.P_ID', $personnel->P_ID)
            ->select(
                'pf.PF_ID', 'pf.PS_ID', 'pf.TF_CODE', 'pf.PF_DATE', 'pf.PF_LIEU',
                'pf.PF_RESPONSABLE', 'pf.PF_DIPLOME', 'pf.PF_COMMENT', 'pf.E_CODE',
                'tf.TF_LIBELLE', 'ps.TYPE as PS_TYPE', 'ps.DESCRIPTION as PS_DESC'
            )
            ->orderByDesc('pf.PF_DATE')
            ->get();

        $formationTypes = DB::table('type_formation')
            ->orderBy('TF_CODE')
            ->get(['TF_CODE', 'TF_LIBELLE']);

        $typesPaiement = PaymentType::query()
            ->orderBy('TP_DESCRIPTION')
            ->get(['TP_ID', 'TP_DESCRIPTION']);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get(['P_CODE', 'P_DESCRIPTION']);

        $gps = DB::table('gps')->where('P_ID', $personnel->P_ID)->first();

        // All group memberships (ob_personnel_group).
        $personnelGroups = DB::table('ob_personnel_group as pg')
            ->join('ob_group as g', 'g.id', '=', 'pg.group_id')
            ->where('pg.person_id', $personnel->P_ID)
            ->orderBy('g.name')
            ->pluck('g.name');

        // All section memberships (ob_personnel_section).
        $personnelSections = DB::table('ob_personnel_section as ps')
            ->join('section as s', 's.S_ID', '=', 'ps.section_id')
            ->where('ps.person_id', $personnel->P_ID)
            ->orderBy('s.S_CODE')
            ->get(['s.S_CODE', 's.S_DESCRIPTION']);

        // Section-scoped role assignments (ob_user_assignment).
        $roleAssignments = DB::table('ob_user_assignment as a')
            ->join('ob_group as g', 'g.id', '=', 'a.group_id')
            ->leftJoin('section as s', 's.S_ID', '=', 'a.section_id')
            ->where('a.person_id', $personnel->P_ID)
            ->orderBy('s.S_DESCRIPTION')
            ->get(['a.id', 'a.section_id', 'g.name as role_name', 's.S_CODE as section_code', 's.S_DESCRIPTION as section_name'])
            ->each(fn ($r) => $r->section_name = $r->section_id < 0
                ? '(global)'
                : ($r->section_code ? Typography::join($r->section_code, $r->section_name) : 'Section '.$r->section_id));

        $cotisations = $personnel->cotisations->sortByDesc('ANNEE');
        $today = now()->toDateString();
        $warn30 = now()->addDays(30)->toDateString();

        // Homonym detection: same surname + first name, different record.
        $homonyms = DB::table('pompier as p')
            ->join('section as s', 'p.P_SECTION', '=', 's.S_ID')
            ->where('p.P_NOM', $personnel->P_NOM)
            ->whereRaw('LOWER(p.P_PRENOM) = LOWER(?)', [$personnel->P_PRENOM])
            ->where('p.P_ID', '!=', $personnel->P_ID)
            ->select('p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_BIRTHDATE', 'p.P_SEXE',
                'p.P_STATUT', 'p.P_OLD_MEMBER', 's.S_CODE', 's.S_DESCRIPTION')
            ->get();

        // Clothing (tenues/dotation) assigned to this person.
        $tenues = DB::table('materiel as m')
            ->join('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
            ->leftJoin('taille_vetement as tv', 'tv.TV_ID', '=', 'm.TV_ID')
            ->where('m.AFFECTED_TO', $personnel->P_ID)
            ->where('tm.TM_USAGE', 'Habillement')
            ->orderBy('tm.TM_CODE')
            ->select('m.MA_ID', 'm.MA_MODELE', 'm.MA_ANNEE', 'm.MA_NB', 'tm.TM_CODE', 'tm.TM_DESCRIPTION', 'tv.TV_NAME')
            ->get();

        // The profile side-nav is generated client-side from the rendered
        // [data-pers-section] blocks (see ob-personnel-show.js), so there is no
        // server-side menu list to keep in sync with the blade order/visibility.

        // Contact handles (contact_type + personnel_contact).
        $contactHandles = DB::table('contact_type as ct')
            ->leftJoin('personnel_contact as pc', function ($j) use ($personnel) {
                $j->on('pc.CT_ID', '=', 'ct.CT_ID')->where('pc.P_ID', '=', $personnel->P_ID);
            })
            ->orderBy('ct.CT_ID')
            ->select('ct.CT_ID', 'ct.CONTACT_TYPE', 'ct.CT_ICON', 'pc.CONTACT_VALUE')
            ->get();

        return view('personnel.show', [
            'personnel' => $personnel,
            'groupe2' => $personnel->groupe2,
            'company' => $company,
            'participation' => $participation,
            'postes' => $postes,
            'editableCompetences' => $editableCompetences,
            'attachments' => app(AttachmentService::class)->canSeeRecord(auth()->user(), 'personnel', (int) $personnel->P_ID)
                ? app(AttachmentService::class)->panel(auth()->user(), 'personnel', (int) $personnel->P_ID) : null,
            'typesPaiement' => $typesPaiement,
            'periodes' => $periodes,
            'gps' => $gps,
            'cotisations' => $cotisations,
            'today' => $today,
            'warn30' => $warn30,
            'roleAssignments' => $roleAssignments,
            'personnelGroups' => $personnelGroups,
            'personnelSections' => $personnelSections,
            'contactHandles' => $contactHandles,
            'customFields' => app(CustomFieldService::class)->forProfile($personnel, auth()->user()),
            // Bank details (SEPA debits): permission 53 edits, the member reads their own.
            'bankAccount' => auth()->user()->hasPermission(53) || (int) auth()->id() === (int) $personnel->P_ID
                ? DB::table('compte_bancaire')->where('CB_TYPE', 'P')->where('CB_ID', $personnel->P_ID)->first()
                : false,
            'homonyms' => $homonyms,
            'tenues' => $tenues,
            'formations' => $formations,
            'canAttest' => $this->mayAttest($personnel),
            'duplicatas' => $this->duplicataEvents($personnel, $formations),
            'fiscalYear' => $this->fiscalYear($personnel),
            'duesDocuments' => (int) auth()->user()->P_ID === (int) $personnel->P_ID || auth()->user()->hasPermissionInSection(59, (int) $personnel->P_SECTION),
            'formationTypes' => $formationTypes,
            'memberExpenses' => $files->expenses(auth()->user(), $personnel),
            'memberAvailability' => $files->availability(auth()->user(), $personnel, (int) request()->integer('month')),
            'memberCalendar' => $files->calendar(auth()->user(), $personnel),
            'memberAbsences' => $files->absences(auth()->user(), $personnel),
        ]);
    }

    /** Save social/communication handles for a person. */
    public function updateContacts(Request $request, Personnel $personnel): RedirectResponse
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID) {
            abort_unless($user->hasPermission(2), 403);
        }

        $contactTypes = DB::table('contact_type')->pluck('CT_ID')->all();

        foreach ($contactTypes as $ctId) {
            $key = 'c'.$ctId;
            $value = trim((string) $request->input($key, ''));

            $existing = DB::table('personnel_contact')
                ->where('P_ID', $personnel->P_ID)
                ->where('CT_ID', $ctId)
                ->value('CONTACT_VALUE');

            if ($value === '' && $existing !== null) {
                DB::table('personnel_contact')
                    ->where('P_ID', $personnel->P_ID)
                    ->where('CT_ID', $ctId)
                    ->delete();
            } elseif ($value !== '' && $existing === null) {
                DB::table('personnel_contact')->insert([
                    'CT_ID' => $ctId,
                    'P_ID' => $personnel->P_ID,
                    'CONTACT_VALUE' => $value,
                    'CONTACT_DATE' => now(),
                ]);
            } elseif ($value !== '' && $value !== $existing) {
                DB::table('personnel_contact')
                    ->where('P_ID', $personnel->P_ID)
                    ->where('CT_ID', $ctId)
                    ->update(['CONTACT_VALUE' => $value, 'CONTACT_DATE' => now()]);
            }
        }

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.identifiants_contact_mis_jour'));
    }

    /**
     * Save a member's bank details (compte_bancaire, CB_TYPE 'P'), used by the
     * SEPA direct debits. Permission 53 only, as legacy save_info_adherent.php;
     * the change is logged without the account number.
     */
    public function updateBankAccount(Request $request, Personnel $personnel): RedirectResponse
    {
        $back = route('personnel.show', [$personnel, 'tab' => 'dues']);
        $validator = Validator::make($request->all(), [
            'IBAN' => ['nullable', 'string', 'max:42', new Iban],
            'BIC' => ['nullable', 'string', 'regex:/^[A-Za-z]{6}[A-Za-z0-9]{2}([A-Za-z0-9]{3})?$/'],
        ], ['BIC.regex' => __('validation.custom.bic.invalid')]);
        if ($validator->fails()) {
            return redirect()->to($back)->withErrors($validator, 'bank')->withInput();
        }
        $v = $validator->validated();

        $iban = Iban::normalize($v['IBAN'] ?? '');
        $bic = strtoupper(trim($v['BIC'] ?? ''));
        $key = ['CB_TYPE' => 'P', 'CB_ID' => $personnel->P_ID];
        $old = DB::table('compte_bancaire')->where($key)->first();

        if ($iban === '' && $bic === '') {
            DB::table('compte_bancaire')->where($key)->delete();
        } else {
            // The legacy RIB columns are NOT NULL without default; a French
            // IBAN carries them (bank 5, branch 5, account 11, key 2).
            $fr = str_starts_with($iban, 'FR') && strlen($iban) === 27;
            DB::table('compte_bancaire')->updateOrInsert($key, [
                'IBAN' => $iban,
                'BIC' => $bic,
                'ETABLISSEMENT' => $fr ? substr($iban, 4, 5) : '',
                'GUICHET' => $fr ? substr($iban, 9, 5) : '',
                'COMPTE' => $fr ? substr($iban, 14, 11) : '',
                'CLE_RIB' => $fr ? substr($iban, 25, 2) : '',
                'UPDATE_DATE' => ($old && $old->IBAN === $iban) ? $old->UPDATE_DATE : now(),
            ]);
        }

        if (($old->IBAN ?? '') !== $iban || ($old->BIC ?? '') !== $bic) {
            Audit::activity('personnel.bank_account_changed', [
                'target' => $personnel->P_ID,
                'iban_end' => $iban === '' ? null : substr($iban, -4),
            ]);
        }

        return redirect()->to($back)->with('success', __('personnel.bank_saved'));
    }

    /**
     * Save custom field values (custom_field_personnel). The member may edit
     * their own modifiable fields; permission 2 edits all of them. Fields the
     * viewer may not edit are ignored even if posted (CustomFieldService).
     */
    public function updateCustomFields(Request $request, Personnel $personnel, CustomFieldService $customFields): RedirectResponse
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID) {
            abort_unless($user->hasPermission(2), 403);
        }

        $back = route('personnel.show', [$personnel, 'tab' => 'custom-fields']);
        $validator = Validator::make(
            $request->all(),
            $customFields->rules($personnel, $user),
            ['regex' => __('personnel.custom_field_too_long')], // numeric length check
            $customFields->attributeNames(),
        );
        if ($validator->fails()) {
            return redirect()->to($back)->withErrors($validator, 'customFields')->withInput();
        }

        $customFields->save($personnel, $user, $validator->validated());

        return redirect()->to($back)->with('success', __('personnel.custom_fields_saved'));
    }

    public function updateSalarie(Request $request, Personnel $personnel): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission(2), 403);

        $validated = $request->validate([
            'TS_HEURES' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'TS_HEURES_PAR_JOUR' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'TS_JOURS_CP_PAR_AN' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'TS_HEURES_PAR_AN' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'TS_HEURES_A_RECUPERER' => ['nullable', 'numeric', 'min:-9999', 'max:9999'],
            'TS_RELIQUAT_CP' => ['nullable', 'numeric', 'min:-9999', 'max:9999'],
            'TS_RELIQUAT_RTT' => ['nullable', 'numeric', 'min:-9999', 'max:9999'],
        ]);

        DB::table('pompier')->where('P_ID', $personnel->P_ID)->update(array_map(
            fn ($v) => $v === '' || $v === null ? null : (float) $v,
            $validated
        ));

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.donnees_salarie_mises_jour'));
    }

    /**
     * Sync section memberships (ob_personnel_section) from the `sections[]`
     * form input. Guarded by permission 9.
     */
    private function syncSections(Request $request, Personnel $personnel): void
    {
        if (! $request->user()->hasPermission(9)) {
            return;
        }

        // The editor can only add/remove memberships inside their own visible
        // scope; memberships outside it are preserved untouched (the form
        // never displayed them, so their absence from sections[] means
        // nothing).
        $editable = $this->sectionScope->visibleSectionIds()
            ?? Section::pluck('S_ID')->map(fn ($v) => (int) $v)->all();

        $desired = collect($request->input('sections', []))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => in_array($v, $editable, true))
            ->unique();

        // The principal section (P_SECTION) must always be present.
        if ($personnel->P_SECTION !== null) {
            $desired->push((int) $personnel->P_SECTION);
        }
        $desired = $desired->unique()->values();

        ObPersonnelSection::where('person_id', $personnel->P_ID)
            ->whereIn('section_id', $editable)
            ->where('section_id', '!=', (int) $personnel->P_SECTION)
            ->whereNotIn('section_id', $desired)
            ->delete();

        $existing = ObPersonnelSection::where('person_id', $personnel->P_ID)
            ->pluck('section_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        foreach ($desired as $sectionId) {
            if (! in_array($sectionId, $existing, true)) {
                ObPersonnelSection::create([
                    'person_id' => $personnel->P_ID,
                    'section_id' => $sectionId,
                ]);
            }
        }
    }

    /**
     * Sync role assignments (ob_user_assignment) from the `role_assignments[]`
     * form input. Each entry carries a group_id and an optional section_id.
     * Guarded by permission 9.
     */
    private function syncRoles(Request $request, Personnel $personnel): void
    {
        if (! $request->user()->hasPermission(9)) {
            return;
        }

        $validRoleIds = ObGroup::roles()->pluck('id')->map(fn ($v) => (int) $v)->all();

        // Section-scoped roles can only be granted/revoked inside the
        // editor's visible scope; assignments tied to a section outside it
        // are preserved untouched (the form never displayed them).
        $editable = $this->sectionScope->visibleSectionIds()
            ?? Section::pluck('S_ID')->map(fn ($v) => (int) $v)->all();

        $desired = collect($request->input('role_assignments', []))
            ->filter(fn ($a) => isset($a['group_id']) && in_array((int) $a['group_id'], $validRoleIds, true))
            ->map(fn ($a) => [
                'person_id' => $personnel->P_ID,
                'group_id' => (int) $a['group_id'],
                // -1 (ALL) = global sentinel; a real id (incl. root 0) only if
                // it is within the editor's visible scope.
                'section_id' => $this->roleSectionScope($a['section_id'] ?? null, $editable),
            ])
            ->unique(fn ($a) => $a['group_id'].'-'.$a['section_id'])
            ->values();

        ObUserAssignment::where('person_id', $personnel->P_ID)
            ->where(fn ($q) => $q->whereIn('section_id', $editable)
                ->orWhere('section_id', SectionScopeService::ALL)
                ->orWhereNull('section_id'))
            ->delete();

        foreach ($desired as $row) {
            ObUserAssignment::create($row);
        }
    }

    /**
     * Normalise a submitted role section scope: empty/absent → global
     * (SectionScopeService::ALL = -1); a real id (incl. root 0) only when it is
     * inside the editor's visible scope, otherwise falls back to global.
     *
     * @param  int[]  $editable
     */
    private function roleSectionScope(mixed $raw, array $editable): int
    {
        $sid = ($raw === null || $raw === '') ? SectionScopeService::ALL : (int) $raw;

        return in_array($sid, $editable, true) ? $sid : SectionScopeService::ALL;
    }

    /**
     * Sync group memberships (ob_personnel_group) from the `groups[]`
     * form input. Guarded by permission 9.
     */
    private function syncGroups(Request $request, Personnel $personnel): void
    {
        if (! $request->user()->hasPermission(9)) {
            return;
        }

        $validGroupIds = ObGroup::groups()->where('id', '!=', -1)->pluck('id')->map(fn ($v) => (int) $v)->all();

        $desired = collect($request->input('groups', []))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0 && in_array($v, $validGroupIds, true))
            ->unique()
            ->values();

        ObPersonnelGroup::where('person_id', $personnel->P_ID)
            ->where('group_id', '!=', -1)
            ->delete();

        foreach ($desired as $groupId) {
            ObPersonnelGroup::create([
                'person_id' => $personnel->P_ID,
                'group_id' => $groupId,
            ]);
        }
    }

    /**
     * Grant/revoke the super-admin account flag (pompier.P_SUPERADMIN).
     *
     * Only a super-admin may mint or remove another. The last remaining
     * super-admin can never be demoted (returns a warning instead of changing
     * anything) so the organisation can't lock itself out.
     *
     * @return string|null a warning to surface when the change was refused
     */
    private function syncSuperAdmin(Request $request, Personnel $personnel): ?string
    {
        if (! $request->user()->isSuperAdmin()) {
            return null; // only super-admins manage the flag
        }

        $desired = $request->boolean('P_SUPERADMIN');
        $current = (bool) $personnel->P_SUPERADMIN;

        if ($desired === $current) {
            return null;
        }

        if (! $desired && $this->resolver->isLastSuperAdmin((int) $personnel->P_ID)) {
            return __('personnel.last_superadmin');
        }

        $personnel->forceFill(['P_SUPERADMIN' => $desired])->save();

        return null;
    }

    // ── Qualifications (competences) CRUD ────────────────────────────────────

    public function storeQualification(Request $request, Personnel $personnel, CompetenceHierarchyService $hierarchy)
    {
        $validated = $request->validate([
            'PS_ID' => ['required', 'integer', 'exists:poste,PS_ID'],
            'Q_VAL' => ['nullable', 'string', 'max:100'],
            'Q_EXPIRATION' => ['nullable', 'date'],
        ]);
        $this->authorizeQualification($personnel, (int) $validated['PS_ID']);

        $existing = Qualification::where('P_ID', $personnel->P_ID)
            ->where('PS_ID', $validated['PS_ID'])
            ->exists();

        if ($existing) {
            return redirect()->route('personnel.show', $personnel)
                ->with('error', __('messages.personnel.competence_deja_enregistree_pour_membre'));
        }

        Qualification::create([
            'P_ID' => $personnel->P_ID,
            'PS_ID' => $validated['PS_ID'],
            'Q_VAL' => $validated['Q_VAL'] ?: null,
            'Q_EXPIRATION' => $validated['Q_EXPIRATION'] ?: null,
            'Q_UPDATED_BY' => auth()->id(),
            'Q_UPDATE_DATE' => now(),
        ]);

        $prolonged = $hierarchy->prolongLowerExpiries((int) $personnel->P_ID, (int) $validated['PS_ID'], $validated['Q_EXPIRATION'] ?? null);

        return redirect()->route('personnel.show', $personnel)
            ->with('success', $this->qualificationSavedMessage(__('personnel.qualification_added'), $prolonged));
    }

    public function updateQualification(Request $request, Personnel $personnel, int $psId, CompetenceHierarchyService $hierarchy)
    {
        $validated = $request->validate([
            'Q_VAL' => ['nullable', 'string', 'max:100'],
            'Q_EXPIRATION' => ['nullable', 'date'],
        ]);
        $this->authorizeQualification($personnel, $psId);

        Qualification::where('P_ID', $personnel->P_ID)
            ->where('PS_ID', $psId)
            ->update([
                'Q_VAL' => $validated['Q_VAL'] ?: null,
                'Q_EXPIRATION' => $validated['Q_EXPIRATION'] ?: null,
                'Q_UPDATED_BY' => auth()->id(),
                'Q_UPDATE_DATE' => now(),
            ]);

        $prolonged = $hierarchy->prolongLowerExpiries((int) $personnel->P_ID, $psId, $validated['Q_EXPIRATION'] ?? null);

        return redirect()->route('personnel.show', $personnel)
            ->with('success', $this->qualificationSavedMessage(__('personnel.qualification_updated'), $prolonged));
    }

    /** The competence's own permission (poste.F_ID) in the member's section, as in legacy. */
    private function authorizeQualification(Personnel $personnel, int $psId): void
    {
        $service = app(QualificationService::class);
        $poste = $service->poste($psId);
        abort_if($poste === null || ! $service->canEdit(auth()->user(), $poste, (int) $personnel->P_ID, (int) $personnel->P_SECTION), 403);
    }

    private function qualificationSavedMessage(string $message, int $prolonged): string
    {
        if ($prolonged === 0) {
            return $message;
        }

        return $message.' '.trans_choice('personnel.qualification_lower_prolonged', $prolonged, ['count' => $prolonged]);
    }

    public function destroyQualification(Personnel $personnel, int $psId)
    {
        $this->authorizeQualification($personnel, $psId);
        Qualification::where('P_ID', $personnel->P_ID)
            ->where('PS_ID', $psId)
            ->delete();

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.competence_supprimee'));
    }

    // ── Cotisations CRUD ─────────────────────────────────────────────────────

    public function storeDues(Request $request, Personnel $personnel)
    {
        $validated = $request->validate([
            'ANNEE' => ['required', 'integer', 'min:1990', 'max:2100'],
            'PERIODE_CODE' => ['nullable', 'string', 'max:20'],
            'PC_DATE' => ['required', 'date'],
            'MONTANT' => ['required', 'numeric', 'min:0'],
            'TP_ID' => ['nullable', 'integer', 'exists:type_paiement,TP_ID'],
            'REMBOURSEMENT' => ['boolean'],
            'COMMENTAIRE' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['P_ID'] = $personnel->P_ID;
        $validated['REMBOURSEMENT'] = $request->boolean('REMBOURSEMENT') ? 1 : 0;
        $validated['TP_ID'] = $validated['TP_ID'] ?? 0;

        Dues::create($validated);

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.cotisation_enregistree'));
    }

    public function updateDues(Request $request, Personnel $personnel, int $pcId)
    {
        $validated = $request->validate([
            'ANNEE' => ['required', 'integer', 'min:1990', 'max:2100'],
            'PERIODE_CODE' => ['nullable', 'string', 'max:20'],
            'PC_DATE' => ['required', 'date'],
            'MONTANT' => ['required', 'numeric', 'min:0'],
            'TP_ID' => ['nullable', 'integer', 'exists:type_paiement,TP_ID'],
            'REMBOURSEMENT' => ['boolean'],
            'COMMENTAIRE' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['REMBOURSEMENT'] = $request->boolean('REMBOURSEMENT') ? 1 : 0;
        $validated['TP_ID'] = $validated['TP_ID'] ?? 0;

        Dues::where('PC_ID', $pcId)
            ->where('P_ID', $personnel->P_ID)
            ->update($validated);

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.dues_mise_jour'));
    }

    public function destroyDues(Personnel $personnel, int $pcId)
    {
        Dues::where('PC_ID', $pcId)
            ->where('P_ID', $personnel->P_ID)
            ->delete();

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.cotisation_supprimee'));
    }

    // ── Trainings (formations) CRUD ──────────────────────────────────────────────

    public function storeTraining(Request $request, Personnel $personnel)
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID) {
            abort_unless($user->hasPermission(40), 403);
        }
        abort_unless($user->hasPermission(4), 403);

        $validated = $request->validate([
            'PS_ID' => ['required', 'integer', 'exists:poste,PS_ID'],
            'TF_CODE' => ['required', 'string', 'max:5', 'exists:type_formation,TF_CODE'],
            'PF_DATE' => ['required', 'date'],
            'PF_LIEU' => ['nullable', 'string', 'max:100'],
            'PF_RESPONSABLE' => ['nullable', 'string', 'max:100'],
            'PF_DIPLOME' => ['nullable', 'string', 'max:50'],
            'PF_COMMENT' => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('personnel_formation')->insert(array_merge($validated, [
            'P_ID' => $personnel->P_ID,
            'PF_UPDATE_BY' => $user->P_ID,
            'PF_UPDATE_DATE' => now()->toDateString(),
        ]));

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.formation_enregistree'));
    }

    public function updateTraining(Request $request, Personnel $personnel, int $pfId)
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID) {
            abort_unless($user->hasPermission(40), 403);
        }
        abort_unless($user->hasPermission(4), 403);

        $validated = $request->validate([
            'TF_CODE' => ['required', 'string', 'max:5', 'exists:type_formation,TF_CODE'],
            'PF_DATE' => ['required', 'date'],
            'PF_LIEU' => ['nullable', 'string', 'max:100'],
            'PF_RESPONSABLE' => ['nullable', 'string', 'max:100'],
            'PF_DIPLOME' => ['nullable', 'string', 'max:50'],
            'PF_COMMENT' => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('personnel_formation')
            ->where('PF_ID', $pfId)
            ->where('P_ID', $personnel->P_ID)
            ->update(array_merge($validated, [
                'PF_UPDATE_BY' => $user->P_ID,
                'PF_UPDATE_DATE' => now()->toDateString(),
            ]));

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.formation_mise_jour'));
    }

    public function destroyTraining(Personnel $personnel, int $pfId)
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID) {
            abort_unless($user->hasPermission(40), 403);
        }
        abort_unless($user->hasPermission(4), 403);

        DB::table('personnel_formation')
            ->where('PF_ID', $pfId)
            ->where('P_ID', $personnel->P_ID)
            ->delete();

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.formation_supprimee'));
    }

    public function exportFormationsXls(Personnel $personnel)
    {
        $user = auth()->user();
        abort_unless(
            (int) $user->P_ID === (int) $personnel->P_ID || $user->hasPermission(40),
            403
        );

        $rows = DB::table('personnel_formation as pf')
            ->join('type_formation as tf', 'tf.TF_CODE', '=', 'pf.TF_CODE')
            ->join('poste as ps', 'ps.PS_ID', '=', 'pf.PS_ID')
            ->where('pf.P_ID', $personnel->P_ID)
            ->select(
                'ps.TYPE as PS_TYPE', 'pf.PF_DATE', 'tf.TF_LIBELLE',
                'pf.PF_DIPLOME', 'pf.PF_LIEU', 'pf.PF_RESPONSABLE', 'pf.PF_COMMENT'
            )
            ->orderByDesc('pf.PF_DATE')
            ->get();

        $columns = [
            ['Type',            fn ($r) => $r->PS_TYPE],
            ['Date',            fn ($r) => $r->PF_DATE ? Carbon::parse($r->PF_DATE)->format('d/m/Y') : ''],
            [__('messages.personnel.type_formation'), fn ($r) => $r->TF_LIBELLE],
            [__('messages.personnel.diploma_no'),      fn ($r) => $r->PF_DIPLOME ?? ''],
            ['Lieu',            fn ($r) => $r->PF_LIEU ?? ''],
            [__('messages.personnel.delivre_par'),     fn ($r) => $r->PF_RESPONSABLE ?? ''],
            ['Commentaire',     fn ($r) => $r->PF_COMMENT ?? ''],
        ];

        $name = 'Formations_'.mb_strtoupper($personnel->P_NOM).'_'.$personnel->P_PRENOM.'_'.date('Ymd');

        return (new TableExportService)->toXlsx($columns, $rows, $name, [
            'sheetTitle' => 'Formations',
            'freezeHeader' => true,
            'repeatHeader' => true,
        ]);
    }

    // ── Exports ─────────────────────────────────────────────────────────────────

    public function exportXls(Request $request, PersonnelList $list)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->personnelColumns());
        $items = $this->listSearch($this->scopedQuery($request), $list, $request, fn ($q) => $q->orderBy('pompier.P_NOM'))
            ->with(['section'])->get(self::LIST_SELECT);

        return $service->toXlsx($columns, $items, 'Personnel_'.date('Ymd'), ['sheetTitle' => 'Personnel']);
    }

    public function exportCsv(Request $request, PersonnelList $list)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->personnelColumns());
        $items = $this->listSearch($this->scopedQuery($request), $list, $request, fn ($q) => $q->orderBy('pompier.P_NOM'))
            ->with(['section'])->get(self::LIST_SELECT);

        return $service->toCsv($columns, $items, 'Personnel_'.date('Ymd'));
    }

    public function exportPdf(Request $request, PersonnelList $list)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->personnelColumns());
        $items = $this->listSearch($this->scopedQuery($request), $list, $request, fn ($q) => $q->orderBy('pompier.P_NOM'))
            ->with(['section'])->get(self::LIST_SELECT);

        return $service->toPdf($columns, $items, 'Personnel_'.date('Ymd'), 'Personnel');
    }

    public function exportEmailList(Request $request): Response
    {
        $ids = $this->resolveExportIds($request);
        abort_if(empty($ids), 422, __('messages.personnel.aucune_personne_selectionnee'));

        $people = DB::table('pompier')
            ->whereIn('P_ID', $ids)
            ->whereNotNull('P_EMAIL')
            ->where('P_EMAIL', '!=', '')
            ->orderBy('P_NOM')
            ->select('P_NOM', 'P_PRENOM', 'P_EMAIL')
            ->get();

        $lines = $people->map(fn ($p) => '"'.Str::ucfirst(mb_strtolower($p->P_PRENOM)).' '.mb_strtoupper($p->P_NOM).'" <'.$p->P_EMAIL.'>')->implode("\r\n");

        return response($lines, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="emails.txt"',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function exportContactsCsv(Request $request): Response
    {
        $ids = $this->resolveExportIds($request);
        abort_if(empty($ids), 422, __('messages.personnel.aucune_personne_selectionnee'));

        $people = DB::table('pompier')
            ->whereIn('P_ID', $ids)
            ->whereNotNull('P_EMAIL')
            ->where('P_EMAIL', '!=', '')
            ->orderBy('P_NOM')
            ->select('P_NOM', 'P_PRENOM', 'P_EMAIL')
            ->get();

        $csv = __('messages.personnel.prenom_nom_adresse_messagerie_r');
        foreach ($people as $p) {
            $csv .= Str::ucfirst(mb_strtolower($p->P_PRENOM)).','.mb_strtoupper($p->P_NOM).','.$p->P_EMAIL."\r\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="contacts.csv"',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
        ]);
    }

    private function resolveExportIds(Request $request): array
    {
        $raw = $request->input('SelectionMail', $request->input('destid', ''));

        return array_filter(array_map('intval', explode(',', (string) $raw)));
    }

    public function exportMeetingsXls(Personnel $personnel): Response
    {
        $user = auth()->user();
        abort_unless(
            (int) $user->P_ID === (int) $personnel->P_ID || $user->hasPermission(2),
            403
        );

        $rows = DB::select("
            SELECT e.E_LIBELLE, e.E_LIEU,
                   DATE_FORMAT(eh.EH_DATE_DEBUT,'%d-%m-%Y') AS datedeb,
                   DATE_FORMAT(eh.EH_DATE_FIN,'%d-%m-%Y')   AS datefin,
                   DATE_FORMAT(eh.EH_DEBUT,'%H:%i')         AS eh_debut,
                   DATE_FORMAT(eh.EH_FIN,'%H:%i')           AS eh_fin,
                   DATE_FORMAT(ep.EP_DATE_DEBUT,'%d-%m-%Y') AS epdatedeb,
                   DATE_FORMAT(ep.EP_DATE_FIN,'%d-%m-%Y')   AS epdatefin,
                   DATE_FORMAT(ep.EP_DEBUT,'%H:%i')         AS ep_debut,
                   DATE_FORMAT(ep.EP_FIN,'%H:%i')           AS ep_fin,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN DATE_FORMAT(SUBTIME(eh.EH_DEBUT,'0:30:0'),'%H:%i')
                        ELSE DATE_FORMAT(SUBTIME(eh.EH_DEBUT,'1:0:0'),'%H:%i') END AS depart,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN DATE_FORMAT(ADDTIME(ep.EP_FIN,'0:30:0'),'%H:%i')
                        ELSE DATE_FORMAT(ADDTIME(eh.EH_FIN,'1:0:0'),'%H:%i') END AS retour,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN DATE_FORMAT(SUBTIME(ep.EP_DEBUT,'0:30:0'),'%H:%i')
                        ELSE DATE_FORMAT(SUBTIME(ep.EP_DEBUT,'1:0:0'),'%H:%i') END AS depart_p,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN DATE_FORMAT(ADDTIME(ep.EP_FIN,'0:30:0'),'%H:%i')
                        ELSE DATE_FORMAT(ADDTIME(ep.EP_FIN,'1:0:0'),'%H:%i') END AS retour_p,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN ep.EP_DUREE + 1 ELSE ep.EP_DUREE + 2 END AS duree_p,
                   CASE WHEN (ep.EP_KM <= 30 OR ep.EP_KM IS NULL)
                        THEN eh.EH_DUREE + 1 ELSE eh.EH_DUREE + 2 END AS duree,
                   ep.EP_ASA, ep.EP_DAS, ep.EP_KM
            FROM evenement e
            JOIN evenement_participation ep ON ep.E_CODE = e.E_CODE
            JOIN evenement_horaire eh       ON eh.E_CODE = ep.E_CODE AND eh.EH_ID = ep.EH_ID
            WHERE ep.P_ID = ?
              AND e.E_CANCELED = 0
              AND e.TE_CODE = 'REU'
            ORDER BY eh.EH_DATE_DEBUT DESC, eh.EH_DEBUT DESC
        ", [$personnel->P_ID]);

        $nom = mb_strtoupper($personnel->P_NOM);
        $prenom = Str::ucfirst(mb_strtolower($personnel->P_PRENOM));
        $city = $personnel->P_CITY ?? '';

        $totKmAller = 0.0;
        $totKmRetour = 0.0;
        $totDuree = 0.0;
        $totKm = 0.0;

        /** @var list<array<string,mixed>> $items */
        $items = [];
        foreach ($rows as $r) {
            $hasOverride = ! empty($r->epdatedeb);
            $datedeb = $hasOverride ? (string) $r->epdatedeb : (string) $r->datedeb;
            $datefin = $hasOverride ? (string) $r->epdatefin : (string) $r->datefin;
            $depart = $hasOverride ? (string) $r->depart_p : (string) $r->depart;
            $retour = $hasOverride ? (string) $r->retour_p : (string) $r->retour;
            $duree = (float) ($hasOverride ? $r->duree_p : $r->duree);
            $km = (float) ($r->EP_KM ?? 0);
            $kmAller = round($km / 2, 1);

            $totKmAller += $kmAller;
            $totKmRetour += $kmAller;
            $totDuree += $duree;
            $totKm += $km;

            $items[] = [
                'libelle' => (string) ($r->E_LIBELLE ?? ''),
                'nom' => $nom,
                'prenom' => $prenom,
                'depart' => $city,
                'lieu' => (string) ($r->E_LIEU ?? ''),
                'datedeb' => $datedeb,
                'hdep' => $depart,
                'kmaller' => $kmAller,
                'datefin' => $datefin,
                'hret' => $retour,
                'retour' => $city,
                'kmretour' => $kmAller,
                'asa' => $r->EP_ASA ? 'oui' : '',
                'das' => $r->EP_DAS ? 'oui' : '',
                'duree' => $duree,
                'km' => $km,
            ];
        }

        $items[] = [
            'libelle' => 'TOTAL '.count($rows).' participations',
            'nom' => '', 'prenom' => '', 'depart' => '', 'lieu' => '',
            'datedeb' => '', 'hdep' => '', 'kmaller' => $totKmAller,
            'datefin' => '', 'hret' => '', 'retour' => '', 'kmretour' => $totKmRetour,
            'asa' => '', 'das' => '', 'duree' => $totDuree,   'km' => $totKm,
        ];

        $fn = fn (string $key) => fn (array $r): mixed => $r[$key];
        $columns = [
            [__('messages.personnel.nature_deplacement'), $fn('libelle')],
            [__('messages.personnel.nom'),                   $fn('nom')],
            [__('messages.personnel.prenom'),                $fn('prenom')],
            [__('messages.personnel.lieu_depart'),        $fn('depart')],
            [__('messages.personnel.lieu_reunion'),       $fn('lieu')],
            [__('messages.personnel.date_depart'),           $fn('datedeb')],
            [__('messages.personnel.heure_depart'),          $fn('hdep')],
            ['km aller',              $fn('kmaller')],
            [__('messages.personnel.date_retour'),           $fn('datefin')],
            ['Heure retour',          $fn('hret')],
            ['Lieu retour',           $fn('retour')],
            ['km retour',             $fn('kmretour')],
            ['ASA',                   $fn('asa')],
            ['DAS',                   $fn('das')],
            ["Nombre d'heures",       $fn('duree')],
            [__('messages.personnel.total_km'),              $fn('km')],
        ];

        $service = new TableExportService;
        $filename = 'Reunions_'.Str::ascii($nom.'_'.$prenom).'_'.date('Ymd');

        return $service->toXlsx($columns, $items, $filename, [
            'sheetTitle' => mb_substr($nom.' '.$prenom, 0, 30),
            'freezeHeader' => true,
            'repeatHeader' => true,
            'zoomScale' => 85,
        ]);
    }

    public function exportVcard(Personnel $personnel)
    {
        $personnel->load('section');
        $service = new PersonnelExportService;
        $vcf = $service->buildVcard($personnel);

        $filename = Str::ascii(mb_strtoupper($personnel->P_NOM).'_'.$personnel->P_PRENOM).'.vcf';

        return response($vcf, 200, [
            'Content-Type' => 'text/vcard; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Identity QR code for a personnel (legacy qrcode.php / qrcode_pic.php).
     * Everyone may view their own; viewing another member's requires the
     * technical-admin permission (legacy check_rights($id, 14)).
     */
    public function qrCode(Personnel $personnel, QrCodeService $qrCode): View
    {
        if (auth()->id() !== $personnel->P_ID && ! auth()->user()->hasPermission(14)) {
            abort(403);
        }

        $personnel->loadMissing(['section', 'country']);

        $text = (new PersonnelExportService)->buildQrText($personnel);

        return view('personnel.qr-code', [
            'personnel' => $personnel,
            'qrSvg' => $qrCode->svg($text),
        ]);
    }

    /** Volunteer passport (legacy livret): the member, or a member of a section the user sees. */
    public function logbook(Personnel $personnel, PdfService $pdf): Response
    {
        abort_unless($this->mayPrintCard((int) $personnel->P_ID, (int) $personnel->P_SECTION), 403);
        $personnel->load('section');

        return $pdf->download((new PersonnelExportService)->logbook($personnel), 'livret-'.Str::slug((string) $personnel->P_NOM));
    }

    /**
     * Training activities of the member whose diploma can be printed again as
     * a duplicata: passed, printable diploma, own profile or permission 48.
     *
     * @param  Collection<int, \stdClass>  $formations
     * @return list<int>
     */
    private function duplicataEvents(Personnel $personnel, Collection $formations): array
    {
        $diplomas = app(DiplomaService::class);
        $codes = $formations->pluck('E_CODE')->filter()->unique();
        $passed = DB::table('personnel_formation')->where('P_ID', $personnel->P_ID)->where('PF_ADMIS', 1)->whereIn('E_CODE', $codes)->pluck('E_CODE')->all();
        $out = [];
        foreach (DB::table('evenement')->whereIn('E_CODE', $passed)->get() as $event) {
            $modes = $diplomas->modes($event);
            $allowed = (int) $personnel->P_ID === (int) auth()->id() || $diplomas->canPrint(auth()->user(), $event);
            if ($allowed && (in_array('preview', $modes, true) || in_array('full', $modes, true))) {
                $out[] = (int) $event->E_CODE;
            }
        }

        return $out;
    }

    /** The member card as a server PDF (badge model of the member's section). */
    public function card(Personnel $personnel, DocumentModelService $models, PdfService $pdf): Response
    {
        abort_unless($this->mayPrintCard((int) $personnel->P_ID, (int) $personnel->P_SECTION), 403);
        $personnel->load('section');
        $bytes = $models->renderCards([(new PersonnelExportService)->cardRecord($personnel)], 'cards', __('personnel.export_carte'));

        return $pdf->download($bytes, 'carte-'.Str::slug((string) $personnel->P_NOM).'.pdf');
    }

    /**
     * Personnel ▸ Badges (legacy pdf.php?pdf=badge): the cards of the selected members of
     * the sections the user sees, as a server PDF: ten to an A4 sheet, or one per page.
     */
    public function badges(Request $request, DocumentModelService $models, PdfService $pdf): Response
    {
        $ids = collect((array) $request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->take(500)->values()->all();
        $export = new PersonnelExportService;
        $cards = Personnel::with('section')->whereIn('P_ID', $ids)->orderBy('P_NOM')->orderBy('P_PRENOM')->get()
            ->filter(fn (Personnel $p) => $this->mayPrintCard((int) $p->P_ID, (int) $p->P_SECTION))
            ->map(fn (Personnel $p) => $export->cardRecord($p))
            ->values()->all();
        $layout = $request->input('layout') === 'cards' ? 'cards' : 'sheet';

        return $pdf->download($models->renderCards($cards, $layout, __('personnel.bulk_badge_label'), __('personnel.badges_empty')), now()->format('Ymd').'-badges.pdf');
    }

    /** Own card, or a member of a section the user sees. */
    private function mayPrintCard(int $personId, int $sectionId): bool
    {
        if ($personId === (int) auth()->id()) {
            return true;
        }
        $visible = $this->sectionScope->visibleSectionIds();

        return $visible === null || in_array($sectionId, $visible, true);
    }

    // ── Shared query builder (used by index() and the XLS/CSV exports) ─────────

    /** Section-scoped members: the list adds the list search (position and status are criteria). */
    private function scopedQuery(Request $request): EloquentBuilder
    {
        $query = Personnel::query();
        $this->sectionScope->apply($query, 'P_SECTION', $this->sectionScope->sectionFilter($request), (bool) $request->integer('subsections', 1));

        return $query;
    }

    /**
     * Section-scoped members narrowed by ?position= / ?category= (photo
     * directory; its own name search is added by the caller).
     */
    private function buildFilteredQuery(Request $request): EloquentBuilder
    {
        $position = (string) $request->string('position', 'actif');
        $category = (string) $request->string('category', 'INT');

        $query = Personnel::query();

        if ($position === 'actif') {
            $query->where('P_OLD_MEMBER', 0)->where('GP_ID', '<>', -1);
        } elseif ($position === 'archive') {
            $query->where('P_OLD_MEMBER', '>', 0);
        } elseif ($position === 'bloqued') {
            $query->where('GP_ID', -1)->where('P_OLD_MEMBER', 0);
        }

        if ($category !== '' && $category !== 'ALL') {
            if ($category === 'INT') {
                $query->where('P_STATUT', '<>', 'EXT');
            } else {
                $query->where('P_STATUT', $category);
            }
        }

        $this->sectionScope->apply($query, 'P_SECTION', $this->sectionScope->sectionFilter($request), (bool) $request->integer('subsections', 1));

        return $query;
    }

    private function searchByText(EloquentBuilder $query, string $search): EloquentBuilder
    {
        if ($search !== '') {
            $query->where(function ($inner) use ($search): void {
                foreach (['P_NOM', 'P_PRENOM', 'P_CODE', 'P_EMAIL', 'P_PHONE', 'P_PHONE2', 'P_GRADE', 'P_ADDRESS', 'P_ZIP_CODE', 'P_CITY'] as $col) {
                    $inner->orWhere($col, 'like', "%{$search}%");
                }
            });
        }

        return $query;
    }

    public function create(): View
    {
        $companies = DB::table('company')->orderBy('C_NAME')->get(['C_ID', 'C_NAME']);
        $allPersonnel = Personnel::query()
            ->where('P_OLD_MEMBER', 0)
            ->orderBy('P_NOM')->orderBy('P_PRENOM')
            ->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_PHONE', 'P_EMAIL']);

        return view('personnel.form', [
            'personnel' => null,
            'company' => null,
            'participationCount' => 0,
            'sections' => $this->visibleSections(),
            'companies' => $companies,
            'allPersonnel' => $allPersonnel,
            'allRoles' => ObGroup::roles()->orderBy('name')->get(['id', 'name']),
            'allGroups' => ObGroup::groups()->where('id', '!=', -1)->orderBy('name')->get(['id', 'name']),
            'currentSectionIds' => [],
            'currentRoleAssignments' => [],
            'currentGroupIds' => [],
            'gradeOptions' => $this->gradeOptions(),
        ]);
    }

    /**
     * Active grades grouped by category label for the P_GRADE dropdown, or null
     * when the grades feature is disabled (the form then hides the field
     * entirely: @feature('grades') skips rendering it).
     *
     * @return Collection<string,Collection<int,\stdClass>>|null
     */
    private function gradeOptions(): ?Collection
    {
        if (! app(FeatureService::class)->isEnabled('grades')) {
            return null;
        }

        return DB::table('grade as g')
            ->leftJoin('categorie_grade as cg', 'cg.CG_CODE', '=', 'g.G_CATEGORY')
            ->where('g.G_FLAG', 1)
            ->where(fn ($q) => $q->whereNull('cg.CG_ACTIVE')->orWhere('cg.CG_ACTIVE', 1))
            ->orderBy('g.G_CATEGORY')->orderByDesc('g.G_LEVEL')
            ->get(['g.G_GRADE', 'g.G_DESCRIPTION', 'cg.CG_DESCRIPTION as cat_label'])
            ->groupBy(fn ($g) => $g->cat_label ?: __('common.empty_value'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'P_CIVILITE' => 'nullable|integer',
            'P_CODE' => 'required|string|max:20|unique:pompier,P_CODE',
            'P_PRENOM' => 'required|string|max:25',
            'P_PRENOM2' => 'nullable|string|max:25',
            'P_NOM' => 'required|string|max:30',
            'P_NOM_NAISSANCE' => 'nullable|string|max:30',
            'P_SEXE' => 'nullable|in:M,F',
            'P_GRADE' => 'nullable|string|max:6',
            'P_PROFESSION' => 'nullable|string|max:6',
            'P_STATUT' => 'required|string|max:5',
            'P_SECTION' => 'required|integer|exists:section,S_ID',
            'P_DATE_ENGAGEMENT' => 'nullable|date',
            'P_FIN' => 'nullable|date',
            'P_ABBREGE' => 'nullable|string|max:20',
            'P_EMAIL' => 'nullable|email|max:60',
            'P_PHONE' => ['nullable', 'string', 'max:20', new Phone],
            'P_PHONE2' => ['nullable', 'string', 'max:20', new Phone],
            'P_ADDRESS' => 'nullable|string|max:150',
            'P_ZIP_CODE' => 'nullable|string|max:6',
            'P_CITY' => 'nullable|string|max:30',
            'P_PAYS' => 'nullable|string|max:50',
            'P_RELATION_PRENOM' => 'nullable|string|max:50',
            'P_RELATION_NOM' => 'nullable|string|max:50',
            'P_RELATION_PHONE' => 'nullable|string|max:20',
            'P_RELATION_MAIL' => 'nullable|email|max:100',
            'P_URGENCE_PERSON_ID' => 'nullable|integer|exists:pompier,P_ID',
            'P_BIRTHDATE' => 'nullable|date',
            'P_BIRTHPLACE' => 'nullable|string|max:50',
            'P_BIRTH_DEP' => 'nullable|string|max:3',
            'P_LICENCE' => 'nullable|string|max:30',
            'P_LICENCE_DATE' => 'nullable|date',
            'P_LICENCE_EXPIRY' => 'nullable|date',
            'DATE_NPAI' => 'nullable|date',
            'OBSERVATION' => 'nullable|string',
            'photo_upload' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,ico|max:4096',
        ]);

        $validated['P_HIDE'] = $request->boolean('P_HIDE');
        $validated['P_NOSPAM'] = $request->boolean('P_NOSPAM');
        $validated['NPAI'] = $request->boolean('NPAI');
        $validated['SUSPENDU'] = $request->boolean('SUSPENDU');
        $validated['P_OLD_MEMBER'] = 0;

        $validated = $this->coerceLegacyNotNullColumns($validated);

        // Enforce section isolation: a member can only be assigned to a
        // section inside the editor's visible scope.
        $validated['P_SECTION'] = $this->sectionScope->coerce((int) $validated['P_SECTION']);

        // pompier.P_MDP is NOT NULL with no default. An empty hash can never
        // match a login attempt, so the member has no account until a
        // password is set (password-reset flow).
        $validated['P_MDP'] = '';

        if (! empty($validated['P_URGENCE_PERSON_ID'])) {
            $linked = Personnel::find((int) $validated['P_URGENCE_PERSON_ID']);
            if ($linked) {
                $validated['P_RELATION_PRENOM'] = $linked->P_PRENOM;
                $validated['P_RELATION_NOM'] = $linked->P_NOM;
                $validated['P_RELATION_PHONE'] = $linked->P_PHONE;
                $validated['P_RELATION_MAIL'] = $linked->P_EMAIL;
            }
        }

        unset($validated['photo_upload']);

        $personnel = Personnel::create($validated);

        if ($request->hasFile('photo_upload') && $request->file('photo_upload')->isValid()) {
            $file = $request->file('photo_upload');
            app(UploadSecurityService::class)->assertSafe(
                $file,
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                (int) config('photos.max_size_mb') * 1024,
                'photo_upload',
            );
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = $personnel->P_ID.'_'.time().'.'.$extension;
            $destDir = storage_path('app/private/profile_pictures');

            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            $file->move($destDir, $filename);
            $personnel->update(['P_PHOTO' => $filename]);
        }

        $this->syncSections($request, $personnel);
        $this->syncRoles($request, $personnel);
        $this->syncGroups($request, $personnel);
        $this->syncSuperAdmin($request, $personnel);
        app(GeocodingService::class)->queue('P', (int) $personnel->P_ID);

        return redirect()
            ->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.personnel_cree_avec_succes'));
    }

    /**
     * Empty optional inputs arrive as NULL (ConvertEmptyStringsToNull), which
     * strict-mode MariaDB rejects on these legacy NOT NULL pompier columns.
     * Coerce them back to their legacy defaults.
     */
    private function coerceLegacyNotNullColumns(array $validated): array
    {
        return array_merge($validated, [
            'P_CIVILITE' => $validated['P_CIVILITE'] ?? 1,
            'P_SEXE' => $validated['P_SEXE'] ?? 'M',
            'P_GRADE' => $validated['P_GRADE'] ?? '',
            'P_PROFESSION' => $validated['P_PROFESSION'] ?? '',
        ]);
    }

    public function edit(Personnel $personnel): View
    {
        $companies = DB::table('company')
            ->orderBy('C_NAME')
            ->get(['C_ID', 'C_NAME']);

        $currentSectionIds = DB::table('ob_personnel_section')
            ->where('person_id', $personnel->P_ID)
            ->pluck('section_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        // Only assignments inside the editor's visible scope (or global ones)
        // are shown and editable; the rest is preserved by syncRoles().
        $visible = $this->sectionScope->visibleSectionIds();
        $currentRoleAssignments = DB::table('ob_user_assignment')
            ->where('person_id', $personnel->P_ID)
            ->get(['group_id', 'section_id'])
            ->map(fn ($r) => [
                'group_id' => (int) $r->group_id,
                'section_id' => (int) $r->section_id, // -1 = global
            ])
            ->filter(fn ($a) => $visible === null
                || $a['section_id'] < 0
                || in_array($a['section_id'], $visible, true))
            ->values()
            ->all();

        $currentGroupIds = DB::table('ob_personnel_group')
            ->where('person_id', $personnel->P_ID)
            ->pluck('group_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $allPersonnel = Personnel::query()
            ->where('P_OLD_MEMBER', 0)
            ->where('P_ID', '!=', $personnel->P_ID)
            ->orderBy('P_NOM')->orderBy('P_PRENOM')
            ->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_PHONE', 'P_EMAIL']);

        // Cover sheet (shared with the show page): same company and activity count.
        $company = $personnel->C_ID ? $companies->firstWhere('C_ID', $personnel->C_ID) : null;
        $participationCount = min(50, DB::table('evenement_participation as ep')
            ->join('evenement as e', 'ep.E_CODE', '=', 'e.E_CODE')
            ->where('ep.P_ID', $personnel->P_ID)
            ->count());

        return view('personnel.form', [
            'personnel' => $personnel,
            'company' => $company,
            'participationCount' => $participationCount,
            'sections' => $this->visibleSections(),
            'companies' => $companies,
            'allPersonnel' => $allPersonnel,
            'allRoles' => ObGroup::roles()->orderBy('name')->get(['id', 'name']),
            'allGroups' => ObGroup::groups()->where('id', '!=', -1)->orderBy('name')->get(['id', 'name']),
            'currentSectionIds' => $currentSectionIds,
            'currentRoleAssignments' => $currentRoleAssignments,
            'currentGroupIds' => $currentGroupIds,
            'gradeOptions' => $this->gradeOptions(),
        ]);
    }

    public function update(Request $request, Personnel $personnel)
    {
        $validated = $request->validate([
            // Identity
            'P_CIVILITE' => 'nullable|integer',
            'P_CODE' => [
                'required', 'string', 'max:20',
                Rule::unique('pompier', 'P_CODE')->ignore($personnel->P_ID, 'P_ID'),
            ],
            'P_PRENOM' => 'required|string|max:25',
            'P_PRENOM2' => 'nullable|string|max:25',
            'P_NOM' => 'required|string|max:30',
            'P_NOM_NAISSANCE' => 'nullable|string|max:30',
            'P_SEXE' => 'nullable|in:M,F',
            'P_GRADE' => 'nullable|string|max:6',
            'P_PROFESSION' => 'nullable|string|max:6',
            'P_STATUT' => 'required|string|max:5',
            'P_SECTION' => 'required|integer|exists:section,S_ID',
            'P_DATE_ENGAGEMENT' => 'nullable|date',
            'P_FIN' => 'nullable|date',
            'P_ABBREGE' => 'nullable|string|max:20',
            // Contact
            'P_EMAIL' => 'nullable|email|max:60',
            'P_PHONE' => ['nullable', 'string', 'max:20', new Phone],
            'P_PHONE2' => ['nullable', 'string', 'max:20', new Phone],
            'P_ADDRESS' => 'nullable|string|max:150',
            'P_ZIP_CODE' => 'nullable|string|max:6',
            'P_CITY' => 'nullable|string|max:30',
            'P_PAYS' => 'nullable|string|max:50',
            // Emergency contact
            'P_RELATION_PRENOM' => 'nullable|string|max:50',
            'P_RELATION_NOM' => 'nullable|string|max:50',
            'P_RELATION_PHONE' => 'nullable|string|max:20',
            'P_RELATION_MAIL' => 'nullable|email|max:100',
            'P_URGENCE_PERSON_ID' => 'nullable|integer|exists:pompier,P_ID',
            // Personal info
            'P_BIRTHDATE' => 'nullable|date',
            'P_BIRTHPLACE' => 'nullable|string|max:50',
            'P_BIRTH_DEP' => 'nullable|string|max:3',
            // Licence
            'P_LICENCE' => 'nullable|string|max:30',
            'P_LICENCE_DATE' => 'nullable|date',
            'P_LICENCE_EXPIRY' => 'nullable|date',
            // NPAI
            'DATE_NPAI' => 'nullable|date',
            // Notes
            'OBSERVATION' => 'nullable|string',
            // Photo
            'photo_upload' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,ico|max:4096',
        ]);

        // Boolean flags (unchecked checkboxes are not submitted)
        $validated['P_HIDE'] = $request->boolean('P_HIDE');
        $validated['P_NOSPAM'] = $request->boolean('P_NOSPAM');
        $validated['NPAI'] = $request->boolean('NPAI');
        $validated['SUSPENDU'] = $request->boolean('SUSPENDU');

        $validated = $this->coerceLegacyNotNullColumns($validated);

        // The last super-admin who can log in keeps the account open.
        $lastSuperAdminKept = false;
        if (! empty($validated['P_FIN']) && $this->resolver->isLastSuperAdmin((int) $personnel->P_ID)) {
            $validated['P_FIN'] = null;
            $lastSuperAdminKept = true;
        }

        // Enforce section isolation on edit: an out-of-scope target section
        // is rejected and the member keeps their current one.
        if (! $this->sectionScope->allows((int) $validated['P_SECTION'])) {
            $validated['P_SECTION'] = (int) $personnel->P_SECTION;
        }

        if (! empty($validated['P_URGENCE_PERSON_ID'])) {
            $linked = Personnel::find((int) $validated['P_URGENCE_PERSON_ID']);
            if ($linked) {
                $validated['P_RELATION_PRENOM'] = $linked->P_PRENOM;
                $validated['P_RELATION_NOM'] = $linked->P_NOM;
                $validated['P_RELATION_PHONE'] = $linked->P_PHONE;
                $validated['P_RELATION_MAIL'] = $linked->P_EMAIL;
            }
        }

        // Handle photo upload
        if ($request->hasFile('photo_upload') && $request->file('photo_upload')->isValid()) {
            $file = $request->file('photo_upload');
            app(UploadSecurityService::class)->assertSafe(
                $file,
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                (int) config('photos.max_size_mb') * 1024,
                'photo_upload',
            );
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = $personnel->P_ID.'_'.time().'.'.$extension;
            $destDir = storage_path('app/private/profile_pictures');

            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            $file->move($destDir, $filename);
            $validated['P_PHOTO'] = $filename;
        }

        // Remove the virtual field before saving
        unset($validated['photo_upload']);

        $personnel->update($validated);

        $this->syncSections($request, $personnel);
        $this->syncRoles($request, $personnel);
        $this->syncGroups($request, $personnel);
        $warning = $this->syncSuperAdmin($request, $personnel)
            ?? ($lastSuperAdminKept ? __('personnel.last_superadmin') : null);
        app(GeocodingService::class)->queue('P', (int) $personnel->P_ID);

        $redirect = redirect()
            ->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.fiche_personnel_mise_jour'));

        return $warning !== null ? $redirect->with('error', $warning) : $redirect;
    }

    /**
     * Show the homonym merge form comparing two personnel records side-by-side.
     */
    public function homonymMerge(Personnel $personnel, Personnel $duplicate): View
    {
        abort_unless(auth()->user()->hasPermission(2), 403);
        abort_if($personnel->P_ID === $duplicate->P_ID, 422, __('messages.personnel.impossible_fusionner_fiche_avec_elle'));

        $nb = [
            'competences' => DB::table('qualification')->where('P_ID', $duplicate->P_ID)->count(),
            'formations' => DB::table('personnel_formation')->where('P_ID', $duplicate->P_ID)->count(),
            'participations' => DB::table('evenement_participation as ep')
                ->join('evenement as e', 'ep.E_CODE', '=', 'e.E_CODE')
                ->where('ep.P_ID', $duplicate->P_ID)
                ->where('e.E_CANCELED', 0)
                ->count(),
        ];

        $mainSection = DB::table('section')->where('S_ID', $personnel->P_SECTION)->first(['S_CODE', 'S_DESCRIPTION']);
        $doublonSection = DB::table('section')->where('S_ID', $duplicate->P_SECTION)->first(['S_CODE', 'S_DESCRIPTION']);

        return view('personnel.merge', ['doublon' => $duplicate] + compact('personnel', 'nb', 'mainSection', 'doublonSection'));
    }

    /**
     * Execute the homonym merge: move selected records from doublon to main,
     * optionally radiate or delete the doublon.
     */
    public function doMerge(Request $request, Personnel $personnel, Personnel $duplicate): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission(2), 403);
        abort_if($personnel->P_ID === $duplicate->P_ID, 422, __('messages.personnel.impossible_fusionner_fiche_avec_elle'));

        if (($request->boolean('radier') || $request->boolean('supprimer'))
            && $this->resolver->isLastSuperAdmin((int) $duplicate->P_ID)) {
            return back()->with('error', __('personnel.last_superadmin'));
        }

        if ($request->boolean('competences')) {
            DB::table('qualification')->where('P_ID', $duplicate->P_ID)->update(['P_ID' => $personnel->P_ID]);
        }

        if ($request->boolean('formations')) {
            DB::table('personnel_formation')->where('P_ID', $duplicate->P_ID)->update(['P_ID' => $personnel->P_ID]);
        }

        if ($request->boolean('participations')) {
            DB::table('evenement_participation')->where('P_ID', $duplicate->P_ID)->update(['P_ID' => $personnel->P_ID]);
        }

        if ($request->boolean('radier')) {
            DB::table('pompier')->where('P_ID', $duplicate->P_ID)->update(['P_OLD_MEMBER' => 1]);
        }

        if ($request->boolean('supprimer') && auth()->user()->hasPermission(3)) {
            DB::table('pompier')->where('P_ID', $duplicate->P_ID)->delete();
        }

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.fusion_effectuee_avec_succes'));
    }

    /** Clothing / uniform dotation management for a member. */
    public function tenues(Personnel $personnel): View
    {
        $user = auth()->user();
        $canFullUpdate = $user->hasPermission(70);
        $canSizeOnly = ! $canFullUpdate && auth()->id() == $personnel->P_ID;
        abort_unless($canFullUpdate || $canSizeOnly || $user->hasPermission(0), 403);

        $assigned = DB::table('materiel as m')
            ->join('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
            ->leftJoin('taille_vetement as tv', 'tv.TV_ID', '=', 'm.TV_ID')
            ->leftJoin('type_taille as tt', 'tt.TT_CODE', '=', 'tm.TT_CODE')
            ->where('m.AFFECTED_TO', $personnel->P_ID)
            ->where('tm.TM_USAGE', 'Habillement')
            ->orderBy('tm.TM_CODE')
            ->select('m.MA_ID', 'm.MA_MODELE', 'm.MA_ANNEE', 'm.MA_NB', 'm.TV_ID',
                'tm.TM_ID', 'tm.TM_CODE', 'tm.TM_DESCRIPTION', 'tm.TT_CODE', 'tt.TT_NAME',
                'tv.TV_NAME as current_size')
            ->get();

        $available = collect();
        if ($canFullUpdate) {
            $available = DB::table('type_materiel as tm')
                ->leftJoin('type_taille as tt', 'tt.TT_CODE', '=', 'tm.TT_CODE')
                ->where('tm.TM_USAGE', 'Habillement')
                ->whereNotIn('tm.TM_ID', $assigned->pluck('TM_ID'))
                ->orderBy('tm.TM_CODE')
                ->select('tm.TM_ID', 'tm.TM_CODE', 'tm.TM_DESCRIPTION', 'tm.TT_CODE', 'tt.TT_NAME')
                ->get();
        }

        $sizesByCode = DB::table('taille_vetement')
            ->orderBy('TT_CODE')->orderBy('TV_ORDER')
            ->get(['TV_ID', 'TT_CODE', 'TV_NAME'])
            ->groupBy('TT_CODE');

        return view('personnel.tenues',
            compact('personnel', 'assigned', 'available', 'sizesByCode', 'canFullUpdate', 'canSizeOnly'));
    }

    /** Save clothing dotation changes for a member. */
    public function tenuesUpdate(Request $request, Personnel $personnel): RedirectResponse
    {
        $user = auth()->user();
        $canFullUpdate = $user->hasPermission(70);
        $canSizeOnly = ! $canFullUpdate && auth()->id() == $personnel->P_ID;
        abort_unless($canFullUpdate || $canSizeOnly, 403);

        foreach ($request->input('items', []) as $maId => $data) {
            $maId = (int) $maId;
            $nb = (int) ($data['nb'] ?? 0);
            $tvId = ((int) ($data['tv_id'] ?? 0)) ?: null;

            if ($canFullUpdate && $nb === 0) {
                DB::table('materiel')->where('MA_ID', $maId)->where('AFFECTED_TO', $personnel->P_ID)->delete();
            } elseif ($canFullUpdate) {
                $annee = (int) ($data['annee'] ?? 0);
                DB::table('materiel')
                    ->where('MA_ID', $maId)->where('AFFECTED_TO', $personnel->P_ID)
                    ->update([
                        'MA_MODELE' => substr($data['modele'] ?? '', 0, 40),
                        'MA_ANNEE' => ($annee >= 1900 && $annee <= 2050) ? $annee : null,
                        'MA_NB' => $nb,
                        'TV_ID' => $tvId,
                        'MA_UPDATE_BY' => auth()->id(),
                        'MA_UPDATE_DATE' => now()->toDateString(),
                    ]);
            } elseif ($canSizeOnly) {
                DB::table('materiel')
                    ->where('MA_ID', $maId)->where('AFFECTED_TO', $personnel->P_ID)
                    ->update(['TV_ID' => $tvId]);
            }
        }

        if ($canFullUpdate) {
            foreach ($request->input('new', []) as $tmId => $data) {
                $nb = (int) ($data['nb'] ?? 0);
                if ($nb <= 0) {
                    continue;
                }
                $tvId = ((int) ($data['tv_id'] ?? 0)) ?: null;
                $annee = (int) ($data['annee'] ?? 0);
                DB::table('materiel')->insert([
                    'TM_ID' => (int) $tmId,
                    'MA_MODELE' => substr($data['modele'] ?? '', 0, 40),
                    'MA_ANNEE' => ($annee >= 1900 && $annee <= 2050) ? $annee : null,
                    'MA_NB' => $nb,
                    'TV_ID' => $tvId,
                    'AFFECTED_TO' => $personnel->P_ID,
                    'S_ID' => $personnel->P_SECTION,
                    'VP_ID' => 'PRE',
                    'MA_UPDATE_BY' => auth()->id(),
                    'MA_UPDATE_DATE' => now()->toDateString(),
                    'MA_ADDED' => now(),
                ]);
            }
        }

        return redirect()->route('personnel.show', $personnel)
            ->with('success', __('messages.personnel.dotation_mise_jour'));
    }

    // ── Attestations (legacy pdf_attestation_*.php) ──────────────────────────

    /** Training attestations: the member, or permission 4 / 48 in their section. */
    private function mayAttest(Personnel $personnel): bool
    {
        $user = auth()->user();

        return (int) $user->P_ID === (int) $personnel->P_ID
            || $user->hasPermissionInSection(4, (int) $personnel->P_SECTION)
            || $user->hasPermissionInSection(48, (int) $personnel->P_SECTION);
    }

    /** Last year, when dues were paid and the viewer may print the fiscal attestation (member or permission 59). */
    private function fiscalYear(Personnel $personnel): ?int
    {
        $user = auth()->user();
        if ((int) $user->P_ID !== (int) $personnel->P_ID && ! $user->hasPermissionInSection(59, (int) $personnel->P_SECTION)) {
            return null;
        }
        $year = (int) now()->year - 1;

        try {
            return app(AttestationService::class)->duesPaid((int) $personnel->P_ID, $year) !== null ? $year : null;
        } catch (\Throwable) {
            return null;
        }
    }

    // ── User preferences (legacy personnel_preferences.php) ──────────────────

    /** Mes préférences tabs; « general » is the old name of « appearance ». */
    private const PREFERENCE_TABS = ['appearance', 'notifications', 'security', 'location'];

    private function preferenceTab(mixed $tab, Personnel $personnel): string
    {
        $tab = $tab === 'general' ? 'appearance' : $tab;
        $tab = in_array($tab, self::PREFERENCE_TABS, true) ? $tab : 'appearance';

        // Password, 2FA and position sharing belong to the signed-in member only.
        return in_array($tab, ['security', 'location'], true) && auth()->id() !== $personnel->P_ID ? 'appearance' : $tab;
    }

    public function preferences(
        Request $request,
        Personnel $personnel,
        PreferenceService $prefs,
        NotificationSubscriptionService $subscriptions,
        SectionScopeService $scope,
        SecurityTabService $security,
    ): View {
        $this->authorizePreferences($personnel);

        $tab = $this->preferenceTab($request->query('tab'), $personnel);
        $isSelf = auth()->id() === $personnel->P_ID;
        $pid = (int) $personnel->P_ID;
        $values = $prefs->all($pid);
        $favorite = $prefs->favoriteSection($pid);
        $favoriteOptions = $this->favoriteSectionOptions($personnel, $scope);
        $timezone = DB::table('section')->where('S_ID', $personnel->P_SECTION)->value('S_TIMEZONE')
            ?: config('app.timezone');

        /** @var User $viewer */
        $viewer = $request->user();
        $member = User::find($pid);
        $notificationTypes = $tab === 'notifications' && $member !== null
            ? $subscriptions->typesFor($member, $viewer)
            : [];
        $securityData = $tab === 'security' ? $security->data($viewer, $request->query('part'), $request->boolean('expired')) : [];

        $locationShares = $tab === 'location' ? app(LocationShareService::class)->openFor($pid) : collect();

        return view('personnel.preferences', array_merge($securityData, compact(
            'personnel', 'tab', 'isSelf', 'values', 'favorite', 'favoriteOptions', 'timezone', 'notificationTypes', 'locationShares',
        )));
    }

    public function preferencesUpdate(
        Request $request,
        Personnel $personnel,
        PreferenceService $prefs,
        NotificationSubscriptionService $subscriptions,
        SectionScopeService $scope,
    ): RedirectResponse {
        $this->authorizePreferences($personnel);
        $pid = (int) $personnel->P_ID;
        $tab = $this->preferenceTab($request->input('tab'), $personnel);
        abort_if($tab === 'security', 404);

        if ($tab === 'appearance') {
            $allowed = array_column($this->favoriteSectionOptions($personnel, $scope), 'id');
            $validated = $request->validate([
                'section_order' => ['required', Rule::in(PreferenceService::SECTION_ORDERS)],
                'favorite_section' => ['nullable', 'integer', Rule::in($allowed)],
                'list_per_page' => ['nullable', Rule::in(PreferenceService::LIST_PER_PAGES)],
                'locale' => ['nullable', Rule::in(array_merge(['auto'], (array) config('app.supported_locales')))],
            ]);
            $prefs->save($pid, [
                PreferenceService::SECTION_ORDER => $validated['section_order'],
                PreferenceService::LOCALE => (string) ($validated['locale'] ?? 'auto'),
                // Set or cleared here; when set it wins over the last footer choice.
                PreferenceService::LIST_PER_PAGE => (string) ($validated['list_per_page'] ?? ''),
            ]);
            $prefs->saveFavoriteSection($pid, isset($validated['favorite_section']) ? (int) $validated['favorite_section'] : null);
        } else {
            $offered = array_map('intval', (array) $request->input('offered', []));
            $subscribed = array_map('intval', (array) $request->input('subscribed', []));
            $subscriptions->save($pid, $offered, array_values(array_intersect($subscribed, $offered)));
            Audit::activity('UPDP15', ['target_p_id' => $pid]);
        }

        return redirect()->route('personnel.preferences', [$personnel, 'tab' => $tab])
            ->with('success', __('personnel.prefs_saved'));
    }

    /**
     * Sections a member may pick as favorite: their home section and its
     * subsections, or every visible section with permission 40 (legacy rule;
     * external members always keep to their own branch).
     *
     * @return list<array{id: int, label: string, depth: int}>
     */
    private function favoriteSectionOptions(Personnel $personnel, SectionScopeService $scope): array
    {
        $home = (int) $personnel->P_SECTION;
        $branch = array_flip(array_merge([$home], $scope->descendantIds($home)));
        $wide = auth()->user()->hasPermission(40) && $personnel->P_STATUT !== 'EXT';

        $out = [];
        foreach ($scope->options(ignoreChosen: true) as $opt) {
            if ($wide || isset($branch[$opt['S_ID']])) {
                $label = Typography::join($opt['S_CODE'], $opt['S_DESCRIPTION']);
                $out[] = ['id' => $opt['S_ID'], 'label' => $label, 'depth' => $opt['depth']];
            }
        }

        return $out;
    }

    private function authorizePreferences(Personnel $personnel): void
    {
        $isSelf = auth()->id() === $personnel->P_ID;
        $isAdmin = auth()->user()->hasPermission(2);
        abort_unless($isSelf || $isAdmin, 403);
    }
}
