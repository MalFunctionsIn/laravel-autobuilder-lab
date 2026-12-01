<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Alert written by AutoBuilder flows and shown in the live feed on /demo.
 */
#[Fillable(['level', 'title', 'message'])]
class Alert extends Model
{
    //
}
