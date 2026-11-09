<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\DocumentFolder;
use App\Services\DocumentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Demo document library (folders, sub-folders, sheets with real files) so the
 * filing cabinet looks lived in. Called by {@see DemoScenarioSeeder}; also
 * runnable alone: `php artisan db:seed --class=Database\\Seeders\\DemoDocumentsSeeder`.
 *
 * Everything it creates is filed by the `secretariat.vr` account and is
 * rebuilt on re-run; other users' folders and documents are left alone.
 */
class DemoDocumentsSeeder extends Seeder
{
    private const SECTION = 900;

    /**
     * Folder => [type, documents [name => [type code, days ago]], sub-folders (same shape)].
     *
     * @var array<string, array<string, mixed>>
     */
    private const TREE = [
        'Procédures opérationnelles' => ['docs' => [
            'Départ en intervention.pdf' => ['DOCOP', 58], 'Check-list VPSP.pdf' => ['DOCOP', 36],
            'Conduite à tenir AES.pdf' => ['DOCOP', 140], 'Plan ORSEC communal.pdf' => ['DOCOP', 280],
        ], 'sub' => [
            'Crue de la Drôme' => ['docs' => [
                'Consignes de sécurité en crue.pdf' => ['DOCOP', 6], 'Carte des zones inondables.png' => ['DOCOP', 5],
                'Annuaire de la cellule de crise.xlsx' => ['TRANS', 4],
            ]],
        ]],
        'Formation' => ['docs' => [
            'Référentiel PSE1 2026.pdf' => ['FOR', 310], 'Planning des recyclages.xlsx' => ['FOR', 20],
            'Fiche d\'évaluation formateur.docx' => ['FOR', 240],
        ], 'sub' => [
            'Supports PSC1' => ['docs' => ['Diaporama PSC1.pptx' => ['FOR', 95], 'Livret du stagiaire.pdf' => ['FOR', 95]]],
            'Examens' => ['docs' => ['Grille de notation PSE2.pdf' => ['FOR', 60]]],
        ]],
        'Administratif' => ['docs' => [
            'Règlement intérieur.pdf' => ['DOCAD', 320], 'Statuts de l\'association.pdf' => ['DOCAD', 700],
            'Convention avec la mairie.pdf' => ['DOCAD', 205],
        ], 'sub' => [
            'Assemblées générales' => ['docs' => [
                'Compte rendu AG 2025.pdf' => ['CRAG', 350], 'Convocation AG 2026.pdf' => ['CRAG', 18],
            ]],
        ]],
        'Réunions' => ['docs' => [
            'Compte rendu du bureau, octobre.pdf' => ['CRR', 21], 'Compte rendu du bureau, septembre.pdf' => ['CRR', 52],
            'Ordre du jour du conseil.docx' => ['CRR', 9],
        ]],
        'Véhicules' => ['docs' => [
            'Carnet d\'entretien VPSP 1.pdf' => ['VEHI', 12], 'Contrats d\'assurance 2026.pdf' => ['VEHI', 300],
        ]],
        'Communication' => ['docs' => [
            'Dossier de presse.pdf' => ['COMM', 130], 'Revue de presse d\'octobre.pdf' => ['REVP', 15],
        ]],
        'Modèles' => ['docs' => [
            'Modèle d\'attestation de présence.docx' => ['MODEL', 190], 'Modèle de convention de poste de secours.odt' => ['MODEL', 190],
        ]],
    ];

    public function run(DocumentService $documents): void
    {
        $author = (int) DB::table('pompier')->where('P_CODE', 'secretariat.vr')->value('P_ID');
        if ($author === 0) {
            $this->command->warn('secretariat.vr not found: demo documents skipped.');

            return;
        }
        $known = DB::table('type_document')->pluck('TD_CODE')->all();

        $this->wipe($documents, $author);
        $this->fill($documents, $author, $known, 0, self::TREE);
        // Documents loose in the drawer's root.
        $this->file($documents, $author, 0, 'Plaquette de présentation.pdf', 'COMM', 75, $known);
        $this->file($documents, $author, 0, 'Liste des numéros utiles.pdf', 'DIV', 33, $known);
    }

    private function wipe(DocumentService $documents, int $author): void
    {
        $oldDocs = Document::where('S_ID', self::SECTION)->where('D_CREATED_BY', $author)->where('D_NAME', '!=', 'e2e-note.pdf')->get();
        foreach ($oldDocs as $doc) {
            $documents->deleteDocument($doc);
        }
        // Children first: a sub-folder has a higher id than its parent.
        foreach (DocumentFolder::where('S_ID', self::SECTION)->where('DF_CREATED_BY', $author)->orderByDesc('DF_ID')->get() as $folder) {
            if ($documents->folderIsEmpty($folder)) {
                $folder->delete();
            }
        }
    }

    /** @param array<string, array<string, mixed>> $tree */
    private function fill(DocumentService $documents, int $author, array $known, int $parent, array $tree): void
    {
        foreach ($tree as $name => $node) {
            $folder = $documents->createFolder(self::SECTION, $parent, $name, $author);
            foreach ($node['docs'] ?? [] as $file => [$type, $daysAgo]) {
                $this->file($documents, $author, (int) $folder->DF_ID, $file, $type, $daysAgo, $known);
            }
            $this->fill($documents, $author, $known, (int) $folder->DF_ID, $node['sub'] ?? []);
        }
    }

    /** @param list<string> $known */
    private function file(DocumentService $documents, int $author, int $folderId, string $name, string $type, int $daysAgo, array $known): void
    {
        $clean = $documents->sanitizeFileName($name);
        $dir = $documents->fileDir(self::SECTION, $folderId);
        File::ensureDirectoryExists($dir);
        File::put($dir.'/'.$clean, $this->content($clean, pathinfo($name, PATHINFO_FILENAME)));

        Document::create([
            'S_ID' => self::SECTION,
            'D_NAME' => $clean,
            'TD_CODE' => in_array($type, $known, true) ? $type : 'AC',
            'DS_ID' => 1,
            'D_CREATED_BY' => $author,
            'D_CREATED_DATE' => now()->subDays($daysAgo)->setTime(9 + $daysAgo % 8, ($daysAgo * 7) % 60),
            'DF_ID' => $folderId,
        ]);
    }

    /** A real one-page PDF for .pdf, a few bytes of text for the other formats. */
    private function content(string $file, string $title): string
    {
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'pdf') {
            return "Démonstration OpenBrigade : {$title}\n";
        }
        $text = addcslashes(mb_convert_encoding($title, 'ISO-8859-1', 'UTF-8'), '()\\');
        $stream = "BT /F1 20 Tf 60 760 Td ({$text}) Tj ET\nBT /F1 11 Tf 60 730 Td (Document de démonstration, Brigade régionale Vallée-Rhône.) Tj ET";
        $stream = mb_convert_encoding($stream, 'ISO-8859-1', 'UTF-8');
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
