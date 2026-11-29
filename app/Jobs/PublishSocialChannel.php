<?php
namespace App\Jobs;
use App\Domain\Operations\RaiseOperationalEvent; use App\Domain\Social\MetaPublisher; use App\Models\Publication; use App\Models\PublicationAttempt;
use Illuminate\Contracts\Queue\ShouldQueue; use Illuminate\Foundation\Queue\Queueable; use Throwable;
class PublishSocialChannel implements ShouldQueue {
 use Queueable; public int $tries=5; public array $backoff=[60,300,900,3600];
 public function __construct(public int $publicationId,public string $channel){}
 private function attempt():?PublicationAttempt{return PublicationAttempt::where('publication_id',$this->publicationId)->where('channel',$this->channel)->first();}
 public function handle():void{
  $attempt=$this->attempt();
  if($attempt?->status==='published')return; // idempotent: never post the same publication twice
  $p=Publication::findOrFail($this->publicationId);
  (new MetaPublisher($this->channel))->publish($p);
  $attempt?->update(['status'=>'published','error'=>null,'completed_at'=>now()]);
 }
 public function failed(Throwable $e):void{
  $this->attempt()?->update(['status'=>'failed','error'=>mb_substr($e->getMessage(),0,500)]);
  app(RaiseOperationalEvent::class)->execute('social_publish_failed','warning',"social:{$this->channel}:{$this->publicationId}","Falha persistente ao publicar em {$this->channel}.",['error'=>$e->getMessage()]);
 }
}
