<?php

namespace App\Support;

/**
 * Font Awesome icon of a vehicle type (type_vehicule.TV_CODE), the same on the vehicle list, the
 * vehicle record and the vehicle type reference. The legacy TV_ICON images are not used.
 */
final class VehicleTypeIcon
{
    public static function for(?string $code): string
    {
        return match ($code) {
            'ASSU', 'VSAV', 'VPS', 'MPS' => 'fas fa-ambulance',
            'CTU', 'VTU', 'VPI' => 'fas fa-truck',
            'ERS' => 'fas fa-ship',
            'GER' => 'fas fa-bolt',
            'MOTO', 'QUAD' => 'fas fa-motorcycle',
            'PCM' => 'fas fa-satellite-dish',
            'REM' => 'fas fa-trailer',
            'VCYN' => 'fas fa-dog',
            'VELO' => 'fas fa-bicycle',
            'VL', 'VLC', 'SSV' => 'fas fa-car',
            'VLHR' => 'fas fa-truck-monster',
            'VSR' => 'fas fa-truck-pickup',
            'VTD' => 'fas fa-hard-hat',
            'VTH' => 'fas fa-bed',
            'VTI' => 'fas fa-boxes',
            'VTP' => 'fas fa-bus',
            default => 'fas fa-car-side',
        };
    }
}
