<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One drawn element of an activity's SITAC: a point (symbol), a line, an area or a text.
 *
 * @property int $id
 * @property int $e_code
 * @property string $kind
 * @property array<string, mixed> $geometry
 * @property string|null $symbol
 * @property string|null $label
 * @property array<string, mixed>|null $style
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $updated_at
 */
class SitacFeature extends Model
{
    use SoftDeletes;

    public const KINDS = ['point', 'line', 'area', 'text'];

    protected $table = 'ob_sitac_feature';

    protected $fillable = ['e_code', 'kind', 'geometry', 'symbol', 'label', 'style', 'created_by', 'updated_by'];

    protected $casts = ['e_code' => 'integer', 'geometry' => 'array', 'style' => 'array'];
}
