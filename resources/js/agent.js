const enc = new TextEncoder();
const dec = new TextDecoder();

const b64 = (buf) => {
    const bytes = new Uint8Array(buf);
    let s = '';
    for (let i = 0; i < bytes.length; i += 0x8000) {
        s += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
    }
    return btoa(s);
};
const unb64 = (s) => Uint8Array.from(atob(s), (c) => c.charCodeAt(0));
const uuid = () =>
    crypto.randomUUID
        ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
              const r = (Math.random() * 16) | 0;
              return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
          });

const EVENT_LABELS = {
    dispatched: 'Dispatched',
    in_transit: 'In transit',
    arrived: 'Arrived',
    collected: 'Collected',
    exception: 'Exception reported',
    cancelled: 'Cancelled',
    returned: 'Returned',
};

const DB_NAME = 'dpcris-agent';
const STORE = 'outbox';

const openDb = () =>
    new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, 1);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE)) {
                db.createObjectStore(STORE, { keyPath: 'id' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });

const dbAll = async () => {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readonly');
        const req = tx.objectStore(STORE).getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => reject(req.error);
    });
};
const dbPut = async (item) => {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readwrite');
        tx.objectStore(STORE).put(item);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
};
const dbDelete = async (id) => {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readwrite');
        tx.objectStore(STORE).delete(id);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
};

const deviceUuid = () => {
    let u = localStorage.getItem('dpcris.device');
    if (!u) {
        u = uuid();
        localStorage.setItem('dpcris.device', u);
    }
    return u;
};

const fmt = (iso) =>
    new Date(iso).toLocaleString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });

const localDatetime = (date) => {
    const d = new Date(date);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

const cfgEl = document.getElementById('agent-config');

if (cfgEl) {
    initAgent(JSON.parse(cfgEl.textContent));
}

function initAgent(config) {
    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => Array.from(document.querySelectorAll(sel));
    const API = config.apiBase;
    const token = config.token;

    const state = {
        key: null,
        bootstrap: null,
        syncing: false,
        lat: null,
        lng: null,
        scanner: null,
    };

    if (!window.crypto || !window.crypto.subtle) {
        const box = $('#agent-log');
        box.className = 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800';
        box.textContent = 'This browser needs HTTPS or localhost to enable encrypted offline storage. Open the portal via localhost or HTTPS.';
        return;
    }

    const log = (message, tone = 'info') => {
        const box = $('#agent-log');
        const tones = {
            info: 'border-sky-200 bg-sky-50 text-sky-900',
            success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
            error: 'border-rose-200 bg-rose-50 text-rose-900',
        };
        box.className = 'rounded-xl border px-4 py-3 text-sm ' + (tones[tone] || tones.info);
        box.textContent = message;
        box.classList.remove('hidden');
    };

    const getSalt = () => {
        let s = localStorage.getItem('dpcris.salt');
        if (!s) {
            const bytes = crypto.getRandomValues(new Uint8Array(16));
            s = b64(bytes);
            localStorage.setItem('dpcris.salt', s);
        }
        return unb64(s);
    };

    const deriveKey = async (passphrase) => {
        const material = await crypto.subtle.importKey('raw', enc.encode(passphrase), 'PBKDF2', false, ['deriveKey']);
        return crypto.subtle.deriveKey(
            { name: 'PBKDF2', salt: getSalt(), iterations: 150000, hash: 'SHA-256' },
            material,
            { name: 'AES-GCM', length: 256 },
            false,
            ['encrypt', 'decrypt'],
        );
    };

    const encryptJson = async (value) => {
        const iv = crypto.getRandomValues(new Uint8Array(12));
        const ct = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, state.key, enc.encode(JSON.stringify(value)));
        return { iv: b64(iv), ct: b64(ct) };
    };

    const decryptJson = async (rec) => {
        const pt = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: unb64(rec.iv) }, state.key, unb64(rec.ct));
        return JSON.parse(dec.decode(pt));
    };

    const unlockVault = async (passphrase) => {
        const key = await deriveKey(passphrase);
        const check = localStorage.getItem('dpcris.vault.check');
        if (check) {
            const [iv, ct] = check.split('.');
            try {
                const pt = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: unb64(iv) }, key, unb64(ct));
                if (dec.decode(pt) !== 'dpcris-vault-ok') throw new Error('bad');
            } catch (e) {
                throw new Error('Incorrect passphrase for this device vault.');
            }
        } else {
            state.key = key;
            const marker = await encryptJson('dpcris-vault-ok');
            localStorage.setItem('dpcris.vault.check', marker.iv + '.' + marker.ct);
            return;
        }
        state.key = key;
    };

    const stopScanner = async () => {
        if (state.scanner) {
            try {
                await state.scanner.stop();
                await state.scanner.clear();
            } catch (e) {
                /* ignore */
            }
            state.scanner = null;
        }
        $('#scanner').classList.add('hidden');
    };

    const toggleScanner = async () => {
        if (state.scanner) {
            await stopScanner();
            return;
        }
        const box = $('#scanner');
        try {
            const mod = await import('html5-qrcode');
            const Html5Qrcode = mod.Html5Qrcode || (mod.default && mod.default.Html5Qrcode);
            if (!Html5Qrcode) throw new Error('Scanner library could not be loaded');
            box.classList.remove('hidden');
            box.innerHTML = '<div id="scanner-reader" class="w-full"></div>';
            state.scanner = new Html5Qrcode('scanner-reader');
            await state.scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (text) => {
                    const match = String(text).match(/DP-\d{4}-\d{6}/i);
                    const value = match ? match[0].toUpperCase() : String(text).trim().toUpperCase().slice(0, 30);
                    $('#event-tracking-no').value = value;
                    log('Scanned: ' + value, 'success');
                    stopScanner();
                },
                () => {},
            );
        } catch (e) {
            box.classList.add('hidden');
            log('Camera scanner unavailable: ' + (e.message || e), 'error');
        }
    };

    const applyBootstrap = (data) => {
        state.bootstrap = data;
        localStorage.setItem('dpcris.bootstrap', JSON.stringify(data));

        const districts = data.districts || [];
        const options = districts.map((d) => `<option value="${d.id}">${d.name}</option>`).join('');
        $('#parcel-form [name="origin_district_id"]').innerHTML = '<option value="">Select origin…</option>' + options;
        $('#parcel-form [name="destination_district_id"]').innerHTML = '<option value="">Select destination…</option>' + options;
        $('#event-district').innerHTML = '<option value="">— No district —</option>' + options;

        const types = data.event_types || [];
        $('#event-type').innerHTML = types
            .map((t) => `<option value="${t}">${EVENT_LABELS[t] || t}</option>`)
            .join('');

        renderParcels(data.parcels || []);
        if (!navigator.onLine) {
            log('Working offline with the cached agent bootstrap.', 'info');
        }
    };

    const loadBootstrap = async () => {
        const cached = localStorage.getItem('dpcris.bootstrap');
        if (cached) {
            try {
                applyBootstrap(JSON.parse(cached));
            } catch (e) {
                /* ignore */
            }
        }
        if (!navigator.onLine) return;
        try {
            const res = await fetch(API + '/agent/bootstrap', {
                headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
            });
            if (res.ok) {
                applyBootstrap(await res.json());
            } else if (res.status === 401 || res.status === 403) {
                log('Your agent session has expired. Sign in again from the portal to refresh the token.', 'error');
            }
        } catch (e) {
            /* stay on cache */
        }
    };

    const refreshParcels = async () => {
        if (!navigator.onLine) return;
        try {
            const res = await fetch(API + '/agent/parcels', {
                headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
            });
            if (res.ok) {
                const data = await res.json();
                if (state.bootstrap) {
                    state.bootstrap.parcels = data.parcels || [];
                    localStorage.setItem('dpcris.bootstrap', JSON.stringify(state.bootstrap));
                }
                renderParcels(data.parcels || []);
            }
        } catch (e) {
            /* ignore */
        }
    };

    const renderParcels = (parcels) => {
        const list = $('#parcels-list');
        if (!parcels.length) {
            list.innerHTML = '<li class="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-500">No parcels synced yet. Captures appear here after a successful sync.</li>';
            return;
        }
        list.innerHTML = parcels
            .map((p) => {
                const badge = p.tariff_mismatch
                    ? '<span class="rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-semibold text-orange-800">Tariff query</span>'
                    : p.risk_band
                      ? `<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Risk: ${p.risk_band}</span>`
                      : '';
                return `<li class="rounded-xl border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-sm font-semibold text-slate-900">${p.tracking_no}</span>
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">${p.status_label}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-600">${p.origin || '—'} → ${p.destination || '—'} · ${p.service_type} · ${p.weight_kg} kg</p>
                    <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-500">${badge}<span>${p.registered_at ? fmt(p.registered_at) : ''}</span></div>
                </li>`;
            })
            .join('');
    };

    const renderCounts = async () => {
        const all = await dbAll();
        const pending = all.filter((i) => i.status === 'pending').length;
        const rejected = all.filter((i) => i.status === 'rejected').length;
        $('#outbox-count').textContent = String(pending);
        $('#outbox-rejected').textContent = rejected ? `${rejected} rejected — needs attention` : '';
    };

    const renderOutbox = async () => {
        const all = await dbAll();
        all.sort((a, b) => (a.created_at < b.created_at ? 1 : -1));
        const list = $('#outbox-list');
        if (!all.length) {
            list.innerHTML = '<li class="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-500">Outbox is empty. Everything captured on this device has been synced.</li>';
        } else {
            list.innerHTML = all
                .map((it) => {
                    const ok = it.status === 'pending';
                    const errors = (it.errors || []).map((e) => `<li>${e}</li>`).join('');
                    return `<li class="rounded-xl border ${ok ? 'border-slate-200' : 'border-rose-200 bg-rose-50'} p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">${it.label}</p>
                                <p class="text-[11px] text-slate-500">${it.kind === 'parcel' ? 'Parcel capture' : 'Parcel event'} · queued ${fmt(it.created_at)}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${ok ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800'}">${ok ? 'Encrypted · pending' : 'Rejected'}</span>
                        </div>
                        ${errors ? `<ul class="mt-2 list-disc pl-5 text-xs text-rose-700">${errors}</ul>` : ''}
                        ${!ok ? `<button type="button" data-delete="${it.id}" class="mt-2 rounded-md border border-rose-300 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700">Discard</button>` : ''}
                    </li>`;
                })
                .join('');
        }

        const rejected = all.filter((i) => i.status === 'rejected').map((i) => i.id);
        $('#outbox-rejected').textContent = rejected.length ? `${rejected.length} rejected — needs attention` : '';
        list.querySelectorAll('[data-delete]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await dbDelete(btn.getAttribute('data-delete'));
                await renderCounts();
                await renderOutbox();
            });
        });
    };

    const renderLastSync = () => {
        const last = localStorage.getItem('dpcris.lastSync');
        $('#last-sync').textContent = last ? fmt(last) : 'Never';
    };

    const setTab = (name) => {
        $$('[data-tab]').forEach((btn) => {
            const active = btn.getAttribute('data-tab') === name;
            btn.className =
                'agent-tab flex-1 whitespace-nowrap rounded-lg px-3 py-2 ' +
                (active ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900');
        });
        $$('[data-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.getAttribute('data-panel') !== name);
        });
    };

    const addToOutbox = async (kind, payload, label) => {
        const record = {
            id: uuid(),
            kind,
            label,
            status: 'pending',
            errors: [],
            created_at: new Date().toISOString(),
            ...(await encryptJson(payload)),
        };
        await dbPut(record);
    };

    const sync = async () => {
        if (state.syncing || !state.key) return;
        if (!navigator.onLine) {
            log('You are offline. Queued items stay encrypted on this device and will sync when you reconnect.', 'info');
            return;
        }
        state.syncing = true;
        $('#sync-btn').disabled = true;
        try {
            const all = await dbAll();
            const pending = all.filter((i) => i.status === 'pending');
            if (!pending.length) {
                log('Outbox is empty — nothing to sync.', 'info');
                return;
            }
            const parcels = [];
            const events = [];
            for (const rec of pending) {
                const payload = await decryptJson(rec);
                if (rec.kind === 'parcel') parcels.push({ rec, payload });
                else events.push({ rec, payload });
            }

            const res = await fetch(API + '/agent/sync', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    Authorization: 'Bearer ' + token,
                },
                body: JSON.stringify({
                    batch_id: uuid(),
                    device_uuid: deviceUuid(),
                    parcels: parcels.map((p) => p.payload),
                    events: events.map((e) => e.payload),
                }),
            });

            if (res.status === 401 || res.status === 403) {
                log('Sync refused (' + res.status + '). Sign in again from the portal to refresh your agent token.', 'error');
                return;
            }

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                log(data.message || 'Sync failed with status ' + res.status, 'error');
                return;
            }

            const apply = async (list, results) => {
                const byIndex = new Map((results || []).map((r) => [r.index, r]));
                for (let i = 0; i < list.length; i++) {
                    const rec = list[i].rec;
                    const result = byIndex.get(i) || { status: 'rejected', errors: ['No result returned by the server.'] };
                    if (result.status === 'accepted' || result.status === 'duplicate') {
                        await dbDelete(rec.id);
                    } else {
                        await dbPut({ ...rec, status: 'rejected', errors: result.errors || ['Rejected by server'] });
                    }
                }
            };

            await apply(parcels, data.parcels);
            await apply(events, data.events);

            localStorage.setItem('dpcris.lastSync', new Date().toISOString());
            renderLastSync();

            const summary = data.summary || {};
            const rejected = Number(summary.rejected || 0);
            log(
                `Sync complete: ${summary.accepted || 0} accepted, ${summary.duplicates || 0} duplicate(s), ${rejected} rejected.`,
                rejected > 0 ? 'error' : 'success',
            );

            await refreshParcels();
        } catch (e) {
            log('Sync failed: ' + (e.message || e), 'error');
        } finally {
            state.syncing = false;
            $('#sync-btn').disabled = false;
            await renderCounts();
            await renderOutbox();
        }
    };

    const showApp = async () => {
        $('#vault-locked').classList.add('hidden');
        $('#agent-app').classList.remove('hidden');
        $('#event-occurred-at').value = localDatetime(new Date());
        setTab('capture');
        renderLastSync();
        await renderCounts();
        await renderOutbox();
        await loadBootstrap();
        if (navigator.onLine) await sync();
    };

    $('#vault-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const pass = $('#vault-passphrase').value;
        try {
            await unlockVault(pass);
            sessionStorage.setItem('dpcris.pass', pass);
            await showApp();
        } catch (err) {
            log(err.message || 'Could not unlock the vault.', 'error');
        }
    });

    $$('[data-tab]').forEach((btn) => btn.addEventListener('click', () => setTab(btn.getAttribute('data-tab'))));
    $('#sync-btn').addEventListener('click', sync);
    $('#sync-btn-2').addEventListener('click', sync);
    $('#refresh-btn').addEventListener('click', async () => {
        await loadBootstrap();
        await refreshParcels();
        log('Parcel list refreshed.', 'info');
    });
    $('#scan-btn').addEventListener('click', toggleScanner);

    $('#geo-btn').addEventListener('click', () => {
        if (!navigator.geolocation) {
            $('#geo-status').textContent = 'Geolocation is not supported on this device';
            return;
        }
        $('#geo-status').textContent = 'Locating…';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                state.lat = pos.coords.latitude.toFixed(7);
                state.lng = pos.coords.longitude.toFixed(7);
                $('#geo-status').textContent = `Location attached: ${state.lat}, ${state.lng}`;
            },
            () => {
                $('#geo-status').textContent = 'Location permission denied or unavailable';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    $('#parcel-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        const val = (k) => {
            const v = fd.get(k);
            return typeof v === 'string' ? v.trim() : '';
        };

        const consents = {};
        if (fd.get('consent_sender_sms')) consents['sender.sms'] = true;
        if (fd.get('consent_receiver_sms')) consents['receiver.sms'] = true;
        if (fd.get('consent_receiver_whatsapp')) consents['receiver.whatsapp'] = true;
        if (fd.get('consent_receiver_email')) consents['receiver.email'] = true;

        const payload = {
            client_parcel_uuid: uuid(),
            sender_name: val('sender_name'),
            sender_phone: val('sender_phone'),
            sender_email: val('sender_email') || null,
            receiver_name: val('receiver_name'),
            receiver_phone: val('receiver_phone'),
            receiver_email: val('receiver_email') || null,
            origin_district_id: Number(val('origin_district_id')),
            destination_district_id: Number(val('destination_district_id')),
            service_type: val('service_type'),
            weight_kg: Number(val('weight_kg')),
            applied_tariff_mwk: val('applied_tariff_mwk') !== '' ? Number(val('applied_tariff_mwk')) : null,
            declared_value_mwk: val('declared_value_mwk') !== '' ? Number(val('declared_value_mwk')) : null,
            registered_at: new Date().toISOString(),
            consents,
        };

        if (!payload.origin_district_id || !payload.destination_district_id) {
            log('Choose both the origin and destination districts.', 'error');
            return;
        }
        if (!payload.weight_kg || payload.weight_kg <= 0) {
            log('Enter a weight greater than zero.', 'error');
            return;
        }

        const destSelect = form.querySelector('[name="destination_district_id"]');
        const destName = destSelect.options[destSelect.selectedIndex]?.textContent || 'destination';

        await addToOutbox('parcel', payload, 'New parcel → ' + destName);
        form.reset();
        form.querySelector('[name="consent_receiver_sms"]').checked = true;
        await renderCounts();
        await renderOutbox();
        log('Parcel encrypted and saved to the outbox.', 'success');
        if (navigator.onLine) await sync();
    });

    $('#event-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        const val = (k) => {
            const v = fd.get(k);
            return typeof v === 'string' ? v.trim() : '';
        };

        const tracking = val('tracking_no').toUpperCase();
        const type = val('type');
        const occurredLocal = val('occurred_at');

        if (!tracking || !type || !occurredLocal) {
            log('Tracking number, event type and time are required.', 'error');
            return;
        }

        const payload = {
            client_event_id: uuid(),
            tracking_no: tracking,
            type,
            occurred_at: new Date(occurredLocal).toISOString(),
            district_id: val('district_id') ? Number(val('district_id')) : null,
            notes: val('notes') || null,
            latitude: state.lat !== null ? Number(state.lat) : null,
            longitude: state.lng !== null ? Number(state.lng) : null,
        };

        await addToOutbox('event', payload, `${EVENT_LABELS[type] || type} · ${tracking}`);
        form.reset();
        $('#event-occurred-at').value = localDatetime(new Date());
        state.lat = null;
        state.lng = null;
        $('#geo-status').textContent = 'Location not attached';
        await renderCounts();
        await renderOutbox();
        log('Event encrypted and saved to the outbox.', 'success');
        if (navigator.onLine) await sync();
    });

    const updateNet = () => {
        const pill = $('#net-status');
        if (navigator.onLine) {
            pill.textContent = 'Online';
            pill.className = 'rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-300';
        } else {
            pill.textContent = 'Offline';
            pill.className = 'rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-300';
        }
    };
    window.addEventListener('online', () => {
        updateNet();
        log('Back online — syncing queued items.', 'info');
        sync();
    });
    window.addEventListener('offline', updateNet);
    updateNet();

    const remembered = sessionStorage.getItem('dpcris.pass');
    if (remembered) {
        unlockVault(remembered)
            .then(showApp)
            .catch(() => sessionStorage.removeItem('dpcris.pass'));
    }
}
