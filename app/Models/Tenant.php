<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = "m_tenant";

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
