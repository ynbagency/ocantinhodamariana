<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Operations\Audit;
use App\Models\EditorialContent;
use App\Models\MediaAsset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EditorialController
{
    public function index(): View
    {
        return $this->page(new EditorialContent(['type'=>'food','duration_seconds'=>12,'weight'=>10,'active'=>true]));
    }

    public function edit(EditorialContent $content): View
    {
        return $this->page($content);
    }

    private function page(EditorialContent $editing): View
    {
        return view('operation.editorial',[
            'items'=>EditorialContent::with('media')->latest()->get(),
            'media'=>MediaAsset::latest()->limit(60)->get(),
            'editing'=>$editing,
        ]);
    }

    public function store(Request $r, Audit $audit): RedirectResponse
    {
        $content=EditorialContent::create($this->data($r)+['created_by'=>$r->user()->id]);
        $audit->write('editorial.created',$content,[],$r);
        return back()->with('status','Conteúdo guardado.');
    }

    public function update(Request $r, EditorialContent $content, Audit $audit): RedirectResponse
    {
        $content->update($this->data($r));
        $audit->write('editorial.updated',$content,[],$r);
        return redirect()->route('operation.editorial')->with('status','Conteúdo atualizado.');
    }

    public function toggle(Request $r, EditorialContent $content, Audit $audit): RedirectResponse
    {
        $content->update(['active'=>!$content->active]);
        $audit->write('editorial.toggled',$content,['active'=>$content->active],$r);
        return back()->with('status',$content->active?'Conteúdo ativado.':'Conteúdo desativado.');
    }

    public function destroy(Request $r, EditorialContent $content, Audit $audit): RedirectResponse
    {
        $audit->write('editorial.deleted',null,['id'=>$content->id,'title'=>$content->title],$r);
        $content->delete();
        return redirect()->route('operation.editorial')->with('status','Conteúdo apagado.');
    }

    private function data(Request $r): array
    {
        $d=$r->validate([
            'type'=>'required|in:food,bulgaria,mariana,service,promotion',
            'title'=>'required|string|max:120','eyebrow'=>'nullable|string|max:60',
            'body'=>'nullable|string|max:600','media_asset_id'=>'nullable|exists:media_assets,id',
            'duration_seconds'=>'required|integer|min:8|max:30','weight'=>'required|integer|min:1|max:100',
            'starts_at'=>'nullable|date','ends_at'=>'nullable|date|after_or_equal:starts_at',
        ]);
        $d['active']=$r->boolean('active');
        return $d;
    }
}
