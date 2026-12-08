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

return [
    'title' => 'DPS sizing',
    'help' => 'Risk assessment grid from the national reference framework for planned rescue arrangements (RNMSC-DPS).',
    'actors' => 'Arrangement for the performers',
    'actors_comment' => 'Description of the request for the performers',
    'actors_count' => 'Equivalent in first aid responders for the performers',
    'actors_hint' => 'At least 4 if an arrangement is requested for the performers.',
    'public' => 'Arrangement for the public',
    'p1' => 'Declared audience size (P1)',
    'p2' => 'Gathering activity (P2)',
    'p2_options' => [
        '0.25' => 'Seated audience: show, religious ceremony, public meeting, catering, sports event…',
        '0.30' => 'Standing audience: religious ceremony, public meeting, catering, exhibition, fair, trade show, agricultural show…',
        '0.35' => 'Standing audience: show with a static audience, funfair, sports event with audience protection…',
        '0.40' => 'Standing audience: show with a dynamic audience, dancing, feria, local festival, carnival, street show, large parade, sports event without audience protection; or multi-day event with the audience present throughout.',
    ],
    'e1' => 'Site environment and accessibility (E1)',
    'e1_options' => [
        '0.25' => 'Permanent structures (building, hall), public roads with clear access, easy access.',
        '0.30' => 'Temporary structures (bleachers, stands, marquees), natural areas up to 2 ha, stretcher carry of 150 m.',
        '0.35' => 'Natural areas of 2 to 5 ha, stretcher carry of 300 m.',
        '0.40' => 'Natural areas over 5 ha, stretcher carry over 600 m, slopes, embankments, stairs, no vehicle access, progress hindered by the audience.',
    ],
    'e2' => 'Public rescue response time (E2)',
    'e2_options' => [
        '0.25' => '10 minutes or less',
        '0.30' => 'More than 10 and up to 20 minutes',
        '0.35' => 'More than 20 and up to 30 minutes',
        '0.40' => 'More than 30 minutes',
    ],
    'result' => 'Result',
    'ris' => 'First aid responder ratio (RIS)',
    'type' => 'Arrangement',
    'first_aiders' => 'First aid responders for the public',
    'staff' => 'Total staff',
    'split' => 'Example of distribution for the public',
    'sectors' => '{1} :count sector|[2,*] :count sectors',
    'posts' => '{1} :count post|[2,*] :count posts',
    'teams' => '{1} :count team|[2,*] :count teams',
    'pairs' => '{1} :count pair|[2,*] :count pairs',
    'saved' => 'Sizing saved: :count people in total.',
    'minimum' => 'Minimum staff (sizing): :count',
    'not_saved' => 'No sizing saved yet.',
    'type_authority' => 'See the competent authority',
    'comment_authority' => 'No minimum arrangement required: see the competent authority.',
    'comment_me' => 'Made up of 2 to 3 first aid posts at most. Add to the responders: 1 sector chief and 2 logistics officers (LAT) at least.',
    'comment_pe_min' => 'RIS between 1.125 and 4: 4 first aid responders (minimum for a team).',
    'comment_paps' => 'If the performers present a different risk from the public and no arrangement is planned for them, PAPS is not enough.',
    'comment_paps_far' => 'Public rescue more than 30 minutes away: DPS-PE.',
    'comment_sectors' => 'Add to the responders: 1 arrangement chief, :count sector chief(s) and 2 logistics officers (LAT) at least.',
    'type_flag' => 'DPS sizing',
];
