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

// Locate a member on request through OwnTracks (#122).
return [
    // Member file: the ask
    'ask' => 'Demander sa position',
    'ask_title' => 'Demander la position de :name',
    'ask_any' => 'Demander une position',
    'ask_title_any' => 'Demander la position d’un membre',
    'member' => 'Membre',
    'member_choose' => 'Choisir un membre…',
    'ask_help' => 'Le membre reçoit un message pour installer l’application OwnTracks et accepter le partage pendant la période choisie. Il peut retirer son accord à tout moment ; sa position reste visible sur la carte des membres 24 heures.',
    'starts_at' => 'Début',
    'ends_at' => 'Fin',
    'channel' => 'Envoyer par',
    'channel_sms' => 'SMS',
    'channel_email' => 'E-mail',
    'reason' => 'Motif',
    'reason_placeholder' => 'Ex. : coordination du poste de secours',
    'send' => 'Envoyer la demande',
    'asked' => 'Demande envoyée.',
    'not_sent' => 'La demande est enregistrée mais le message n’a pas pu être envoyé.',
    'too_long' => 'La période ne peut pas dépasser :hours heures.',
    'no_contact' => 'Ce membre n’a pas de coordonnée pour ce canal.',

    // Messages
    'msg_install_subject' => 'Demande de partage de position',
    'msg_install' => ":asker demande à voir votre position du :from au :to (motif : :reason).\nInstallez l’application OwnTracks (iPhone : :ios, Android : :android), puis ouvrez ce lien pour accepter ou refuser : :link",
    'msg_install_email' => ":asker demande à voir votre position du :from au :to (motif : :reason).\n\n1. Installez l’application OwnTracks sur votre téléphone (lien ou QR code ci-dessous).\n2. Ouvrez la page de la demande pour accepter ou refuser.",
    'msg_setup_email' => 'Merci d’avoir accepté. Ouvrez la page ci-dessous sur votre téléphone : son bouton « Ouvrir dans OwnTracks » règle l’application. Vous pouvez aussi y retirer votre accord à tout moment.',
    'link_ios' => 'OwnTracks pour iPhone',
    'link_android' => 'OwnTracks pour Android',
    'link_consent' => 'Accepter ou refuser la demande',
    'link_setup' => 'Régler OwnTracks et gérer votre accord',
    'msg_setup_subject' => 'Partage de position : réglage d’OwnTracks',
    'msg_setup' => 'Merci. Ouvrez ce lien sur votre téléphone pour régler OwnTracks (QR code et réglages). Vous pouvez y retirer votre accord à tout moment : :link',

    // Consent page
    'page_title' => 'Partage de position',
    'page_ask' => ':asker demande à voir votre position.',
    'page_window' => 'Du :from au :to',
    'page_reason' => 'Motif : :reason',
    'page_privacy' => 'Votre position n’est enregistrée que pendant cette période et reste visible 24 heures sur la carte des membres. Vous pouvez retirer votre accord à tout moment ; OpenBrigade demande alors à OwnTracks d’arrêter le suivi.',
    'accept' => 'J’accepte',
    'refuse' => 'Je refuse',
    'withdraw' => 'Retirer mon accord',
    'state_refused' => 'Vous avez refusé cette demande.',
    'state_withdrawn' => 'Vous avez retiré votre accord. OwnTracks reçoit l’ordre d’arrêter le suivi lors de son prochain envoi.',
    'state_expired' => 'Cette demande est terminée.',
    'setup_title' => 'Régler OwnTracks',
    'setup_open' => 'Ouvrir dans OwnTracks',
    'setup_open_help' => 'Sur le téléphone où OwnTracks est installé, touchez ce bouton. Depuis un autre écran, scannez le QR code avec le téléphone.',
    'setup_manual' => 'Ou saisissez dans OwnTracks ▸ Réglages ▸ Connexion :',
    'setup_mode' => 'Mode',
    'setup_mode_http' => 'HTTP',
    'setup_url' => 'URL',
    'setup_user' => 'Identifiant',
    'setup_password' => 'Mot de passe',
    'setup_qr' => 'QR code de réglage d’OwnTracks',

    // Mon compte ▸ Position
    'mine_title' => 'Demandes de partage de position',
    'mine_empty' => 'Aucune demande en cours.',
    'mine_by' => 'Demandée par :name',
    'mine_state_asked' => 'En attente de votre réponse',
    'mine_state_accepted' => 'Accordée',
    'withdrawn' => 'Accord retiré.',
];
