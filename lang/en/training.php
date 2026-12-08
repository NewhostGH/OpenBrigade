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

// Training results (#119, legacy evenement_display.php tab 5 / evenement_diplome.php).

return [
    'title' => 'Training results',
    'button' => 'Results',
    'intro' => ':type :competence. Check the trainees who passed the training.',
    'not_closed' => 'Results can be entered once the activity is closed.',
    'read_only' => 'Only the activity leads or people with permission 4 in its section can enter results.',
    'col_trainee' => 'Trainee',
    'col_passed' => 'Passed',
    'col_number' => 'Diploma no.',
    'col_expiry' => 'Valid until',
    'col_competence' => 'Current skill',
    'empty' => 'No trainees: trainees are the registered participants without a role.',
    'external' => 'external',
    'minor' => 'under 18',
    'partial' => 'Did not attend all parts of the training.',
    'competence_none' => 'In training',
    'competence_valid' => 'Valid',
    'competence_until' => 'Valid until :date',
    'competence_expired' => 'Expired since :date',
    'competence_secondary' => 'secondary',
    'comment' => 'Comment',
    'prolong' => 'Also extend the lower skills in the hierarchy to the same date',
    'prolong_mandatory' => 'The lower skills in the hierarchy are extended to the same date.',
    'grants_hint' => 'Trainees who pass an initial training receive the skill.',
    'save' => 'Save results',
    'saved' => '{0} Results saved: no trainees passed.|{1} Results saved: 1 trainee passed.|[2,*] Results saved: :count trainees passed.',
    'notify_number' => 'diploma no. :number',
    'notify_expiry' => 'valid until :date',
];
