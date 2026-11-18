# Document templates, conventions and diplomas

Conventions printed from an activity (#14) replace eBrigade's fixed texts
(`config_doc.php`, `pdf_document.php` modes 6 and 26). The letter to a new member (#127) is a
template of the same screen.

## Where

| Screen | Who | What |
| --- | --- | --- |
| Administration ▸ Paramétrage ▸ Modèles de conventions (`/admin/document-templates`) | permission 14 | Edit the templates; "Rétablir le texte d'origine" restores OpenBrigade's text |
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
- The PDF is drawn in the browser on the section letterhead.

## Diplomas

The Diplômes tab of Paramétrage (tabs Listes / Modèles de conventions / Diplômes, each by its permission 5 / 14 / 54; the menu entry shows with any of them).

| Screen | Who | What |
| --- | --- | --- |
| Paramétrage ▸ Diplômes (`/admin/document-templates/diplomas`) | permission 54 (national level: 54 at the root) | Per competence with a diploma: 12 fields dragged on an A4 landscape preview (content, font, size, style, x / y in mm, y = baseline); national level also sets the background image and the print settings (printable, numbered, print the image) |
| Activité ▸ Résultats ▸ Diplômes | permission 48 in the section, at the root for a national competence | Diplomas of the trainees who passed: pre-printed numbered, pre-printed, white paper with the image, or preview (DUPLICATA) |
| Fiche personnel ▸ Formations | the member, or permission 48 | Duplicata of a diploma |

- A section (non-national competence) can have its own layout; an antenna uses its parent's, else the national one.
- Numbered competences print only trainees whose diploma number is entered (Activité ▸ Résultats).
- Printing (not the preview) records who printed and when on the training record.
