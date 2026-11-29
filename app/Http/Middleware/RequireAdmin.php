<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request; use Symfony\Component\HttpFoundation\Response;
/** Restaurant facts, reward rules and balance corrections are owner/admin decisions. */
class RequireAdmin {
 public function handle(Request $r,Closure $next):Response {
  abort_unless($r->user()?->isAdmin(),403);
  return $next($r);
 }
}
