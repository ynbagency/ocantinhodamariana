from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import json, logging, mimetypes, threading, time, os
from .config import Config
from .store import Store
from .sync import SyncClient
from .player import with_version_watcher
from .loop import sync_once
from urllib.parse import urlsplit, unquote

FALLBACK=b"""<!doctype html><html lang="pt"><meta charset="utf-8"><style>html,body{height:100%;margin:0;background:#F7F0E4;color:#241A16;font-family:system-ui}main{height:100%;display:grid;place-items:center;text-align:center}h1{font-size:5vw;color:#7A1E1E}p{font-size:2vw}</style><main><div><h1>O Cantinho da Mariana</h1><p>Pergunte-nos pelos pratos de hoje</p></div></main>"""

cfg=Config.load()
store=Store(cfg.data_dir); state={'last_sync':None,'last_error':None,'pinned':None}; PLAYER_VERSION='1.2.0'

def sync_loop():
    client=SyncClient(cfg)
    while True:
        sync_once(client,store,state,PLAYER_VERSION)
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
