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

namespace App\Support\Documents;

/**
 * Built-in bodies of the document models (Administration ▸ Modèles de documents), ported
 * from eBrigade's config_doc.php conventions (#14), plus the letter to a new
 * member (#127). A horizontal rule is a
 * page break; ##signature## is where the signed PDF draws the section
 * signature image.
 */
final class DefaultDocumentTemplates
{
    /** @return array<string, array{name: string, body: string}> */
    public static function all(): array
    {
        return [
            'convention_dps' => ['name' => 'Convention DPS', 'body' => self::dps()],
            'convention_formation' => ['name' => 'Convention de formation', 'body' => self::training()],
            'courrier_nouvel_adherent' => ['name' => 'Courrier au nouvel adhérent', 'body' => self::newMember()],
        ];
    }

    /** Generic welcome letter (the legacy text was one federation's own). */
    private static function newMember(): string
    {
        return <<<'HTML'
<p style="text-align: right">##membre.civilite## ##membre.prenom## ##membre.nom##<br>##membre.adresse##<br>##membre.code_postal## ##membre.ville##</p>
<p style="text-align: right">##section.ville##, le ##date.jour##</p>
<p><strong>Objet : votre adhésion</strong></p>
<p>##membre.civilite## ##membre.nom##,</p>
<p>Nous vous souhaitons la bienvenue au sein de ##organisation.nom## et vous remercions de la confiance que vous nous témoignez. Votre adhésion prend effet le ##membre.date_adhesion##.</p>
<p>Votre espace personnel est ouvert : ##application.url##<br>Votre identifiant : ##membre.identifiant##</p>
<p>Si vous n'avez pas encore de mot de passe, ou si vous l'avez oublié, utilisez le lien « Mot de passe oublié » de la page de connexion.</p>
##IF cotisation.prelevement##<p>Vous avez choisi de régler votre cotisation par prélèvement SEPA.<br>Début des échéances : ##membre.date_adhesion##<br>Montant mensuel : ##cotisation.mensualite## €</p>##ENDIF cotisation.prelevement##
<p>Pour toute question, la section ##section.nom## se tient à votre disposition.</p>
<p>Nous vous prions d'agréer, ##membre.civilite## ##membre.nom##, nos salutations distinguées.</p>
<p style="text-align: right">##section.responsable##<br>##section.responsable_titre##</p>
<div style="text-align: right">##signature##</div>
HTML;
    }

    private static function training(): string
    {
        return <<<'HTML'
<h2 style="text-align: center">CONVENTION ##IF activite.convention##n° ##activite.convention####ELSE activite.convention##de formation##ENDIF activite.convention##</h2>
<p><strong>Entre :</strong> ##client.nom##</p>
<p><strong>Et :</strong> ##section.nom##</p>
<h3>1. ##section.nom## s'engage :</h3>
<ul>
<li>Type de formation : ##formation.type##</li>
<li>Durée de la formation : ##activite.duree## h</li>
<li>Dates de la formation : ##activite.dates##</li>
<li>Lieu de la formation : ##activite.lieu##</li>
<li>Nombre de participants : ##formation.nb_stagiaires##</li>
<li>Noms des participants : ##formation.stagiaires##</li>
<li>Intervenants prévus : ##formation.formateurs##</li>
<li>Nom et adresse de facturation : ##client.nom##, ##client.adresse## ##client.code_postal## ##client.ville##</li>
</ul>
<h3>2. ##client.nom## s'engage à :</h3>
<ul>
<li>Verser à ##section.nom##, après la réalisation de l'action de formation et à émission de sa facture, la somme de ##activite.tarif## € par personne pour la prestation (exonérée de TVA).</li>
<li>Soit un total de ##formation.total## € pour la session de ##formation.nb_stagiaires## participants.</li>
</ul>
<p>Fait à ##section.ville##, le ##date.jour##</p>
<p><em>Pour ##section.nom##,<br>##section.responsable##</em></p>
<p>##signature##</p>
<p style="text-align: right"><em>Fait à . . . . . . . . . . . . . . . le . . . . . . . . . . . . . . .<br>Pour ##client.nom##</em></p>
<p><em>Convention établie en trois exemplaires originaux, dont deux à retourner signés pour accord au siège de ##section.nom##.</em></p>
HTML;
    }

    private static function dps(): string
    {
        return <<<'HTML'
<p style="text-align: right">##client.nom##<br>##client.adresse##<br>##client.code_postal## ##client.ville##</p>
<p><strong>Objet : dispositif prévisionnel de secours ##activite.libelle##</strong><br><strong>Affaire suivie par : ##activite.responsable##</strong><br>Tél. ##activite.responsable_tel## · Courriel : ##section.email##</p>
<p style="text-align: right">##section.ville##, le ##date.jour##</p>
<p>Madame, Monsieur,</p>
<p>Suite à votre demande de mise en place d'un dispositif prévisionnel de secours (DPS), vous trouverez ci-joint deux exemplaires de la convention précisant les modalités de notre accord. Vous voudrez bien les compléter et nous en retourner un exemplaire signé.</p>
<p>Dans l'attente, veuillez agréer, Madame, Monsieur, nos salutations les meilleures.</p>
<p style="text-align: right"><em>##section.responsable_titre##, ##section.responsable##</em></p>
<p style="text-align: right">##signature##</p>
<hr>
<h2 style="text-align: center">Convention pour la mise en place d'un dispositif prévisionnel de secours</h2>
<p style="text-align: center"><strong>##activite.libelle####IF activite.convention## - convention n° ##activite.convention####ENDIF activite.convention##</strong></p>
<h2>1. Association prestataire</h2>
<p>##section.nom##<br>Adresse : ##section.adresse## ##section.code_postal## ##section.ville##<br>Téléphone : ##section.telephone##<br>Courriel : ##section.email##<br>Ci-après désignée : l'association prestataire<br>Représentée par : ##section.responsable##</p>
<h2>2. Organisateur de l'évènement</h2>
<p>Raison sociale : ##client.nom##<br>Adresse : ##client.adresse## ##client.code_postal## ##client.ville##<br>Téléphone : ##client.telephone##<br>Courriel : ##client.email##<br>Ci-après désigné : l'organisateur<br>Représenté par : ##client.representant##</p>
<h2>3. Objet de la convention</h2>
<h3>3.1 Objet</h3>
<p>La présente convention a pour but de fixer les modalités de fonctionnement entre ##section.nom## et ##client.nom## pour la mise en place d'un dispositif prévisionnel de secours, afin de clarifier le cadre juridique de la prestation de service assurée.</p>
<h3>3.2 Descriptif de l'évènement</h3>
<p>Nom de l'évènement : ##activite.libelle##<br>Date(s) : ##activite.dates##<br>Lieu : ##activite.lieu##<br>Adresse précise : ##activite.adresse##</p>
<h3>3.3 Grille d'évaluation des risques</h3>
<p>Cet évènement a fait l'objet par l'organisateur d'une évaluation des risques dont la grille figure en annexe de la présente convention.</p>
<h3>3.4 Autorisations</h3>
<p>L'organisateur reconnaît posséder toutes les autorisations nécessaires au déroulement de la manifestation et avoir souscrit une assurance responsabilité civile organisateur.</p>
<h3>3.5 Responsabilités</h3>
<p>Conformément aux textes réglementaires, l'organisateur est responsable de l'ensemble de l'organisation et des mesures prises en liaison avec l'autorité de police compétente (maire, préfet). La mise en place d'un dispositif de secours ne peut avoir pour conséquence un transfert de responsabilité vers l'association prestataire.</p>
<hr>
<h2>4. Prestations fournies par le prestataire</h2>
<h3>4.1 Type du dispositif mis en place</h3>
<p>Pour répondre à la demande écrite formulée par ##client.nom##, et au vu du résultat de la grille d'évaluation des risques, ##section.nom## s'engage, conformément au référentiel national relatif aux dispositifs prévisionnels de secours (RNDPS), à mettre en place le dispositif suivant : <strong>##activite.type##</strong>.</p>
<h3>4.2 Composition du dispositif</h3>
<p>Nombre d'intervenants secouristes : ##activite.nb_intervenants##<br>Véhicules de premiers secours : ##activite.nb_vpsp##<br>Autres véhicules : ##activite.nb_autres_vehicules##</p>
<h3>4.3 Les intervenants et les moyens matériels</h3>
<ul>
<li>Les équipiers secouristes sont titulaires du PSE2, les secouristes du PSE1, à jour de leur formation continue et inscrits sur les listes d'aptitude opérationnelle.</li>
<li>Un membre de chaque équipe exerce les fonctions de chef d'équipe ; selon la taille du dispositif, un ou des chefs de poste sont désignés par l'association prestataire.</li>
<li>Les lots de matériel mis à disposition sont conformes au RNDPS.</li>
</ul>
<h3>4.4 Missions</h3>
<p>Les moyens mis en place assurent une présence préventive pendant la manifestation : reconnaître et analyser la situation, prendre les premières mesures de sécurité et de protection, alerter les secours publics, porter les premiers secours et faciliter l'intervention des secours publics.</p>
<h3>4.5 Transport des victimes</h3>
<p>##IF activite.transport##Les véhicules de premiers secours à personnes de l'association prestataire peuvent, après accord du médecin régulateur du SAMU et sous son autorité, participer à l'acheminement des victimes vers une structure de soins.##ELSE activite.transport##L'association prestataire n'assure pas le transport des victimes vers un centre hospitalier. Les évacuations éventuelles sont assurées par les services publics de secours.##ENDIF activite.transport##</p>
<h3>4.6 Modalités opérationnelles</h3>
<p>Les intervenants sont revêtus de leur tenue officielle et interviennent sous la direction de l'encadrement mis en place par ##section.nom##.##IF activite.responsable## L'association est représentée opérationnellement par ##activite.responsable## (tél. ##activite.responsable_tel##).##ENDIF activite.responsable## Le chef de poste prendra contact avec l'organisateur dès son arrivée sur site.</p>
<hr>
<h2>5. Engagements de l'organisateur</h2>
<h3>5.1 Locaux, matériels, moyens de communication</h3>
<p>##IF activite.moyens_installation##L'organisateur s'engage à mettre à la disposition des équipes de secours : ##activite.moyens_installation####ELSE activite.moyens_installation##Pas de moyens particuliers prévus.##ENDIF activite.moyens_installation##</p>
<p>L'organisateur s'engage à mettre à la disposition des équipes de secours un moyen d'appel des secours publics.</p>
<h3>5.2 Conditions de vie</h3>
<p>##IF activite.repas##L'organisateur s'engage à fournir des repas équilibrés et des boissons sans alcool en quantité suffisante pour l'ensemble des intervenants.##ELSE activite.repas##Les repas et les boissons des intervenants ne sont pas pris en charge par l'organisateur.##ENDIF activite.repas##</p>
<h3>5.3 Correspondant de l'organisateur</h3>
<p>##IF activite.contact####activite.contact####ELSE activite.contact##Une personne à désigner##ENDIF activite.contact##, membre de l'organisation, sera l'interlocuteur de l'association prestataire le jour de la manifestation. Le commandement du dispositif est assuré par l'association prestataire.</p>
<h3>5.4 Modalités financières</h3>
<p>L'intervention des secouristes demeure bénévole et l'action de l'association prestataire est à but non lucratif. Toutefois, l'organisateur dédommage l'association des frais engendrés (déplacements, matériel, consommables)##IF devis.montant##, estimés à ##devis.montant## €.##ELSE devis.montant##, pour un montant défini dans le devis remis par l'association.##ENDIF devis.montant##</p>
<p>Cette somme sera réglée par virement ou par chèque à l'ordre de ##section.nom##.</p>
<h2>6. Engagement des deux parties</h2>
<p>Cette convention est signée pour la durée de l'évènement. L'engagement de l'association prestataire est lié à l'acceptation de la présente convention par l'organisateur et à l'autorisation de l'évènement par les pouvoirs publics.</p>
<h2>7. Clauses particulières</h2>
<p>##IF activite.clauses####activite.clauses####ELSE activite.clauses##Néant.##ENDIF activite.clauses##</p>
<p>##activite.clauses2##</p>
<h2>8. Litiges</h2>
<p>En cas de litige, à défaut d'entente entre l'association prestataire et l'organisateur, le contentieux pourra faire l'objet de recours devant les tribunaux compétents.</p>
<p>Convention établie en deux exemplaires à ##section.ville##, le ##date.jour##.</p>
<p><em>Pour ##client.nom##<br>(cachet, nom, prénom et fonction du signataire)</em></p>
<p style="text-align: right"><em>Pour ##section.nom##,<br>##section.responsable##</em></p>
<p style="text-align: right">##signature##</p>
HTML;
    }
}
