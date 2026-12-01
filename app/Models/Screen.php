<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Screen extends Model {
 protected $fillable=['device_id','name','token_hash','enabled','player_version','content_version','last_seen_at','last_sync_at','last_error','meta'];
 protected function casts(): array { return ['enabled'=>'boolean','last_seen_at'=>'datetime','last_sync_at'=>'datetime','meta'=>'array']; }
 /** One threshold for the dashboard badge and the offline alert job. */
 public const OFFLINE_AFTER_SECONDS=600;
 /** Grace period for a device to download a new release before it counts as showing old content. */
 public const STALE_AFTER_SECONDS=600;

 /** online | stale (talks to us but shows an older release) | warning (sync error) | offline */
 public function health(): string {
  if (!$this->last_seen_at || $this->last_seen_at->lt(now()->subSeconds(self::OFFLINE_AFTER_SECONDS))) return 'offline';
  if ($this->isStale()) return 'stale';
  if ($this->last_error) return 'warning';
  return 'online';
 }

 public function isStale(): bool {
  $expected=$this->meta['expected_version']??null; $since=$this->meta['expected_since']??null;
  if (!$expected || !$since || $this->content_version===$expected) return false;
  return \Illuminate\Support\Carbon::parse($since)->lt(now()->subSeconds(self::STALE_AFTER_SECONDS));
 }

 /** Label and badge class shared by the dashboard and the screens pages. */
 public function healthLabel(): array {
  return match($this->health()){
   'online'=>['Ligado','ok'],
   'stale'=>['Conteúdo desatualizado','warn'],
   'warning'=>['Com aviso','warn'],
   default=>['Sem ligação','off'],
  };
 }
}
