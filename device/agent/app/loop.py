import logging, time

log = logging.getLogger('cantinho.agent')


def sync_once(client, store, state, player_version, telemetry=None):
    """One sync cycle. Never raises: errors are recorded and reported in the heartbeat."""
    pinned = store.pinned()
    try:
        manifest = client.manifest()
        available = str(manifest.get('version'))
        if available != str(store.version()):
            if pinned:
                log.warning('release %s available but device is pinned to %s; not activating', available, pinned)
            else:
                store.stage(manifest, client.fetch)
        state.update(last_sync=int(time.time()), last_error=None)
    except Exception as e:
        state['last_error'] = str(e)[:300]
    state['pinned'] = pinned
    extra = {}
    if telemetry:
        try:
            extra = telemetry() or {}
        except Exception:  # telemetry is optional; it must never hide the heartbeat itself
            extra = {}
    try:
        client.heartbeat({'player_version': player_version, 'content_version': store.version(),
                          'last_sync': state.get('last_sync'), 'last_error': state.get('last_error'),
                          'pinned_version': pinned, **extra})
    except Exception as e:
        if state.get('last_error') is None:
            state['last_error'] = ('heartbeat: ' + str(e))[:300]
    return state
