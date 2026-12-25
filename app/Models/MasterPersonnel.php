<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPersonnel extends Model
{
    protected $table = 'master_personnels';

    protected $fillable = [
        'badge_no',
        'full_name',
        'role',
        'job_title',
        'default_equipment',
    ];
}
