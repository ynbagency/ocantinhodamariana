from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import json, logging, mimetypes, threading, time, os
from .config import Config
from .store import Store
from .sync import SyncClient
from .player import with_version_watcher
from .loop import sync_once
from .telemetry import collect as collect_telemetry
from urllib.parse import urlsplit, unquote

# Shown only before the first successful sync (or if the cache is unreadable). It must never look broken:
# brand colours, system serif (the brand fonts arrive with the first bundle) and the §39 fallback message.
FALLBACK="""<!doctype html><html lang="pt-PT"><meta charset="utf-8"><title>O Cantinho da Mariana</title><style>
html,body{height:100%;margin:0;background:#A61E3D;color:#fff;overflow:hidden;cursor:none}
main{height:100%;display:grid;place-items:center;text-align:center;font-family:Georgia,"DejaVu Serif",serif}
small{display:block;font:600 2.2vh/1 system-ui,sans-serif;letter-spacing:.18em;text-transform:uppercase;opacity:.85}
h1{font-size:9vh;line-height:1;margin:2.4vh 0 4vh;font-weight:700}
p{font:400 4.4vh/1.25 system-ui,sans-serif;margin:0}
</style><main><div><small>O Cantinho da Mariana</small><h1>Pergunte-nos pelos<br>pratos de hoje</h1><p>Bem-vindo.</p></div></main>""".encode('utf-8')

cfg=Config.load()
store=Store(cfg.data_dir); state={'last_sync':None,'last_error':None,'pinned':None}; PLAYER_VERSION='1.3.0'

def sync_loop():
    client=SyncClient(cfg)
    while True:
        sync_once(client,store,state,PLAYER_VERSION,lambda: collect_telemetry(cfg.data_dir))
        time.sleep(max(15,cfg.sync_seconds))

class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        request_path=unquote(urlsplit(self.path).path)
        if request_path=='/health': return self.send_json({'ok':True,'version':store.version(),'pinned':state.get('pinned'),'last_sync':state['last_sync'],'last_error':state['last_error']})
        if request_path=='/version': return self.send_json({'player':PLAYER_VERSION,'content':store.version()})
        base=store.current.resolve() if store.current.exists() else None
        rel='index.html' if request_path in ('/','') else request_path.lstrip('/')
        target=(base/rel).resolve() if base else None
        if target and target.is_relative_to(base) and target.is_file():
            body=target.read_bytes(); self.send_response(200); self.send_header('Content-Type',mimetypes.guess_type(str(target))[0] or 'application/octet-stream')
            if rel=='index.html':
                version=json.loads((base/'manifest.json').read_text(encoding='utf-8'))['version']
                body=with_version_watcher(body,version)
        else:
            version=json.loads((base/'manifest.json').read_text(encoding='utf-8'))['version'] if base else None
            body=with_version_watcher(FALLBACK,version); self.send_response(200); self.send_header('Content-Type','text/html; charset=utf-8')
        self.send_header('Cache-Control','no-store'); self.send_header('Content-Length',str(len(body))); self.end_headers(); self.wfile.write(body)
    def send_json(self,obj):
        body=json.dumps(obj).encode(); self.send_response(200); self.send_header('Content-Type','application/json'); self.send_header('Cache-Control','no-store'); self.send_header('Content-Length',str(len(body))); self.end_headers(); self.wfile.write(body)
    def log_message(self,*_): pass

if __name__=='__main__':
    logging.basicConfig(level=logging.INFO,format='%(levelname)s %(name)s: %(message)s')
    threading.Thread(target=sync_loop,daemon=True).start()
    ThreadingHTTPServer(('127.0.0.1',cfg.port),Handler).serve_forever()
