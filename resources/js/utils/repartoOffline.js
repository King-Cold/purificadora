const DB_NAME = 'puritronic_reparto_offline';
const DB_VERSION = 1;
const SNAPSHOT_STORE = 'snapshots';
const OUTBOX_STORE = 'outbox';
const EVENT_NAME = 'puritronic:reparto-offline-updated';

const LS_SNAPSHOT_PREFIX = 'puritronic_offline_snapshot_v1_';
const LS_OUTBOX_PREFIX = 'puritronic_offline_outbox_v1_';

let inFlightSync = null;

function cloneJson(value) {
    return JSON.parse(JSON.stringify(value));
}

export function generateOperationUuid() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return 'op-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 11);
}

export function notifyOfflineStateUpdated(detail = {}) {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent(EVENT_NAME, { detail }));
    }
}

export function getOfflineUpdatedEventName() {
    return EVENT_NAME;
}

function hasIndexedDb() {
    return typeof window !== 'undefined' && 'indexedDB' in window;
}

function openOfflineDb() {
    return new Promise((resolve, reject) => {
        if (!hasIndexedDb()) {
            reject(new Error('IndexedDB unavailable'));
            return;
        }
        const request = window.indexedDB.open(DB_NAME, DB_VERSION);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(SNAPSHOT_STORE)) {
                db.createObjectStore(SNAPSHOT_STORE, { keyPath: 'driver_id' });
            }
            if (!db.objectStoreNames.contains(OUTBOX_STORE)) {
                const store = db.createObjectStore(OUTBOX_STORE, { keyPath: 'operation_uuid' });
                store.createIndex('by_driver', 'driver_id', { unique: false });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error || new Error('IndexedDB open failed'));
    });
}

function readLocalStorage(key, fallback = null) {
    try {
        const raw = window.localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

function writeLocalStorage(key, value) {
    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Ignorar errores de cuota en fallback
    }
}

export async function saveRepartoSnapshot(driverId, snapshot) {
    if (!driverId || !snapshot) return null;

    const record = {
        ...cloneJson(snapshot),
        driver_id: Number(driverId),
        saved_at_local: new Date().toISOString(),
    };

    try {
        const db = await openOfflineDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction(SNAPSHOT_STORE, 'readwrite');
            tx.objectStore(SNAPSHOT_STORE).put(record);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
        db.close();
    } catch {
        writeLocalStorage(`${LS_SNAPSHOT_PREFIX}${driverId}`, record);
    }

    return record;
}

export async function getRepartoSnapshot(driverId) {
    if (!driverId) return null;

    try {
        const db = await openOfflineDb();
        const record = await new Promise((resolve, reject) => {
            const tx = db.transaction(SNAPSHOT_STORE, 'readonly');
            const req = tx.objectStore(SNAPSHOT_STORE).get(Number(driverId));
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        });
        db.close();
        if (record) return record;
    } catch {
        // Caer a localStorage
    }

    return readLocalStorage(`${LS_SNAPSHOT_PREFIX}${driverId}`, null);
}

export async function getOutboxOperations(driverId) {
    if (!driverId) return [];
    const normalizedDriverId = Number(driverId);

    try {
        const db = await openOfflineDb();
        const rows = await new Promise((resolve, reject) => {
            const tx = db.transaction(OUTBOX_STORE, 'readonly');
            const index = tx.objectStore(OUTBOX_STORE).index('by_driver');
            const req = index.getAll(normalizedDriverId);
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
        db.close();
        return rows.sort((a, b) => String(a.created_at).localeCompare(String(b.created_at)));
    } catch {
        const list = readLocalStorage(`${LS_OUTBOX_PREFIX}${normalizedDriverId}`, []);
        return Array.isArray(list)
            ? list.sort((a, b) => String(a.created_at).localeCompare(String(b.created_at)))
            : [];
    }
}

export async function enqueueOutboxOperation({
    operation_uuid = generateOperationUuid(),
    driver_id,
    action_type,
    order_id,
    folio = '',
    customer_label = 'Cliente',
    payload = {},
}) {
    const record = {
        operation_uuid,
        driver_id: Number(driver_id),
        action_type,
        order_id: Number(order_id),
        folio: String(folio || ''),
        customer_label: String(customer_label || 'Cliente'),
        payload: cloneJson(payload),
        status: 'pending',
        error_message: null,
        created_at: new Date().toISOString(),
    };

    try {
        const db = await openOfflineDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction(OUTBOX_STORE, 'readwrite');
            tx.objectStore(OUTBOX_STORE).put(record);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
        db.close();
    } catch {
        const existing = readLocalStorage(`${LS_OUTBOX_PREFIX}${record.driver_id}`, []);
        const filtered = existing.filter((item) => item.operation_uuid !== record.operation_uuid);
        filtered.push(record);
        writeLocalStorage(`${LS_OUTBOX_PREFIX}${record.driver_id}`, filtered);
    }

    notifyOfflineStateUpdated({ driverId: record.driver_id });
    return record;
}

export async function updateOutboxOperation(driverId, operationUuid, patch) {
    const normalizedDriverId = Number(driverId);

    try {
        const db = await openOfflineDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction(OUTBOX_STORE, 'readwrite');
            const store = tx.objectStore(OUTBOX_STORE);
            const req = store.get(operationUuid);
            req.onsuccess = () => {
                if (req.result) {
                    store.put({ ...req.result, ...patch });
                }
            };
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
        db.close();
    } catch {
        const existing = readLocalStorage(`${LS_OUTBOX_PREFIX}${normalizedDriverId}`, []);
        const next = existing.map((item) =>
            item.operation_uuid === operationUuid ? { ...item, ...patch } : item
        );
        writeLocalStorage(`${LS_OUTBOX_PREFIX}${normalizedDriverId}`, next);
    }

    notifyOfflineStateUpdated({ driverId: normalizedDriverId });
}

export async function removeOutboxOperation(driverId, operationUuid) {
    const normalizedDriverId = Number(driverId);

    try {
        const db = await openOfflineDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction(OUTBOX_STORE, 'readwrite');
            tx.objectStore(OUTBOX_STORE).delete(operationUuid);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
        db.close();
    } catch {
        const existing = readLocalStorage(`${LS_OUTBOX_PREFIX}${normalizedDriverId}`, []);
        writeLocalStorage(
            `${LS_OUTBOX_PREFIX}${normalizedDriverId}`,
            existing.filter((item) => item.operation_uuid !== operationUuid)
        );
    }

    notifyOfflineStateUpdated({ driverId: normalizedDriverId });
}

function recalculateUnpaidSummary(item, remainingBottles, deliveredNow, paymentAction) {
    const prevAdvance = Number(item.advance_paid_bottles || 0);
    const usedAdvance = Math.min(deliveredNow, prevAdvance);
    const remainingAdvance = Math.max(0, prevAdvance - usedAdvance);
    const unpaid = Math.max(0, remainingBottles - remainingAdvance);
    const unitPrice = Number(item.unit_price || 15);

    item.advance_paid_bottles = remainingAdvance;
    item.unpaid_bottles = unpaid;
    item.unpaid_amount = Math.round(unpaid * unitPrice * 100) / 100;
    item.is_advance_paid = remainingBottles > 0 && unpaid === 0;
}

/**
 * Aplica en memoria las operaciones pendientes/sincronizando sobre la copia local más reciente
 * para que las listas de Por recoger y Por entregar reflejen inmediatamente las entregas offline.
 */
export function applyOutboxToSnapshot(snapshot, outboxOps = []) {
    if (!snapshot) {
        return {
            por_recoger: [],
            por_entregar: [],
            truck_state: {
                exchange_full_available: 0,
                exchange_empty_collected: 0,
                fixed_transporting_to_plant: 0,
            },
        };
    }

    const porRecoger = cloneJson(snapshot.por_recoger || []);
    const porEntregar = cloneJson(snapshot.por_entregar || []);
    const truckState = cloneJson(snapshot.truck_state || {
        exchange_full_available: 0,
        exchange_empty_collected: 0,
        fixed_transporting_to_plant: 0,
    });

    const activeOps = (outboxOps || []).filter(
        (op) => op.status === 'pending' || op.status === 'syncing'
    );

    for (const op of activeOps) {
        if (op.action_type === 'collect_fixed') {
            const idx = porRecoger.findIndex((item) => Number(item.id) === Number(op.order_id));
            if (idx !== -1) {
                const item = porRecoger[idx];
                const qty = Math.max(0, Number(op.payload?.quantity || 0));
                const current = Number(item.fixed_to_collect ?? item.fixed_quantity ?? 0);
                const remaining = Math.max(0, current - qty);
                if (remaining <= 0) {
                    porRecoger.splice(idx, 1);
                } else {
                    item.fixed_to_collect = remaining;
                    item.action_label = `Recoger ${remaining} fijos`;
                }
            }
        } else if (op.action_type === 'deliver_fixed') {
            const idx = porEntregar.findIndex((item) => Number(item.id) === Number(op.order_id));
            if (idx !== -1) {
                const item = porEntregar[idx];
                const qty = Math.max(0, Number(op.payload?.quantity_delivered || 0));
                const currentInTruck = Number(item.fixed_in_truck || item.fixed_to_deliver || 0);
                const remaining = Math.max(0, currentInTruck - qty);
                if (remaining <= 0) {
                    porEntregar.splice(idx, 1);
                } else {
                    item.fixed_in_truck = remaining;
                    item.fixed_to_deliver = Math.max(0, Number(item.fixed_to_deliver || remaining) - qty);
                    item.action_label = `Entregar ${remaining} fijos`;
                    recalculateUnpaidSummary(item, remaining, qty, op.payload?.payment_action);
                }
            }
        } else if (op.action_type === 'deliver_exchange') {
            const idx = porEntregar.findIndex((item) => Number(item.id) === Number(op.order_id));
            const qty = Math.max(0, Number(op.payload?.quantity_delivered || 0));
            truckState.exchange_full_available = Math.max(0, Number(truckState.exchange_full_available || 0) - qty);
            truckState.exchange_empty_collected = Number(truckState.exchange_empty_collected || 0) + qty;

            if (idx !== -1) {
                const item = porEntregar[idx];
                const currentPending = Number(item.exchange_pending ?? item.exchange_quantity ?? 0);
                const remaining = Math.max(0, currentPending - qty);
                if (remaining <= 0) {
                    porEntregar.splice(idx, 1);
                } else {
                    item.exchange_pending = remaining;
                    item.action_label = `Entregar ${remaining} de cambio`;
                    recalculateUnpaidSummary(item, remaining, qty, op.payload?.payment_action);
                }
            }
        }
    }

    return {
        por_recoger: porRecoger,
        por_entregar: porEntregar,
        truck_state: truckState,
    };
}

function isAuthExpiredResponse(errorOrResponse) {
    const status = errorOrResponse?.response?.status ?? errorOrResponse?.status;
    if (status === 401 || status === 419) return true;
    const responseUrl = errorOrResponse?.request?.responseURL || errorOrResponse?.response?.request?.responseURL || '';
    if (typeof responseUrl === 'string' && responseUrl.includes('/login')) return true;
    return false;
}

function updateCsrfTokenFromResponse(csrfToken) {
    if (!csrfToken || typeof window === 'undefined') return;
    if (window.axios?.defaults?.headers?.common) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
    }
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
        meta.setAttribute('content', csrfToken);
    }
}

/**
 * Envía en orden FIFO todas las operaciones pendientes del repartidor cuando vuelve internet.
 * Mantiene exclusión mutua para no duplicar envíos concurrentes.
 */
export async function syncPendingOperations(driverId) {
    if (!driverId || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        return {
            syncedCount: 0,
            conflictCount: 0,
            authExpired: false,
            networkError: false,
            offlineSnapshot: null,
        };
    }

    if (inFlightSync) {
        return inFlightSync;
    }

    inFlightSync = (async () => {
        const normalizedDriverId = Number(driverId);
        const initialOps = await getOutboxOperations(normalizedDriverId);
        const initialPending = initialOps.filter((op) => op.status === 'pending' || op.status === 'syncing');

        if (initialPending.length === 0) {
            return {
                syncedCount: 0,
                conflictCount: initialOps.filter((op) => op.status === 'conflict').length,
                authExpired: false,
                networkError: false,
                offlineSnapshot: null,
            };
        }

        if (typeof window === 'undefined' || !window.axios || typeof route !== 'function') {
            return {
                syncedCount: 0,
                conflictCount: 0,
                authExpired: false,
                networkError: true,
                offlineSnapshot: null,
            };
        }

        let totalSynced = 0;
        let freshSnapshot = null;

        try {
            const stateRes = await window.axios.get(route('repartidor.reparto.sync-state'), {
                headers: { Accept: 'application/json' },
            });

            if (isAuthExpiredResponse(stateRes) || typeof stateRes.data === 'string') {
                return {
                    syncedCount: 0,
                    conflictCount: 0,
                    authExpired: true,
                    networkError: false,
                    offlineSnapshot: null,
                };
            }

            if (stateRes.data?.csrf_token) {
                updateCsrfTokenFromResponse(stateRes.data.csrf_token);
            }

            while (typeof navigator === 'undefined' || navigator.onLine !== false) {
                const allOps = await getOutboxOperations(normalizedDriverId);
                const pendingOps = allOps.filter((op) => op.status === 'pending' || op.status === 'syncing');

                if (pendingOps.length === 0) {
                    break;
                }

                const batchOps = pendingOps.slice(0, 50);

                for (const op of batchOps) {
                    await updateOutboxOperation(normalizedDriverId, op.operation_uuid, { status: 'syncing' });
                }

                const batchPayload = batchOps.map((op) => ({
                    operation_uuid: op.operation_uuid,
                    action_type: op.action_type,
                    order_id: op.order_id,
                    payload: op.payload,
                }));

                let syncRes;
                try {
                    syncRes = await window.axios.post(
                        route('repartidor.reparto.offline-sync'),
                        { operations: batchPayload },
                        { headers: { Accept: 'application/json' } }
                    );
                } catch (batchErr) {
                    for (const op of batchOps) {
                        await updateOutboxOperation(normalizedDriverId, op.operation_uuid, { status: 'pending' });
                    }
                    throw batchErr;
                }

                if (isAuthExpiredResponse(syncRes) || typeof syncRes.data === 'string') {
                    for (const op of batchOps) {
                        await updateOutboxOperation(normalizedDriverId, op.operation_uuid, { status: 'pending' });
                    }
                    return {
                        syncedCount: totalSynced,
                        conflictCount: 0,
                        authExpired: true,
                        networkError: false,
                        offlineSnapshot: freshSnapshot,
                    };
                }

                const results = Array.isArray(syncRes.data?.results) ? syncRes.data.results : [];
                for (const res of results) {
                    if (res.status === 'synced') {
                        totalSynced++;
                        await removeOutboxOperation(normalizedDriverId, res.operation_uuid);
                    } else {
                        await updateOutboxOperation(normalizedDriverId, res.operation_uuid, {
                            status: 'conflict',
                            error_message: res.error_message || 'No se pudo aplicar esta operación.',
                        });
                    }
                }

                if (syncRes.data?.offlineSnapshot) {
                    freshSnapshot = syncRes.data.offlineSnapshot;
                    await saveRepartoSnapshot(normalizedDriverId, freshSnapshot);
                }
            }

            const remainingAll = await getOutboxOperations(normalizedDriverId);
            const totalConflicts = remainingAll.filter((op) => op.status === 'conflict').length;

            return {
                syncedCount: totalSynced,
                conflictCount: totalConflicts,
                authExpired: false,
                networkError: false,
                offlineSnapshot: freshSnapshot,
            };
        } catch (err) {
            const currentOps = await getOutboxOperations(normalizedDriverId);
            for (const op of currentOps) {
                if (op.status === 'syncing') {
                    await updateOutboxOperation(normalizedDriverId, op.operation_uuid, { status: 'pending' });
                }
            }

            if (isAuthExpiredResponse(err)) {
                return {
                    syncedCount: totalSynced,
                    conflictCount: 0,
                    authExpired: true,
                    networkError: false,
                    offlineSnapshot: freshSnapshot,
                };
            }

            return {
                syncedCount: totalSynced,
                conflictCount: 0,
                authExpired: false,
                networkError: true,
                offlineSnapshot: freshSnapshot,
            };
        }
    })().finally(() => {
        inFlightSync = null;
    });

    return inFlightSync;
}
