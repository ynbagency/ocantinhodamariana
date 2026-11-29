<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Media\GenerateImageDerivatives;
use App\Domain\Operations\Audit;
use App\Models\MediaAsset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MediaController
{
    public function index(): View
    {
        return view('operation.media', ['assets'=>MediaAsset::latest()->paginate(24)]);
    }

    public function store(Request $request, GenerateImageDerivatives $derivatives, Audit $audit): RedirectResponse
    {
        $data=$request->validate([
            'image'=>'required|file|image|mimes:jpg,jpeg,png,webp|max:12288',
            'title'=>'nullable|string|max:120',
            'focal_x'=>'nullable|numeric|min:0|max:1',
            'focal_y'=>'nullable|numeric|min:0|max:1',
        ]);

        $file=$data['image'];
        $bytes=$file->get();
        $basename=Str::random(40);
        $variants=$derivatives->execute('public',$bytes,$basename);

        // The original keeps its metadata (EXIF/GPS), so it stays on the private disk.
        $original=$file->storeAs('media/originals',$basename.'.'.$file->extension(),MediaAsset::ORIGINALS_DISK);
        try {
            $asset=MediaAsset::create([
                'title'=>($data['title']??null) ?: pathinfo($file->getClientOriginalName(),PATHINFO_FILENAME),
                'disk'=>'public','path'=>$original,
                'thumb_path'=>$variants['thumb_path'],'web_path'=>$variants['web_path'],
                'signage_path'=>$variants['signage_path'],
                'mime_type'=>$file->getMimeType(),'width'=>$variants['width'],'height'=>$variants['height'],
                'size_bytes'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),
                'focal_x'=>$data['focal_x'] ?? .5,'focal_y'=>$data['focal_y'] ?? .5,
                'created_by'=>$request->user()->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk(MediaAsset::ORIGINALS_DISK)->delete($original);
            Storage::disk('public')->delete(array_values(array_filter($variants,'is_string')));
            throw $e;
        }
        $audit->write('media.uploaded',$asset,[],$request);

        return back()->with('status','Fotografia adicionada à biblioteca.');
    }

    public function show(MediaAsset $asset, string $variant): Response
    {
        abort_unless(in_array($variant,MediaAsset::VARIANTS,true),404);
        $path=$asset->preferredPath($variant);
        abort_unless($path && Storage::disk($asset->disk)->exists($path),404);
        return response(Storage::disk($asset->disk)->get($path),200,[
            'Content-Type'=>'image/jpeg','Cache-Control'=>'private, max-age=300','X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function updateFocus(Request $request, MediaAsset $asset, Audit $audit): RedirectResponse
    {
        $d=$request->validate(['focal_x'=>'required|numeric|min:0|max:1','focal_y'=>'required|numeric|min:0|max:1']);
        $asset->update($d);
        $audit->write('media.focus.updated',$asset,$d,$request);
        return back()->with('status','Ponto focal atualizado.');
    }

    public function destroy(Request $request, MediaAsset $asset, Audit $audit): RedirectResponse
    {
        if ($asset->isReferenced()) {
            return back()->withErrors(['media'=>'Esta fotografia está a ser usada num prato ou conteúdo. Retire-a primeiro.']);
        }
        Storage::disk($asset->disk)->delete(array_filter([$asset->thumb_path,$asset->web_path,$asset->signage_path]));
        Storage::disk(MediaAsset::ORIGINALS_DISK)->delete($asset->path);
        $audit->write('media.deleted',null,['id'=>$asset->id,'title'=>$asset->title],$request);
        $asset->delete();
        return back()->with('status','Fotografia apagada.');
    }
}
