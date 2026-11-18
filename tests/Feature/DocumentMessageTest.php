<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MessageController;
use App\Models\User;
use App\Services\FeatureService;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Tests\Support\SampleList;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function docMsgStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);

    // The document index renders <x-ob-section-select>, whose component reads
    // the multi_site flag: stub it off so the view renders DB-free.
    $features = Mockery::mock(FeatureService::class);
    $features->shouldReceive('isEnabled')->andReturn(false);
    app()->instance(FeatureService::class, $features);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated library and board actions are reachable.
 */
function docMsgFakeUser(bool $can = true): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn($can);

    return $user;
}

/**
 * Bind DocumentController so index() returns the real view rendered with stub
 * data, keeping the assertion at the HTTP/view level without touching the DB.
 */
function docStubIndex(): void
{
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    app()->bind(DocumentController::class, function () {
        $ctrl = Mockery::mock(DocumentController::class)->makePartial();
        $page = new LengthAwarePaginator([], 0, 30);
        $page->setPath('/documents');
        $ctrl->shouldReceive('index')->andReturn(
            view('document.index', [
                'tree' => [],
                'openIds' => [],
                'folderId' => 0,
                'folderPaths' => [],
                'counts' => [],
                'crumbsOf' => [],
                'byFolder' => [],
                'results' => [],
                'matchingFolders' => Collection::make([]),
                'filtering' => false,
                'filters' => ['q' => '', 'type' => 'ALL', 'from' => null, 'to' => null, 'by' => ''],
                'documents' => $page,
                'types' => Collection::make([]),
                'folders' => Collection::make([]),
                'sectionId' => 1,
                'searchList' => new SampleList,
                'canManage' => false,
                'folderRights' => [],
                'canEditAny' => false,
            ])
        );

        return $ctrl;
    });
}

/**
 * Bind MessageController so index() returns the real view rendered with stub
 * data, keeping the assertion at the HTTP/view level without touching the DB.
 */
function msgStubIndex(): void
{
    app()->bind(MessageController::class, function () {
        $ctrl = Mockery::mock(MessageController::class)->makePartial();
        $page = new LengthAwarePaginator([], 0, 20);
        $page->setPath('/communication/news');
        $ctrl->shouldReceive('index')->andReturn(
            view('message.index', [
                'items' => $page,
                'category' => 'consigne',
                'kinds' => [],
                'writer' => false,
                'showExpired' => false,
            ])
        );

        return $ctrl;
    });
}

beforeEach(function () {
    docMsgStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Documents ────────────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /documents to login', function () {
    $this->get('/documents')->assertRedirect('/login');
});

test('legacy documents.php redirects to document.index', function () {
    $this->actingAs(docMsgFakeUser())
        ->get('/legacy/documents.php')
        ->assertRedirect(route('document.index'));
});

test('authenticated users can access the document library', function () {
    docStubIndex();
    $this->actingAs(docMsgFakeUser())->get('/documents')->assertStatus(200);
});

test('document library renders the document.index view', function () {
    docStubIndex();
    $this->actingAs(docMsgFakeUser())->get('/documents')->assertViewIs('document.index');
});

test('document library passes all required view variables', function () {
    docStubIndex();
    $this->actingAs(docMsgFakeUser())->get('/documents')
        ->assertViewHasAll(['tree', 'openIds', 'folderId', 'folderPaths', 'counts', 'crumbsOf', 'byFolder', 'results', 'matchingFolders', 'filtering', 'filters', 'documents', 'types', 'folders', 'sectionId', 'searchList', 'canManage', 'folderRights', 'canEditAny']);
});

// ── Document folders (permission gating) ──────────────────────────────────────

test('unauthenticated users cannot create a folder', function () {
    $this->post('/documents/folders', ['section_id' => 1, 'name' => 'Dossier'])
        ->assertRedirect('/login');
});

test('creating a folder is forbidden without library rights', function () {
    $this->actingAs(docMsgFakeUser(can: false))
        ->post('/documents/folders', ['section_id' => 1, 'name' => 'Dossier'])
        ->assertForbidden();
});

test('unauthenticated users cannot upload a document', function () {
    $this->post('/documents', ['section_id' => 1])->assertRedirect('/login');
});

test('unauthenticated users cannot export documents', function () {
    $this->get('/documents/export/xlsx')->assertRedirect('/login');
});

test('unauthenticated users cannot open the share page', function () {
    $this->get('/documents/acl/document/1')->assertRedirect('/login');
});

test('the share page is forbidden without library access', function () {
    $this->actingAs(docMsgFakeUser(can: false))->get('/documents/acl/document/1')->assertForbidden();
});

test('the document types screen requires permission 47', function () {
    $this->actingAs(docMsgFakeUser(can: false))->get('/admin/references/document-type')->assertForbidden();
});

test('creating a document type requires permission 47', function () {
    $this->actingAs(docMsgFakeUser(can: false))
        ->post('/admin/references/document-type', ['code' => 'X', 'libelle' => 'X'])
        ->assertForbidden();
});

test('uploading a document is forbidden without library rights', function () {
    $this->actingAs(docMsgFakeUser(can: false))
        ->post('/documents', ['section_id' => 1])
        ->assertForbidden();
});

// ── Messages ─────────────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /communication/news to login', function () {
    $this->get('/communication/news')->assertRedirect('/login');
});

test('legacy message.php redirects to news.index preserving category', function () {
    $this->actingAs(docMsgFakeUser())
        ->get('/legacy/message.php?catmessage=amicale')
        ->assertRedirect(route('news.index', ['tab' => 'news']));
});

test('legacy message.php without category defaults to consigne', function () {
    $this->actingAs(docMsgFakeUser())
        ->get('/legacy/message.php')
        ->assertRedirect(route('news.index', ['tab' => 'instructions']));
});

test('authenticated users can access the message board', function () {
    msgStubIndex();
    $this->actingAs(docMsgFakeUser())->get('/communication/news?tab=instructions')->assertStatus(200);
});

test('message board renders the message.index view', function () {
    msgStubIndex();
    $this->actingAs(docMsgFakeUser())->get('/communication/news?tab=instructions')->assertViewIs('message.index');
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});
