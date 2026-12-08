<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The SITAC of an activity frozen at one moment (by hand, or at a main courante entry): a GeoJSON
 * FeatureCollection of the drawing and the live positions.
 *
 * @property int $id
 * @property int $e_code
 * @property Carbon $taken_at
 * @property int|null $taken_by
 * @property string $reason
 * @property string|null $label
 * @property string $geojson
 */
class SitacSnapshot extends Model
{
    public $timestamps = false;

    protected $table = 'ob_sitac_snapshot';

    protected $fillable = ['e_code', 'taken_at', 'taken_by', 'reason', 'label', 'geojson'];

    protected $casts = ['e_code' => 'integer', 'taken_at' => 'datetime'];
}
