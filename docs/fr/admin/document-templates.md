# Modèles de documents, conventions et diplômes

Les conventions imprimées depuis une activité remplacent les textes fixes d'eBrigade
(`config_doc.php`, `pdf_document.php` modes 6 et 26). Le courrier à un nouveau membre est un
modèle du même écran.

## Un seul éditeur pour tous les documents

Administration ▸ Modèles de documents (`/admin/document-templates?section=<id>`, droit 14)
liste les documents imprimés de la section choisie (Organisation = toutes les sections). Chaque
ligne indique quel modèle s'applique : celui de la section, un modèle hérité d'une section parente
ou de l'organisation, ou le modèle intégré. « Modifier » ouvre l'éditeur (`?modal=edit&item=<type>`) :

| Partie | Contenu |
| --- | --- |
| Page | format A4, A5 ou carte (ID-1, 85,6 × 54 mm), orientation, marges (mm) |
| Sur le papier à en-tête | le document est dessiné sur le modèle « Papier à en-tête » de la section, dont les marges s'appliquent |
| En-tête / Pied de page | texte Tiptap répété sur chaque page |
| Texte | texte Tiptap qui se déroule sur les pages ; `##tags##`, `##IF##`, un trait horizontal commence une page |
| Éléments placés | textes courts à une position x / y (mm) fixe de la première page, déplacés sur une page dessinée à l'échelle |
| Image de fond | PNG ou JPEG étirée sur la page (`storage/app/private/document-models/{id}/`) |

- **Papier à en-tête** (`letterhead`) remplace la page PDF et les marges d'Organisation ▸ section ▸
  Personnalisation : son fond (une image, ou la première page d'un PDF ; le fond intégré est
  `public/pdf/pdf_page.pdf`, la page OpenBrigade), son en-tête, son pied de page et ses marges encadrent
  chaque document dessiné dessus, y compris les PDF écrits en HTML (`resources/views/pdf/` :
  attestations, documents d'activité, notes de frais, facturation, livret) par
  `DocumentModelService::onLetterhead()`.
  Les sections qui avaient leur propre page PDF ou leurs propres marges ont reçu un modèle de papier à en-tête correspondant.
- **Carte de membre** (`badge`, carte ID-1) remplace l'« Image de fond du badge » de
  Personnalisation : fond, éléments de texte avec les balises du membre (nom, prénom, grade,
  numéro, section, organisation, année), photo du membre et QR code (adresse du profil du membre) comme
  éléments placés. Fiche personnel ▸ Carte adhérent (`/personnel/{id}/card`) et Personnel ▸ Badges
  (`POST /personnel/badges`, dix par feuille A4 avec traits de coupe, ou un par page) sont des PDF
  produits par le serveur, chaque carte à partir du modèle de la section du membre. Les sections
  qui avaient une image de badge ont reçu un modèle de carte avec cette image.
- Enregistrer depuis une section crée son propre modèle ; « Revenir au modèle hérité » le supprime.
- « Aperçu PDF » dessine le modèle sur le serveur (balises laissées telles quelles).
- Stocké dans `ob_document_model` (type, section, page, en-tête, corps, pied de page, éléments, fond) ;
  `App\Services\DocumentModelService` les résout et les dessine, `App\Support\Documents\DocumentTypes`
  liste les types.

## Où

| Écran | Qui | Contenu |
| --- | --- | --- |
| Administration ▸ Modèles de documents (`/admin/document-templates`) | droit 14 | L'éditeur unifié ci-dessus ; une section peut avoir sa propre convention |
| Paramétrage ▸ Types d'activité ▸ Convention | droit 5 | Quels types d'activité impriment une convention |
| Activité ▸ Modifier ▸ Client, Convention | droit 15 | Client, numéro de convention, date d'envoi, représentant, horaires, véhicules, repas, transport, moyens d'installation, clauses particulières |
| Activité ▸ Convention (`/operations/events/{code}/convention`) | responsable de l'activité, ou droit 15 dans sa section | Le texte de l'activité, modifiable, puis PDF / PDF signé |

## Modèles

| Clé | Utilisée pour |
| --- | --- |
| `convention_dps` | Types marqués Convention, sauf formation (`FOR`) : lettre d'accompagnement + convention DPS |
| `convention_formation` | Activités de formation dont le type est marqué Convention |
| `courrier_nouvel_adherent` | Fiche personnel ▸ Cotisations ▸ « Courrier de bienvenue » (le membre, ou droit 59 dans sa section) ; balises du membre, de ses cotisations et de sa section ; signé avec l'image de signature de la section quand elle en a une |

- Les balises `##…##` sont remplies à partir de l'activité, de son client, de sa section et du
  devis (liste dans le sélecteur de balises de l'éditeur) ; `##IF tag## … ##ELSE tag## … ##ENDIF tag##`
  comme dans les [notifications](notifications.md).
- Un trait horizontal commence une nouvelle page. `##signature##` marque l'endroit où « PDF signé »
  dessine l'image de signature de la section ; le bouton n'apparaît que lorsque la section en a une.
- Une activité suit le modèle jusqu'à l'enregistrement de son texte ; « Revenir au modèle » supprime
  la copie. Les balises saisies dans une copie enregistrée sont toujours remplies à l'impression.
- Le PDF est dessiné sur le serveur à partir du modèle de la section (éditeur unifié ci-dessus), sur son papier à en-tête.

## Diplômes

Chaque compétence qui a un diplôme est un type de Modèles de documents, `diploma:<PS_ID>` (onglets Listes / Modèles de documents de Paramétrage, selon le droit 5 / 14 ou 54 ; l'entrée de menu s'affiche avec l'un d'eux).

| Écran | Qui | Contenu |
| --- | --- | --- |
| Modèles de documents ▸ Diplôme … | droit 54 dans la section (compétence nationale : au niveau de l'organisation uniquement) | Modèle A4 paysage : les champs sont des éléments placés contenant des balises de diplôme (stagiaire, dates, numéro, formateurs, organisateur, président, ##signature##), l'image de fond ; au niveau de l'organisation, aussi les réglages d'impression (imprimable, numéroté, imprimer l'image) |
| Activité ▸ Résultats ▸ Diplômes | droit 48 dans la section, à la racine pour une compétence nationale | Diplômes des stagiaires reçus : préimprimé numéroté, préimprimé, papier blanc avec l'image, ou aperçu (DUPLICATA) |
| Fiche personnel ▸ Formations | le membre, ou droit 48 | Duplicata d'un diplôme |

- Une section (compétence non nationale) peut avoir son propre modèle ; une antenne utilise celui de sa section parente, sinon le modèle national.
- Dessinés sur le serveur, une page par stagiaire ; les anciennes mises en page `diplome_param` et images de fond ont été converties en modèles (les polices deviennent la police du document).
- Les compétences numérotées n'impriment que les stagiaires dont le numéro de diplôme est saisi (Activité ▸ Résultats).
- L'impression (pas l'aperçu) enregistre qui a imprimé et quand dans le dossier de formation.
