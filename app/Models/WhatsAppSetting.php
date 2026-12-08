<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['setting_key', 'label', 'phone_number'])]
class WhatsAppSetting extends Model
{
    public const SINGLETON_KEY = 'primary';

    protected $table = 'whatsapp_settings';
}
