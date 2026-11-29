<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Screen extends Model {
 protected $fillable=['device_id','name','token_hash','enabled','player_version','content_version','last_seen_at','last_sync_at','last_error','meta'];
 protected function casts(): array { return ['enabled'=>'boolean','last_seen_at'=>'datetime','last_sync_at'=>'datetime','meta'=>'array']; }
 /** One threshold for the dashboard badge and the offline alert job. */
 public const OFFLINE_AFTER_SECONDS=600;
 public function health(): string {
  if (!$this->last_seen_at || $this->last_seen_at->lt(now()->subSeconds(self::OFFLINE_AFTER_SECONDS))) return 'offline';
  if ($this->last_error) return 'warning';
  return 'online';
 }
}
