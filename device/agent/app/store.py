from pathlib import Path
import json, os, shutil, hashlib, re

VERSION_RE = r'[A-Za-z0-9][A-Za-z0-9_-]{0,159}'
SHA256_RE = r'[0-9a-fA-F]{64}'


class Store:
    def __init__(self, root: Path):
        self.root=root; self.releases=root/'releases'; self.current=root/'current'
        self.pin_file=root/'pinned-version'
        self.releases.mkdir(parents=True, exist_ok=True)

    def version(self):
        p=self.current/'manifest.json'
        if not p.exists(): return None
        try: return json.loads(p.read_text())['version']
        except Exception: return None

    def pinned(self):
        """Version pinned by rollback.sh; while set, the agent must not activate new releases."""
        try: value=self.pin_file.read_text(encoding='utf-8').strip()
        except OSError: return None
        # A corrupt pin still blocks updates: failing safe keeps the operator's rollback in force.
        return value if re.fullmatch(VERSION_RE, value) else 'invalid'

    @staticmethod
    def _validate(manifest):
        if not isinstance(manifest, dict) or 'version' not in manifest:
            raise ValueError('manifest without version')
        version=str(manifest['version'])
        if not re.fullmatch(VERSION_RE, version):
            raise ValueError('invalid release version')
        assets=manifest.get('assets',[])
        if not isinstance(assets, list): raise ValueError('invalid asset list')
        for a in assets:
            if not isinstance(a, dict): raise ValueError('invalid asset entry')
            value=a.get('path')
            if not isinstance(value,str) or not value or '\\' in value or ':' in value or value.startswith('/') or any(p in ('','..','.') for p in value.split('/')) or value=='manifest.json':
                raise ValueError('invalid asset path')
            if not isinstance(a.get('url'), str) or not a['url']:
                raise ValueError(f'asset without url: {value}')
            if not isinstance(a.get('sha256'), str) or not re.fullmatch(SHA256_RE, a['sha256']):
                raise ValueError(f'asset without valid sha256: {value}')
        return version, assets

    def stage(self, manifest, fetch):
        version, assets = self._validate(manifest)
        if version == self.version(): return version
        staging=self.root/f'.staging-{version}'
        shutil.rmtree(staging, ignore_errors=True); staging.mkdir(parents=True)
        try:
            for a in assets:
                rel=Path(a['path']); dest=staging/rel; dest.parent.mkdir(parents=True,exist_ok=True)
                body=fetch(a['url']); dest.write_bytes(body)
                digest=hashlib.sha256(body).hexdigest()
                if digest.lower()!=a['sha256'].lower(): raise ValueError(f'checksum mismatch: {rel}')
            (staging/'manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2),encoding='utf-8')
        except Exception:
            shutil.rmtree(staging, ignore_errors=True)
            raise
        release=self.releases/version; shutil.rmtree(release,ignore_errors=True); os.replace(staging,release)
        tmp=self.root/'.current-new'; tmp.unlink(missing_ok=True); tmp.symlink_to(release, target_is_directory=True)
        os.replace(tmp,self.current)
        self.prune(keep=2); return version

    def prune(self, keep=2):
        active=self.current.resolve() if self.current.exists() else None
        dirs=sorted([p for p in self.releases.iterdir() if p.is_dir()], key=lambda p:p.stat().st_mtime, reverse=True)
        for p in dirs[keep:]:
            if active is not None and p.resolve()==active: continue
            shutil.rmtree(p,ignore_errors=True)
