<?php

use App\Models\User;

it('upper-cases accented surnames and capitalises accented first names', function () {
    $user = new User;
    $user->P_NOM = 'Ménard';
    $user->P_PRENOM = 'élodie';

    expect($user->full_name)->toBe('Élodie MÉNARD');
});
