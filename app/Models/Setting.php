<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['address', 'whatsapp', 'phone', 'maps', 'about_us', 'email'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasAuditUsers, HasFactory;
}
