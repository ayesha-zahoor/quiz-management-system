<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class Institute extends Model
{
    protected $fillable = ['name', 'license_key', 'license_expires_at', 'status','logo','email','phone','address'];

    protected function casts(): array
    {
        return ['license_expires_at' => 'datetime'];
    }

    
    public function configuration(): HasOne
    {
        return $this->hasOne(InstituteConfiguration::class,'institute_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class,'institute_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

protected $appends = ['effective_status'];

public function getEffectiveStatusAttribute(): string
{
    if ($this->status === 'suspended') {
        return 'suspended';
    }

    if ($this->license_expires_at
        && Carbon::parse($this->license_expires_at)->endOfDay()->isPast()) {
        return 'expired';
    }

    return $this->status === 'expired' ? 'expired' : 'active';
}
public function isActive(): bool
{
    return $this->effective_status === 'active';
}

public function inactiveMessage(): string
{
    return $this->effective_status === 'suspended'
        ? 'Your institute has been suspended. Please contact your platform support team.'
        : 'Your institute\'s license has expired. Please contact platform support team to renew it.';
}
}
