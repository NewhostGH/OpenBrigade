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

/**
 * Every notification event the application can raise, with what an admin
 * may use in its template (tags, lists) and as recipients (item roles,
 * item addresses, section scopes for permission and role targets).
 *
 * Labels live in lang/fr/notification.php under event., tag., list., role.,
 * address. and scope.
 */
final class NotificationCatalogue
{
    /** Tags available in every template. */
    public const COMMON_TAGS = ['organisation.nom', 'destinataire.prenom', 'destinataire.nom', 'destinataire.section', 'destinataire.email', 'emetteur.nom', 'date.jour'];

    private const ACTIVITY_TAGS = [
        'activite.type', 'activite.libelle', 'activite.section', 'activite.lieu', 'activite.principale',
        'activite.personnes_requises', 'activite.rdv_heure', 'activite.rdv_lieu', 'activite.commentaire',
        'activite.whatsapp', 'activite.exterieur', 'activite.lien',
    ];

    private const ACTIVITY_ROLES = [
        'responsables', 'responsables_principale', 'responsables_renforts', 'responsables_si_cloturee',
        'responsables_principale_si_cloturee', 'participants', 'inscrits', 'personne', 'emetteur',
    ];

    private const ACTIVITY_ADDRESSES = ['secretariat', 'formation', 'veille'];

    private const ACTIVITY_SCOPES = [
        'section', 'section_arbre', 'section_parente_antenne', 'section_principale', 'section_personne',
        'racine_exterieur',
    ];

    /** @var array<string, list<string>> list => tags of one row */
    public const LISTS = [
        'horaires' => ['horaire.texte'],
        'participants' => ['participant.nom'],
        'vehicules' => ['vehicule.nom'],
        'vehicules_demandes' => ['vehicule.nombre', 'vehicule.type'],
        'competences' => ['competence.libelle', 'competence.date'],
        'gardes' => ['garde.texte'],
        'resultats' => ['resultat.texte'],
    ];

    /**
     * @return array<string, array{group: string, tags: list<string>, lists: list<string>, roles: list<string>, addresses: list<string>, scopes: list<string>}>
     */
    public static function events(): array
    {
        $activity = fn (array $tags = [], array $lists = []) => [
            'group' => 'activite',
            'tags' => array_merge(self::ACTIVITY_TAGS, $tags),
            'lists' => array_merge(['horaires'], $lists),
            'roles' => self::ACTIVITY_ROLES,
            'addresses' => self::ACTIVITY_ADDRESSES,
            'scopes' => self::ACTIVITY_SCOPES,
        ];
        $person = ['personne.nom', 'personne.section', 'personne.e'];
        $training = array_merge_recursive($activity(['formation.competence', 'formation.type'], ['resultats']), [
            'roles' => ['stagiaires_admis'], 'scopes' => ['racine'],
        ]);
        $note = [
            'group' => 'note',
            'tags' => ['note.numero', 'note.beneficiaire', 'note.montant', 'note.statut', 'note.motif', 'note.commentaire', 'note.lien'],
            'lists' => [],
            'roles' => ['beneficiaire'],
            'addresses' => [],
            'scopes' => ['section_note'],
        ];

        return [
            'activite.creee' => $activity(),
            'activite.inscriptions' => $activity(),
            'activite.validation' => $activity([], ['participants', 'vehicules']),
            'activite.validation_renfort' => $activity(),
            'activite.annulation' => $activity(['activite.motif']),
            'activite.desinscription' => $activity($person),
            'activite.absence' => $activity($person),
            'activite.inscription_salarie' => $activity($person),
            'activite.inscription_renfort_cloture' => $activity($person),
            'activite.inscription_exterieure' => $activity($person),
            'activite.rappel' => $activity(array_merge($person, ['participation.commentaire'])),
            'activite.statistiques_manquantes' => $activity(),
            'activite.remplacement' => array_merge_recursive($activity(['remplacement.statut', 'remplacement.remplace', 'remplacement.remplacant', 'remplacement.periode', 'remplacement.lien']), [
                'roles' => ['remplace', 'remplacant'],
            ]),
            'activite.formation_resultats' => $training,
            'activite.diplomes_a_imprimer' => $training,
            'activite.devis' => [
                'group' => 'activite',
                'tags' => ['activite.libelle', 'activite.lien', 'devis.montant'],
                'lists' => [],
                'roles' => [],
                'addresses' => [],
                'scopes' => ['section'],
            ],
            'renfort.demande' => [
                'group' => 'renfort',
                'tags' => ['activite.libelle', 'activite.date', 'activite.lieu', 'activite.lien', 'renfort.demandeur',
                    'renfort.demandeur_section', 'renfort.nb_vehicules', 'renfort.materiel', 'renfort.point',
                    'renfort.demande_specifique', 'renfort.message'],
                'lists' => ['vehicules_demandes'],
                'roles' => ['responsables_section_cible'],
                'addresses' => [],
                'scopes' => ['section_cible'],
            ],
            'garde.tableau_publie' => [
                'group' => 'garde',
                'tags' => ['garde.type', 'garde.mois', 'garde.lien'],
                'lists' => ['gardes'],
                'roles' => ['personne'],
                'addresses' => [],
                'scopes' => [],
            ],
            'note.soumise' => $note,
            'note.statut' => $note,
            'note.a_rembourser' => $note,
            'chat.message' => [
                'group' => 'information',
                'tags' => ['chat.auteur', 'chat.message', 'chat.lien'],
                'lists' => [],
                'roles' => [],
                'addresses' => [],
                'scopes' => ['racine'],
            ],
            'information.publiee' => [
                'group' => 'information',
                'tags' => ['information.titre', 'information.texte', 'information.section', 'information.lien'],
                'lists' => [],
                'roles' => ['emetteur'],
                'addresses' => [],
                'scopes' => ['section_arbre'],
            ],
            'competence.expiration' => [
                'group' => 'competence',
                'tags' => [],
                'lists' => ['competences'],
                'roles' => ['personne'],
                'addresses' => [],
                'scopes' => ['section_personne'],
            ],
        ];
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::events());
    }

    /**
     * Sample data for the template preview: tag => value, list => rows.
     *
     * @return array{tags: array<string, string>, lists: array<string, list<array<string, string>>>}
     */
    public static function sample(): array
    {
        return [
            'tags' => [
                'organisation.nom' => 'Brigade régionale Vallée-Rhône',
                'destinataire.prenom' => 'Thomas', 'destinataire.nom' => 'GIRARD',
                'destinataire.section' => 'D26-VAL', 'destinataire.email' => 'thomas.girard@example.org',
                'emetteur.nom' => 'Julien ROUX', 'date.jour' => now()->format('d/m/Y'),
                'activite.type' => 'Renfort', 'activite.libelle' => 'Crue de la Drôme : dispositif régional',
                'activite.section' => 'D26 - Délégation de la Drôme', 'activite.lieu' => 'Livron-sur-Drôme',
                'activite.principale' => 'Crue de la Drôme (VR)', 'activite.personnes_requises' => '20',
                'activite.rdv_heure' => '06:30', 'activite.rdv_lieu' => 'Caserne de Livron',
                'activite.commentaire' => 'Prévoir bottes et vêtements de pluie.', 'activite.whatsapp' => '+33600000000',
                'activite.exterieur' => '', 'activite.lien' => url('/operations/events/960001'), 'activite.motif' => 'décrue',
                'activite.date' => now()->addDay()->format('d/m/Y').' 07:00',
                'personne.nom' => 'Léa FAURE', 'personne.section' => 'D26-VAL', 'personne.e' => 'e', 'participation.commentaire' => 'Apporter le sac lot A.',
                'renfort.demandeur' => 'ROUX Julien', 'renfort.demandeur_section' => 'D26',
                'renfort.nb_vehicules' => '2', 'renfort.materiel' => 'Motopompes, groupes électrogènes',
                'renfort.point' => 'Parking du gymnase de Livron', 'renfort.demande_specifique' => 'Équipe avec permis bateau.',
                'renfort.message' => 'Merci de répondre avant 18 h.',
                'devis.montant' => '1 250,00 €',
                'note.numero' => '2026 / 11 / 004', 'note.beneficiaire' => 'Thomas GIRARD', 'note.montant' => '86,40 €',
                'note.statut' => 'validée', 'note.motif' => 'Opérationnel', 'note.commentaire' => '', 'note.lien' => url('/personnel/expenses/1'),
                'chat.auteur' => 'Léa FAURE', 'chat.message' => 'Qui peut passer au local ce soir ?', 'chat.lien' => url('/communication/chat'),
                'information.titre' => 'Consignes crue', 'information.texte' => "Rendez-vous au PC à 7 h.\nBottes obligatoires.",
                'information.section' => 'D26 - Délégation de la Drôme', 'information.lien' => url('/communication/news'),
                'garde.type' => 'Garde week-end', 'garde.mois' => 'novembre 2026', 'garde.lien' => url('/operations/duty/roster'),
            ],
            'lists' => [
                'horaires' => [['horaire.texte' => 'Le lundi 2 novembre 2026, de 07:00 à 19:00'], ['horaire.texte' => 'Le mardi 3 novembre 2026, de 07:00 à 19:00']],
                'participants' => [['participant.nom' => 'GIRARD Thomas'], ['participant.nom' => 'LAMBERT Sophie']],
                'vehicules' => [['vehicule.nom' => 'VPSP 26-1 (GB-261-VR)'], ['vehicule.nom' => 'BLS 26 (BAT-26-01)']],
                'vehicules_demandes' => [['vehicule.nombre' => '2', 'vehicule.type' => 'VPSP']],
                'gardes' => [['garde.texte' => 'Samedi 7 novembre, jour (07:30 - 19:30)'], ['garde.texte' => 'Dimanche 15 novembre, nuit (19:30 - 07:30)']],
                'competences' => [['competence.libelle' => 'Premiers secours en équipe 1', 'competence.date' => now()->addDays(20)->format('d/m/Y')]],
            ],
        ];
    }
}
