<?php
namespace App\Models;
use App\Notifications\ResetPasswordLink;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
 use Notifiable;
 public const ROLES=['operator'=>'Operador','admin'=>'Administrador'];
 protected $fillable=['name','email','password','role'];
 protected $hidden=['password','remember_token','two_factor_secret','two_factor_recovery_codes'];
 protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','two_factor_secret'=>'encrypted','two_factor_recovery_codes'=>'encrypted:array','two_factor_confirmed_at'=>'datetime','last_login_at'=>'datetime','disabled_at'=>'datetime']; }
 public function isOperator(): bool { return in_array($this->role,['operator','admin'],true); }
 public function isAdmin(): bool { return $this->role==='admin'; }
 public function isDisabled(): bool { return $this->disabled_at!==null; }
 public function hasTwoFactor(): bool { return $this->two_factor_confirmed_at!==null && filled($this->two_factor_secret); }
 public function sendPasswordResetNotification($token): void { $this->notify(new ResetPasswordLink($token)); }
}
