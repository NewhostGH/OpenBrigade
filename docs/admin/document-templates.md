# Document templates and conventions

Conventions printed from an activity (#14) replace eBrigade's fixed texts
(`config_doc.php`, `pdf_document.php` modes 6 and 26).

## Where

| Screen | Who | What |
| --- | --- | --- |
| Administration ▸ Modèles de documents (`/admin/document-templates`) | permission 14 | Edit the templates; "Rétablir le texte d'origine" restores OpenBrigade's text |
| Paramétrage ▸ Types d'activité ▸ Convention | permission 5 | Which activity types print a convention |
| Activité ▸ Modifier ▸ Client, Convention | permission 15 | Client, convention number, date sent, representative, hours, vehicles, meals, transport, installation means, special clauses |
| Activité ▸ Convention (`/events/{code}/convention`) | activity responsable, or permission 15 in its section | The activity's text, editable, then PDF / PDF signé |

## Templates

| Key | Used for |
| --- | --- |
| `convention_dps` | Types flagged Convention, except training (`FOR`): cover letter + DPS convention |
| `convention_formation` | Training activities whose type is flagged Convention |

- Tags `##…##` are filled from the activity, its client, its section and the quote
  (list in the editor's tag picker); `##IF tag## … ##ELSE tag## … ##ENDIF tag##` as in
  [notifications](notifications.md).
- A horizontal rule starts a new page. `##signature##` is where "PDF signé" draws the section's
  signature image (Organisation ▸ section ▸ images); the button only shows when the section has one.
- An activity follows the template until its text is saved; "Revenir au modèle" drops the copy.
  Tags typed into a saved copy are still filled in when printing.
- The PDF is drawn in the browser on the section letterhead.
