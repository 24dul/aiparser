<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterEquipment extends Model
{
    protected $table = 'master_equipments';

    protected $fillable = [
        'no_equipment',
        'equipment_name',
    ];
}
