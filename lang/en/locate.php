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
    'ask' => 'Ask for their location',
    'ask_title' => 'Ask for the location of :name',
    'ask_any' => 'Ask for a location',
    'ask_title_any' => 'Ask for a member’s location',
    'member' => 'Member',
    'member_choose' => 'Choose a member…',
    'ask_help' => 'The member receives a message to install the OwnTracks app and agree to share during the chosen period. They can withdraw their consent at any time; their location stays visible on the members map for 24 hours.',
    'starts_at' => 'Start',
    'ends_at' => 'End',
    'channel' => 'Send by',
    'channel_sms' => 'SMS',
    'channel_email' => 'Email',
    'reason' => 'Reason',
    'reason_placeholder' => 'E.g. first-aid post coordination',
    'send' => 'Send request',
    'asked' => 'Request sent.',
    'not_sent' => 'The request is saved but the message could not be sent.',
    'too_long' => 'The period cannot exceed :hours hours.',
    'no_contact' => 'This member has no contact details for this channel.',

    // Messages
    'msg_install_subject' => 'Location sharing request',
    'msg_install' => ":asker asks to see your location from :from to :to (reason: :reason).\nInstall the OwnTracks app (iPhone: :ios, Android: :android), then open this link to accept or decline: :link",
    'msg_install_email' => ":asker asks to see your location from :from to :to (reason: :reason).\n\n1. Install the OwnTracks app on your phone (link or QR code below).\n2. Open the request page to accept or decline.",
    'msg_setup_email' => 'Thank you for accepting. Open the page below on your phone: its “Open in OwnTracks” button configures the app. You can also withdraw your consent there at any time.',
    'link_ios' => 'OwnTracks for iPhone',
    'link_android' => 'OwnTracks for Android',
    'link_consent' => 'Accept or decline the request',
    'link_setup' => 'Set up OwnTracks and manage your consent',
    'msg_setup_subject' => 'Location sharing: OwnTracks setup',
    'msg_setup' => 'Thank you. Open this link on your phone to set up OwnTracks (QR code and settings). You can withdraw your consent there at any time: :link',

    // Consent page
    'page_title' => 'Location sharing',
    'page_ask' => ':asker asks to see your location.',
    'page_window' => 'From :from to :to',
    'page_reason' => 'Reason: :reason',
    'page_privacy' => 'Your location is recorded only during this period and stays visible on the members map for 24 hours. You can withdraw your consent at any time; OpenBrigade then asks OwnTracks to stop tracking.',
    'accept' => 'I accept',
    'refuse' => 'I decline',
    'withdraw' => 'Withdraw my consent',
    'state_refused' => 'You declined this request.',
    'state_withdrawn' => 'You withdrew your consent. OwnTracks is told to stop tracking on its next upload.',
    'state_expired' => 'This request has ended.',
    'setup_title' => 'Set up OwnTracks',
    'setup_open' => 'Open in OwnTracks',
    'setup_open_help' => 'On the phone where OwnTracks is installed, tap this button. From another screen, scan the QR code with the phone.',
    'setup_manual' => 'Or enter in OwnTracks ▸ Settings ▸ Connection:',
    'setup_mode' => 'Mode',
    'setup_mode_http' => 'HTTP',
    'setup_url' => 'URL',
    'setup_user' => 'Username',
    'setup_password' => 'Password',
    'setup_qr' => 'OwnTracks setup QR code',

    // My account ▸ Location
    'mine_title' => 'Location sharing requests',
    'mine_empty' => 'No pending requests.',
    'mine_by' => 'Requested by :name',
    'mine_state_asked' => 'Waiting for your reply',
    'mine_state_accepted' => 'Granted',
    'withdrawn' => 'Consent withdrawn.',
];
