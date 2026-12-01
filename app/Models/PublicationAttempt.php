<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PublicationAttempt extends Model {
 /** Social states: not_configured · skipped (later version, not auto-posted) · queued · publishing · published · failed · unconfirmed. */
 public const LABELS=[
  'published'=>'Publicado','queued'=>'Em fila','publishing'=>'A publicar','failed'=>'Falhou',
  'unconfirmed'=>'Por confirmar','skipped'=>'Não enviado','not_configured'=>'Não configurado','pending'=>'Pendente',
 ];
 /** States from which the operator may send again. */
 public const RETRYABLE=['failed','unconfirmed'];
 protected $fillable=['publication_id','channel','status','external_id','container_id','error','started_at','completed_at'];
 protected function casts(): array { return ['completed_at'=>'datetime','started_at'=>'datetime']; }
 public function publication():BelongsTo{return $this->belongsTo(Publication::class);}
 public function label():string{return self::LABELS[$this->status]??$this->status;}
 public function tone():string{return match($this->status){'published'=>'ok','not_configured','skipped','queued','publishing'=>'',default=>'warn'};}
}
