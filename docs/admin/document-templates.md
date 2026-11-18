# Document templates, conventions and diplomas

Conventions printed from an activity (#14) replace eBrigade's fixed texts
(`config_doc.php`, `pdf_document.php` modes 6 and 26). The letter to a new member (#127) is a
template of the same screen.

## One editor for every document (#118)

Administration ▸ Modèles de documents (`/admin/document-templates?section=<id>`, permission 14)
lists the printed documents for the chosen section (Organisation = every section). Each row says
which model applies: the section's own, one inherited from a parent section or the organisation,
or the built-in one. « Modifier » opens the editor (`?modal=edit&item=<type>`):

| Part | What |
| --- | --- |
| Page | format A4, A5 or card (ID-1, 85.6 × 54 mm), orientation, margins (mm) |
| Sur le papier à en-tête | the document is drawn on the section's « Papier à en-tête » model, whose margins apply |
| En-tête / Pied de page | Tiptap text repeated on every page |
| Texte | Tiptap text flowing over the pages; `##tags##`, `##IF##`, a horizontal rule starts a page |
| Éléments placés | short texts at a fixed x / y (mm) of the first page, dragged on a page drawn to scale |
| Image de fond | PNG or JPEG stretched over the page (`storage/app/private/document-models/{id}/`) |

- **Papier à en-tête** (`letterhead`) replaces Organisation ▸ section ▸ Personnalisation's PDF
  page and margins: its background (an image, or the first page of a PDF; the built-in one is
  `public/pdf/pdf_page.pdf`), header, footer and margins frame every document drawn on it. The
  browser-drawn PDFs (attestations, expense notes, billing, member file) get it as a one-page PDF
  from `/organization/sections/{id}/letterhead` and its margins from `letterheadConfig()`.
  Sections that had their own PDF page or margins got a letterhead model with them.
- **Carte de membre** (`badge`, ID-1 card) replaces Personnalisation's « Image de fond du badge »:
  background, text items with the member's tags (name, first name, grade, number, section,
  organisation, year), the member's photo and a QR code (the member's profile address) as placed
  items. Fiche personnel ▸ Carte adhérent (`/personnel/{id}/card`) and Personnel ▸ Badges
  (`POST /personnel/badges`, ten to an A4 sheet with cut marks or one per page) are server PDFs,
  each card from the model of the member's section. Sections that had a badge image got a card
  model with it.
- Saving from a section creates its own model; « Revenir au modèle hérité » deletes it.
- « Aperçu PDF » draws the model on the server (tags left as they are).
- Stored in `ob_document_model` (type, section, page, header, body, footer, items, background);
  `App\Services\DocumentModelService` resolves and draws them, `App\Support\Documents\DocumentTypes`
  lists the types. The old `ob_document_template` rows were copied in as the organisation's models.

## Where

| Screen | Who | What |
| --- | --- | --- |
| Administration ▸ Modèles de documents (`/admin/document-templates`) | permission 14 | The unified editor above; a section may have its own convention |
| Paramétrage ▸ Types d'activité ▸ Convention | permission 5 | Which activity types print a convention |
| Activité ▸ Modifier ▸ Client, Convention | permission 15 | Client, convention number, date sent, representative, hours, vehicles, meals, transport, installation means, special clauses |
| Activité ▸ Convention (`/operations/events/{code}/convention`) | activity responsable, or permission 15 in its section | The activity's text, editable, then PDF / PDF signé |

## Templates

| Key | Used for |
| --- | --- |
| `convention_dps` | Types flagged Convention, except training (`FOR`): cover letter + DPS convention |
| `convention_formation` | Training activities whose type is flagged Convention |
| `courrier_nouvel_adherent` | Fiche personnel ▸ Cotisations ▸ « Courrier de bienvenue » (the member, or permission 59 in their section); tags of the member, their dues and their section; signed with the section's signature image when it has one |

- Tags `##…##` are filled from the activity, its client, its section and the quote
  (list in the editor's tag picker); `##IF tag## … ##ELSE tag## … ##ENDIF tag##` as in
  [notifications](notifications.md).
- A horizontal rule starts a new page. `##signature##` is where "PDF signé" draws the section's
  signature image (Organisation ▸ section ▸ images); the button only shows when the section has one.
- An activity follows the template until its text is saved; "Revenir au modèle" drops the copy.
  Tags typed into a saved copy are still filled in when printing.
- The PDF is drawn on the server from the section's model (unified editor above), on its letterhead.

## Diplomas

Each competence with a diploma is a type of Modèles de documents, `diploma:<PS_ID>` (Paramétrage tabs Listes / Modèles de documents, by permission 5 / 14 or 54; the menu entry shows with any of them).

| Screen | Who | What |
| --- | --- | --- |
| Modèles de documents ▸ Diplôme … | permission 54 in the section (a national competence: at the organisation level only) | A4 landscape model: the fields are placed items holding diploma tags (trainee, dates, number, trainers, organiser, president, ##signature##), the background image; at the organisation level also the print settings (printable, numbered, print the image) |
| Activité ▸ Résultats ▸ Diplômes | permission 48 in the section, at the root for a national competence | Diplomas of the trainees who passed: pre-printed numbered, pre-printed, white paper with the image, or preview (DUPLICATA) |
| Fiche personnel ▸ Formations | the member, or permission 48 | Duplicata of a diploma |

- A section (non-national competence) can have its own model; an antenna uses its parent's, else the national one.
- Drawn on the server, one page per trainee; the old `diplome_param` layouts and background images were converted into models (fonts become the document font).
- Numbered competences print only trainees whose diploma number is entered (Activité ▸ Résultats).
- Printing (not the preview) records who printed and when on the training record.
