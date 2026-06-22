<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penyewa extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = "m_penyewa";

    protected $fillable = [
        "tenant_code",
        "name",
        "nik",
        "phone",
        "email",
        "address",
        "npwp",
        "emergency_contact",
        "notes",
    ] ;
}
