<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request; use Illuminate\Support\Facades\Auth; use Symfony\Component\HttpFoundation\Response;
class RequireOperator {
 public function handle(Request $r,Closure $next):Response {
  // Checked on every request, so deactivating an account ends its open sessions at once.
  if($r->user()?->isDisabled()){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
  abort_unless($r->user() && in_array($r->user()->role??'operator',['operator','admin'],true),403);
  return $next($r);
 }
}
