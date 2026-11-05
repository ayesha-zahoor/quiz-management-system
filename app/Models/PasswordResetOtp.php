<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PasswordResetOtp extends Model
{
    protected $fillable = [
         'user_id',
        'otp',
        'expires_at',
        'verified_at',
        'attempts',
         'sent_at',
    ];
    protected function casts():array {
        return[
            'expires_at'=>'datetime',
            'verified_at'=>'datetime',
        ];
    }
    public function users():BelongsTo{
        return $this->BelongsTo(User::class);
    }
}
