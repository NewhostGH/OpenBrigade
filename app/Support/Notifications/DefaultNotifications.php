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

namespace App\Support\Notifications;

use Illuminate\Support\Facades\DB;

/**
 * Factory notifications and templates, reproducing the eBrigade messages.
 * install() only adds what is missing (keyed by event), so admin edits are
 * never overwritten; reset() restores one event to its defaults.
 */
final class DefaultNotifications
{
    private const ACTIVITY_DESCRIPTION = <<<'HTML'
<p><strong>##activite.type## : ##activite.libelle##</strong></p>
<p>Organisée par : ##activite.section##<br>##IF activite.lieu##Lieu : ##activite.lieu##<br>##ENDIF activite.lieu####IF activite.principale##Renfort pour : ##activite.principale##<br>##ENDIF activite.principale##Personnes requises : ##activite.personnes_requises##</p>
<ul>##FOREACH horaires##<li>##horaire.texte##</li>##ENDFOREACH horaires##</ul>
##IF activite.rdv_heure##<p>Rendez-vous à ##activite.rdv_heure####IF activite.rdv_lieu##, ##activite.rdv_lieu####ENDIF activite.rdv_lieu##.</p>##ENDIF activite.rdv_heure##
##IF activite.commentaire##<p>Commentaire : ##activite.commentaire##</p>##ENDIF activite.commentaire##
<p><a href="##activite.lien##">Voir l'activité</a></p>
HTML;

    /**
     * event => [name, subject, intro HTML, targets [type, value]]
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: list<array{0: string, 1: string}>}>
     */
    public static function definitions(): array
    {
        $holders21 = ['permission', '21@section'];
        $sectionMails = [['item_address', 'secretariat'], ['item_address', 'formation'], ['item_address', 'veille']];

        return [
            'activite.creee' => ['Activité créée', 'Création : ##activite.type## : ##activite.libelle##',
                '<p>Pour information, une nouvelle activité##IF activite.exterieur## ##activite.exterieur####ENDIF activite.exterieur## vient d\'être créée :</p>',
                array_merge([$holders21, ['permission', '21@section_parente_antenne'], ['permission', '21@section_principale'],
                    ['permission', '21@racine_exterieur'], ['item_role', 'responsables'], ['item_role', 'responsables_principale']], $sectionMails)],
            'activite.inscriptions' => ['Inscriptions ouvertes', 'Inscriptions ouvertes : ##activite.type## : ##activite.libelle##',
                '<p>Vous pouvez dès maintenant vous inscrire à :</p>',
                [['permission', '39@section_arbre'], $holders21]],
            'activite.validation' => ['Activité validée', 'Validation : ##activite.type## : ##activite.libelle##',
                '<p>Voici la liste des personnes retenues :</p><ul>##FOREACH participants##<li>##participant.nom##</li>##ENDFOREACH participants##</ul>##IF activite.whatsapp##<p>Groupe WhatsApp de l\'activité : ##activite.whatsapp##</p>##ENDIF activite.whatsapp##<p>Pour participer à :</p>',
                array_merge([['item_role', 'participants'], ['item_role', 'responsables'], ['item_role', 'emetteur'], $holders21], $sectionMails)],
            'activite.validation_renfort' => ['Activité principale validée (responsables de renfort)', 'Validation : ##activite.type## : ##activite.libelle##',
                '<p>L\'activité principale à laquelle est rattaché votre renfort est maintenant validée. Merci de valider le renfort dont vous êtes responsable et de ne plus modifier la liste des inscrits.</p>',
                [['item_role', 'responsables_renforts']]],
            'activite.annulation' => ['Activité annulée', 'Annulation : ##activite.type## : ##activite.libelle##',
                '<p>L\'activité suivante a été annulée##IF activite.motif## (##activite.motif##)##ENDIF activite.motif## :</p>',
                array_merge([['item_role', 'inscrits'], ['item_role', 'responsables'], $holders21], $sectionMails)],
            'activite.desinscription' => ['Participation annulée', 'Participation annulée : ##activite.type## : ##activite.libelle##',
                '<p>La participation de ##personne.nom## a été annulée pour :</p>',
                [['item_role', 'personne'], ['item_role', 'responsables_si_cloturee'], ['item_role', 'responsables_principale_si_cloturee']]],
            'activite.absence' => ['Absence signalée', 'Absence signalée : ##activite.type## : ##activite.libelle##',
                '<p>##personne.nom## sera absent##personne.e## pour :</p>',
                [['item_role', 'personne'], ['item_role', 'responsables'], ['item_role', 'responsables_principale']]],
            'activite.inscription_salarie' => ['Inscription d\'un salarié', 'Inscription : ##activite.type## : ##activite.libelle##',
                '<p>Pour information, ##personne.nom## (salarié##personne.e##) vient d\'être inscrit##personne.e## à :</p>',
                [['permission', '13@section_personne']]],
            'activite.inscription_renfort_cloture' => ['Inscription sur un renfort d\'une activité clôturée', 'Inscription : ##activite.type## : ##activite.libelle##',
                '<p>Pour information, ##personne.nom## vient d\'être inscrit##personne.e## à un renfort dont l\'activité principale est déjà clôturée :</p>',
                [['item_role', 'responsables_principale']]],
            'activite.inscription_exterieure' => ['Inscription à une activité extérieure', 'Inscription : ##activite.type## : ##activite.libelle##',
                '<p>Pour information, ##personne.nom## (##personne.section##) vient d\'être inscrit##personne.e## à une activité extérieure à sa section :</p>',
                [['permission', '21@section_personne']]],
            'activite.rappel' => ['Rappel la veille', 'Rappel : ##activite.type## : ##activite.libelle##',
                '<p>Vous êtes inscrit##personne.e## pour participer demain à :</p>##IF participation.commentaire##<p>Votre commentaire : ##participation.commentaire##</p>##ENDIF participation.commentaire##',
                [['item_role', 'personne']]],
            'activite.statistiques_manquantes' => ['Statistiques manquantes', 'Statistiques manquantes : ##activite.type## : ##activite.libelle##',
                '<p>Vous n\'avez pas renseigné les statistiques de l\'activité suivante, dont vous êtes responsable. Merci de les compléter.</p>',
                [['item_role', 'responsables']]],
            'activite.devis' => ['Devis émis', 'Devis émis : ##activite.libelle##',
                '<p>Un devis de ##devis.montant## a été émis pour l\'activité <strong>##activite.libelle##</strong>.</p><p><a href="##activite.lien##">Voir la facturation de l\'activité</a></p>',
                [['permission', '35@section']]],
            'activite.remplacement' => ['Remplacement', 'Remplacement ##remplacement.statut## : ##activite.libelle##',
                '<p>Demande de remplacement de <strong>##remplacement.remplace##</strong>##IF remplacement.remplacant## par <strong>##remplacement.remplacant##</strong>##ENDIF remplacement.remplacant## (##remplacement.periode##) : <strong>##remplacement.statut##</strong>.</p><p><a href="##remplacement.lien##">Voir la demande de remplacement</a></p><p>Activité concernée :</p>',
                [['item_role', 'remplace'], ['item_role', 'remplacant'], ['item_role', 'responsables'], ['item_role', 'emetteur'], ['permission', '21@section']]],
            'activite.formation_resultats' => ['Résultats de formation', 'Résultats de la formation : ##formation.competence## (##activite.lieu##)',
                '<p>Les personnes suivantes ont suivi avec succès la formation ##formation.type## ##formation.competence## :</p><ul>##FOREACH resultats##<li>##resultat.texte##</li>##ENDFOREACH resultats##</ul>',
                [['item_role', 'responsables'], ['item_role', 'stagiaires_admis'], ['item_role', 'emetteur'], ['permission', '33@section'], ['item_address', 'formation']]],
            'activite.diplomes_a_imprimer' => ['Diplômes nationaux à imprimer', 'Diplômes nationaux à imprimer : ##formation.competence## (##activite.section##)',
                '<p>Merci de procéder à l\'impression des diplômes nationaux ##formation.competence## des personnes suivantes :</p><ul>##FOREACH resultats##<li>##resultat.texte##</li>##ENDFOREACH resultats##</ul>',
                [['permission', '48@racine']]],
            'renfort.demande' => ['Demande de renfort', 'Demande de renfort : ##activite.libelle##',
                '<p>##renfort.demandeur## (##renfort.demandeur_section##) sollicite un renfort de votre section.</p>'
                .'<p><strong>##activite.libelle##</strong><br>##IF activite.date##Date : ##activite.date##<br>##ENDIF activite.date####IF activite.lieu##Lieu : ##activite.lieu##<br>##ENDIF activite.lieu####IF renfort.nb_vehicules##Véhicules demandés : ##renfort.nb_vehicules##<br>##ENDIF renfort.nb_vehicules####IF renfort.materiel##Matériel : ##renfort.materiel##<br>##ENDIF renfort.materiel####IF renfort.point##Point de regroupement : ##renfort.point####ENDIF renfort.point##</p>'
                .'##IF vehicules_demandes##<ul>##FOREACH vehicules_demandes##<li>##vehicule.nombre## × ##vehicule.type##</li>##ENDFOREACH vehicules_demandes##</ul>##ENDIF vehicules_demandes##'
                .'##IF renfort.demande_specifique##<p>Demande spécifique : ##renfort.demande_specifique##</p>##ENDIF renfort.demande_specifique##'
                .'##IF renfort.message##<p>Message : ##renfort.message##</p>##ENDIF renfort.message##'
                .'<p>Pour répondre, créez un renfort et rattachez-le à l\'activité : <a href="##activite.lien##">##activite.lien##</a></p>',
                [['permission', '15@section_cible'], ['item_role', 'responsables_section_cible']]],
            'garde.tableau_publie' => ['Tableau de garde publié', 'Vos gardes : ##garde.type## (##garde.mois##)',
                '<p>Le tableau de garde « ##garde.type## » de ##garde.mois## est publié. Vous êtes de garde :</p><ul>##FOREACH gardes##<li>##garde.texte##</li>##ENDFOREACH gardes##</ul><p><a href="##garde.lien##">Voir le tableau de garde</a></p>',
                [['item_role', 'personne']]],
            'chat.message' => ['Nouveau message sur le chat', 'Nouveau message de ##chat.auteur## sur le chat',
                '<p><strong>##chat.auteur##</strong> a écrit sur le chat :</p><p>##chat.message##</p><p><a href="##chat.lien##">Ouvrir le chat</a></p>',
                [['permission', '62@racine']]],
            'information.publiee' => ['Nouvelle information publiée', 'Nouvelle information : ##information.titre##',
                '<p>Le message d\'information suivant vient d\'être publié pour ##information.section## par ##emetteur.nom## :</p><p><strong>##information.titre##</strong></p><p>##information.texte##</p><p><a href="##information.lien##">Voir le tableau d\'affichage</a></p>',
                [['permission', '58@section_arbre'], ['item_role', 'emetteur']]],
            'note.soumise' => ['Note de frais à valider', 'Note de frais à valider : ##note.numero##',
                '<p>##note.beneficiaire## a soumis la note de frais <strong>##note.numero##</strong> d\'un montant de ##note.montant####IF note.motif## (##note.motif##)##ENDIF note.motif##.</p><p><a href="##note.lien##">Voir la note de frais</a></p>',
                [['permission', '73@section_note'], ['permission', '74@section_note']]],
            'note.statut' => ['Note de frais : changement de statut', 'Note de frais ##note.numero## : ##note.statut##',
                '<p>Votre note de frais <strong>##note.numero##</strong> d\'un montant de ##note.montant## est maintenant : <strong>##note.statut##</strong>.</p>##IF note.commentaire##<p>##note.commentaire##</p>##ENDIF note.commentaire##<p><a href="##note.lien##">Voir la note de frais</a></p>',
                [['item_role', 'beneficiaire']]],
            'note.a_rembourser' => ['Note de frais à rembourser', 'Note de frais à rembourser : ##note.numero##',
                '<p>La note de frais <strong>##note.numero##</strong> de ##note.beneficiaire## (##note.montant##) est validée et peut maintenant être remboursée.</p><p><a href="##note.lien##">Voir la note de frais</a></p>',
                [['permission', '75@section_note']]],
            'competence.expiration' => ['Compétences à renouveler', 'Compétences à renouveler',
                '<p>Les compétences suivantes arrivent à échéance :</p><ul>##FOREACH competences##<li>##competence.libelle## : expire le ##competence.date##</li>##ENDFOREACH competences##</ul><p>Merci de prendre contact avec votre responsable pour les renouveler.</p>',
                [['item_role', 'personne']]],
        ];
    }

    public static function body(string $event, string $intro): string
    {
        $greeting = '<p>Bonjour##IF destinataire.prenom## ##destinataire.prenom####ENDIF destinataire.prenom##,</p>';

        return str_starts_with($event, 'activite.') ? $greeting.$intro.self::ACTIVITY_DESCRIPTION : $greeting.$intro;
    }

    /** Add the notifications and templates that do not exist yet. */
    public static function install(): void
    {
        foreach (array_keys(self::definitions()) as $event) {
            if (! DB::table('ob_notification')->where('event_key', $event)->exists()) {
                self::create($event);
            }
        }
    }

    /** Restore one event's notification, template and targets to the factory version. */
    public static function reset(string $event): void
    {
        $existing = DB::table('ob_notification')->where('event_key', $event)->get();
        foreach ($existing as $n) {
            DB::table('ob_notification_target')->where('notification_id', $n->id)->delete();
        }
        DB::table('ob_notification')->where('event_key', $event)->delete();
        self::create($event);
    }

    private static function create(string $event): void
    {
        [$name, $subject, $intro, $targets] = self::definitions()[$event];
        $now = now();

        $templateId = DB::table('ob_notification_template')->insertGetId([
            'name' => $name, 'subject' => $subject, 'body_html' => self::body($event, $intro), 'body_text' => null,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $notificationId = DB::table('ob_notification')->insertGetId([
            'event_key' => $event, 'name' => $name, 'is_active' => true, 'template_id' => $templateId,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($targets as [$type, $value]) {
            DB::table('ob_notification_target')->insert(['notification_id' => $notificationId, 'type' => $type, 'value' => $value]);
        }
    }
}
