(function () {
    'use strict';

    var DB_NAME = 'alami-pwa';
    var DB_VERSION = 3;
    var STORE_NAME = 'requests';
    var REQUEST_TIMEOUT = 15000;
    var databasePromise = null;
    var synchronizing = false;

    function currentUserScope() {
        var element = document.querySelector('meta[name="offline-user-scope"]');

        return element ? element.getAttribute('content') : null;
    }

    function openDatabase() {
        if (databasePromise) {
            return databasePromise;
        }

        if (!window.indexedDB) {
            return Promise.reject(new Error('Browser tidak mendukung penyimpanan offline.'));
        }

        databasePromise = new Promise(function (resolve, reject) {
            var request = window.indexedDB.open(DB_NAME, DB_VERSION);

            request.onupgradeneeded = function () {
                var database = request.result;

                if (!database.objectStoreNames.contains(STORE_NAME)) {
                    database.createObjectStore(STORE_NAME, { keyPath: 'id' });
                }
            };

            request.onsuccess = function () {
                resolve(request.result);
            };

            request.onerror = function () {
                reject(request.error || new Error('Gagal membuka penyimpanan offline.'));
            };
        });

        return databasePromise;
    }

    function transaction(mode, callback) {
        return openDatabase().then(function (database) {
            return new Promise(function (resolve, reject) {
                var tx = database.transaction(STORE_NAME, mode);
                var store = tx.objectStore(STORE_NAME);
                var result;

                try {
                    result = callback(store);
                } catch (error) {
                    reject(error);
                    return;
                }

                tx.oncomplete = function () {
                    resolve(result);
                };
                tx.onerror = function () {
                    reject(tx.error || new Error('Gagal menyimpan antrean offline.'));
                };
                tx.onabort = function () {
                    reject(tx.error || new Error('Penyimpanan offline dibatalkan.'));
                };
            });
        });
    }

    function allRequests() {
        return transaction('readonly', function (store) {
            var request = store.getAll();
            return new Promise(function (resolve, reject) {
                request.onsuccess = function () {
                    resolve(request.result || []);
                };
                request.onerror = function () {
                    reject(request.error || new Error('Gagal membaca antrean offline.'));
                };
            });
        });
    }

    function currentUserRequests(items) {
        var scope = currentUserScope();

        // Requests created by this version are always scoped.  Do not replay
        // an unscoped request under a different account after logout/login.
        return (items || []).filter(function (item) {
            return scope && item.userScope === scope;
        });
    }

    function putRequest(item) {
        return transaction('readwrite', function (store) {
            store.put(item);
        });
    }

    function deleteRequest(id) {
        return transaction('readwrite', function (store) {
            store.delete(id);
        });
    }

    function makeId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'offline-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    }

    function notify(icon, title) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
            return;
        }

        window.alert(title);
    }

    function updateIndicator() {
        var indicator = document.getElementById('offline-sync-indicator');
        var label = document.getElementById('offline-sync-label');
        var button = document.getElementById('offline-sync-button');
        var discardButton = document.getElementById('offline-discard-button');

        return allRequests().then(function (items) {
            items = currentUserRequests(items);
            var pending = items.filter(function (item) {
                return item.status === 'pending' || item.status === 'syncing';
            }).length;
            var failed = items.filter(function (item) { return item.status === 'failed'; }).length;
            var offline = !navigator.onLine;

            if (label) {
                if (offline) {
                    label.textContent = pending || failed
                        ? 'Offline · ' + (pending + failed) + ' data menunggu sinkronisasi'
                        : 'Offline';
                } else if (pending || failed) {
                    label.textContent = pending
                        ? pending + ' data menunggu sinkronisasi'
                        : failed + ' data gagal disinkronkan';
                } else {
                    label.textContent = 'Online';
                }
            }

            if (button) {
                button.style.display = pending || failed ? '' : 'none';
                button.disabled = offline;
            }

            if (discardButton) {
                discardButton.style.display = failed ? '' : 'none';
                discardButton.disabled = false;
            }

            var queueButton = document.getElementById('offline-queue-button');
            if (queueButton) {
                queueButton.style.display = pending || failed ? '' : 'none';
            }

            if (indicator) {
                indicator.style.display = offline || pending || failed ? '' : 'none';
                indicator.className = failed
                    ? 'alert alert-danger'
                    : (offline || pending ? 'alert alert-warning' : 'alert alert-info');
            }

            return { pending: pending, failed: failed };
        }).catch(function () {
            if (label) {
                label.textContent = !navigator.onLine ? 'Offline' : 'Sinkronisasi belum tersedia';
            }

            if (indicator) {
                indicator.style.display = !navigator.onLine ? '' : 'none';
            }

            return { pending: 0, failed: 0 };
        });
    }

    function isMultipartItem(item) {
        return item && item.bodyType === 'form-data' && Array.isArray(item.body);
    }

    function multipartBody(item) {
        var formData = new FormData();

        (item.body || []).forEach(function (entry) {
            if (!entry || !entry.key) {
                return;
            }

            if (entry.file) {
                formData.append(entry.key, entry.value, entry.filename || 'upload');
            } else {
                formData.append(entry.key, String(entry.value ?? ''));
            }
        });

        return formData;
    }

    function serializeForm(form, id) {
        var formData = new FormData(form);
        var params = new URLSearchParams();
        var entries = [];
        var hasFile = false;

        formData.forEach(function (value, key) {
            if (typeof value === 'string') {
                params.append(key, value);
                entries.push({ key: key, value: value, file: false });
                return;
            }

            if (value && typeof value.name === 'string' && value.name !== '') {
                hasFile = true;
                entries.push({
                    key: key,
                    value: value,
                    filename: value.name,
                    file: true
                });
            }
        });

        if (hasFile) {
            entries.push({ key: 'offline_client_id', value: id, file: false });

            return {
                body: entries,
                bodyType: 'form-data',
                contentType: null
            };
        }

        params.set('offline_client_id', id);

        return {
            body: params.toString(),
            bodyType: 'url-encoded',
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8'
        };
    }

    function pathOf(url) {
        try {
            return new URL(url, window.location.href).pathname;
        } catch (error) {
            return '';
        }
    }

    function isExcludedPath(url) {
        var path = pathOf(url);

        return !path
            || /(^|\/)(laporan|export|pdf|download|import)(\/|$)/i.test(path)
            || /^\/offline\/csrf-token$/.test(path)
            || /^\/(logout|login|register|password|email|verification)(\/|$)/i.test(path)
            // Approval tetap online.
            || /^\/refund\/[^/]+\/(approve|reject)$/.test(path)
            || /^\/pembelian\/[^/]+\/(publish|destroy|owner-approve)$/.test(path)
            || /^\/request-orders\/[^/]+\/verify$/.test(path);
    }

    function isUnsafeMethod(method) {
        return ['POST', 'PUT', 'PATCH', 'DELETE'].indexOf(String(method || 'POST').toUpperCase()) !== -1;
    }

    function isQueueableForm(form) {
        return isUnsafeMethod(form.method || 'POST')
            && !form.hasAttribute('data-offline-skip')
            && !isExcludedPath(form.action);
    }

    function replaceCsrfToken(item, token) {
        if (!item.body || !item.contentType) {
            if (isMultipartItem(item)) {
                item.body = item.body.filter(function (entry) {
                    return entry.key !== '_token';
                });
                item.body.push({ key: '_token', value: token, file: false });
            }

            return;
        }

        if (item.contentType.indexOf('application/json') !== -1) {
            var json = JSON.parse(item.body);
            json._token = token;
            item.body = JSON.stringify(json);
            return;
        }

        var params = new URLSearchParams(item.body);
        params.set('_token', token);
        item.body = params.toString();
    }

    function refreshCsrfToken(item) {
        if (!isUnsafeMethod(item.method)) {
            return Promise.resolve(item);
        }

        return fetch('/offline/csrf-token?refresh=' + Date.now(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            return response.text().then(function (text) {
                var payload = null;

                try {
                    payload = text ? JSON.parse(text) : null;
                } catch (error) {
                    payload = null;
                }

                if (!response.ok || !payload || !payload.token) {
                    var tokenError = new Error('Sesi login tidak tersedia. Login kembali untuk menyinkronkan data.');
                    tokenError.status = response.status || 401;
                    tokenError.payload = payload;
                    throw tokenError;
                }

                item.csrfToken = payload.token;
                replaceCsrfToken(item, payload.token);

                return item;
            });
        });
    }

    function requestJson(item) {
        var controller = window.AbortController ? new AbortController() : null;
        var timeout = controller
            ? window.setTimeout(function () { controller.abort(); }, REQUEST_TIMEOUT)
            : null;
        var headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (item.contentType) {
            headers['Content-Type'] = item.contentType;
        }
        return refreshCsrfToken(item).then(function () {
            if (item.csrfToken) {
                headers['X-CSRF-TOKEN'] = item.csrfToken;
            }

            return fetch(item.url, {
                method: item.method,
                headers: headers,
                credentials: 'same-origin',
                redirect: 'follow',
                body: isMultipartItem(item) ? multipartBody(item) : item.body,
                signal: controller ? controller.signal : undefined
            });
        }).then(function (response) {
            return response.text().then(function (text) {
                var payload = null;

                try {
                    payload = text ? JSON.parse(text) : null;
                } catch (error) {
                    payload = null;
                }

                if (!response.ok) {
                    var serverError = new Error(payload && payload.message
                        ? payload.message
                        : 'Server menolak data offline.');
                    serverError.status = response.status;
                    serverError.payload = payload;
                    throw serverError;
                }

                if (payload && typeof payload === 'object') {
                    if (payload.success === false) {
                        var rejectedPayload = new Error(payload.message || 'Server menolak perubahan data.');
                        rejectedPayload.status = response.status;
                        rejectedPayload.payload = payload;
                        throw rejectedPayload;
                    }

                    if (item.allowNonJson || payload.success === true) {
                        payload.success = payload.success === undefined ? true : payload.success;
                        return payload;
                    }
                }

                if (item.allowNonJson) {
                    var responseType = response.headers.get('Content-Type') || '';
                    if (responseType.indexOf('text/html') !== -1) {
                        var htmlResponse = new Error('Sesi login mungkin sudah berakhir. Muat ulang halaman.');
                        htmlResponse.status = response.status === 200 ? 401 : response.status;
                        htmlResponse.payload = payload;
                        throw htmlResponse;
                    }

                    return {
                        success: true,
                        redirect: response.redirected ? response.url : null
                    };
                }

                var invalidResponse = new Error('Respons server tidak valid.');
                invalidResponse.status = response.status;
                invalidResponse.payload = payload;
                throw invalidResponse;
            });
        }).finally(function () {
            if (timeout) {
                window.clearTimeout(timeout);
            }
        });
    }

    function firstServerError(error) {
        var payload = error && error.payload;

        if (payload && payload.errors) {
            var fields = Object.keys(payload.errors);
            if (fields.length && payload.errors[fields[0]] && payload.errors[fields[0]][0]) {
                return payload.errors[fields[0]][0];
            }
        }

        return error && error.message ? error.message : 'Gagal menyimpan data.';
    }

    function validateOfflineForm(form) {
        if (form.id !== 'warehouse-sale-form') {
            return;
        }

        var buyerType = form.querySelector('[name="buyer_type"]');
        var isBranchSale = form.getAttribute('data-branch-sale') === 'true'
            || (buyerType && buyerType.type === 'hidden' && buyerType.value === 'toko' && !form.querySelector('#toko_id'));

        if (!isBranchSale) {
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                if (typeof form.reportValidity === 'function') {
                    form.reportValidity();
                }

                throw new Error('Lengkapi data penjualan terlebih dahulu.');
            }

            return;
        }

        var outletTarget = form.querySelector('[name="outlet_target_id"]');

        if (buyerType && buyerType.value === 'toko' && (!outletTarget || !outletTarget.value)) {
            if (outletTarget) {
                outletTarget.disabled = false;
                outletTarget.setCustomValidity('Customer/Toko wajib dipilih.');

                var buyerContainer = outletTarget.closest('.buyer-select');
                if (buyerContainer) {
                    buyerContainer.style.display = '';
                }
            }

            if (typeof form.reportValidity === 'function') {
                form.reportValidity();
            }

            throw new Error('Customer/Toko wajib dipilih.');
        }

        if (outletTarget) {
            outletTarget.setCustomValidity('');
        }

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            if (typeof form.reportValidity === 'function') {
                form.reportValidity();
            }

            throw new Error('Lengkapi data penjualan terlebih dahulu.');
        }
    }

    function setFormBusy(form, busy) {
        Array.prototype.forEach.call(form.querySelectorAll('[type="submit"]'), function (button) {
            button.disabled = busy;
        });
    }

    function normaliseFormValues(form) {
        Array.prototype.forEach.call(form.querySelectorAll('.rupiah-input'), function (input) {
            input.value = String(input.value || '').replace(/[^\d]/g, '');
        });
    }

    function csrfToken() {
        var element = document.querySelector('meta[name="csrf-token"]');

        return element ? element.getAttribute('content') : null;
    }

    function buildFormRequest(form) {
        var id = makeId();
        var serialized = serializeForm(form, id);

        return {
            id: id,
            url: form.action,
            method: (form.method || 'POST').toUpperCase(),
            body: serialized.body,
            bodyType: serialized.bodyType,
            contentType: serialized.contentType,
            csrfToken: csrfToken(),
            allowNonJson: !form.hasAttribute('data-offline-queue'),
            title: form.getAttribute('data-offline-title') || 'Perubahan data',
            redirect: form.getAttribute('data-offline-redirect') || null,
            userScope: currentUserScope(),
            createdAt: Date.now(),
            attempts: 0,
            status: 'pending',
            lastError: null
        };
    }

    function serialiseAjaxData(data, contentType, id) {
        if (data instanceof FormData) {
            var entries = [];
            var hasFile = false;

            data.forEach(function (value, key) {
                if (typeof value === 'string') {
                    entries.push({ key: key, value: value, file: false });
                    return;
                }

                if (value && typeof value.name === 'string' && value.name !== '') {
                    hasFile = true;
                    entries.push({ key: key, value: value, filename: value.name, file: true });
                }
            });

            if (hasFile) {
                entries.push({ key: 'offline_client_id', value: id, file: false });

                return {
                    body: entries,
                    bodyType: 'form-data',
                    contentType: null
                };
            }

            var formData = new URLSearchParams();
            entries.forEach(function (entry) { formData.append(entry.key, entry.value); });
            formData.set('offline_client_id', id);

            return {
                body: formData.toString(),
                bodyType: 'url-encoded',
                contentType: contentType || 'application/x-www-form-urlencoded; charset=UTF-8'
            };
        }

        if (contentType && contentType.indexOf('application/json') !== -1) {
            var json = typeof data === 'string' && data !== '' ? JSON.parse(data) : (data || {});
            json.offline_client_id = id;
            return {
                body: JSON.stringify(json),
                bodyType: 'json',
                contentType: contentType
            };
        }

        var encoded = typeof data === 'string'
            ? data
            : (window.jQuery && typeof window.jQuery.param === 'function' ? window.jQuery.param(data || {}) : '');
        var params = new URLSearchParams(encoded);
        params.set('offline_client_id', id);

        return {
            body: params.toString(),
            bodyType: 'url-encoded',
            contentType: contentType || 'application/x-www-form-urlencoded; charset=UTF-8'
        };
    }

    function buildAjaxRequest(options) {
        var id = makeId();
        var contentType = typeof options.contentType === 'string' ? options.contentType : '';
        var serialized = serialiseAjaxData(options.data, contentType, id);

        return {
            id: id,
            url: new URL(options.url, window.location.href).href,
            method: String(options.method || options.type || 'GET').toUpperCase(),
            body: serialized.body,
            bodyType: serialized.bodyType,
            contentType: serialized.contentType,
            csrfToken: options.headers && (options.headers['X-CSRF-TOKEN'] || options.headers['x-csrf-token'])
                || csrfToken(),
            allowNonJson: true,
            title: options.offlineTitle || 'Perubahan data',
            redirect: options.offlineRedirect || null,
            userScope: currentUserScope(),
            createdAt: Date.now(),
            attempts: 0,
            status: 'pending',
            lastError: null
        };
    }

    function queueItem(item, message) {
        return putRequest(item).then(function () {
            return registerBackgroundSync();
        }).then(function () {
            notify('warning', message || 'Koneksi terputus. Data disimpan di perangkat dan akan dikirim saat online.');
            window.dispatchEvent(new CustomEvent('alami-offline-queue-changed'));
            updateIndicator();
            return item;
        });
    }

    function registerBackgroundSync() {
        if (!navigator.serviceWorker) {
            return Promise.resolve();
        }

        return navigator.serviceWorker.ready.then(function (registration) {
            if (!registration.sync || typeof registration.sync.register !== 'function') {
                return;
            }

            return registration.sync.register('alami-offline-sync').catch(function () {
                // The online event/page-load synchronizer remains the fallback
                // for browsers without Background Sync support.
            });
        }).catch(function () {
            // Service worker registration is optional for the form queue.
        });
    }

    function showServerError(error) {
        var message = firstServerError(error);

        if (error && error.status === 419) {
            message = 'Sesi login sudah berubah. Muat ulang halaman dan login kembali sebelum mengirim data.';
        } else if (error && error.status === 403) {
            message = 'Anda tidak memiliki akses untuk menyimpan data ini.';
        }

        notify('error', message);
    }

    function handleFormSubmit(form) {
        if (form.dataset.offlineSubmitting === 'true') {
            return;
        }

        form.dataset.offlineSubmitting = 'true';
        setFormBusy(form, true);
        normaliseFormValues(form);

        var item;

        try {
            validateOfflineForm(form);
            item = buildFormRequest(form);
        } catch (error) {
            delete form.dataset.offlineSubmitting;
            setFormBusy(form, false);
            showServerError(error);
            return;
        }

        var submission = navigator.onLine
            ? requestJson(item)
            : Promise.reject(new Error('offline'));

        submission.then(function (payload) {
            notify('success', payload.created === false
                ? 'Data ini sudah pernah tersimpan.'
                : 'Data berhasil disimpan.');

            if (payload.redirect) {
                window.location.assign(payload.redirect);
            }
        }).catch(function (error) {
            if (!error.status) {
                queueItem(item).then(function () {
                    if (item.redirect) {
                        window.location.assign(item.redirect);
                    }
                }).catch(showServerError);
                return;
            }

            showServerError(error);
        }).finally(function () {
            delete form.dataset.offlineSubmitting;
            setFormBusy(form, false);
        });
    }

    function syncQueue() {
        if (synchronizing || !navigator.onLine) {
            return Promise.resolve();
        }

        synchronizing = true;

        return allRequests().then(function (items) {
            items = currentUserRequests(items);
            return items.filter(function (item) {
                return item.status === 'pending' || item.status === 'syncing';
            }).sort(function (a, b) {
                return a.createdAt - b.createdAt;
            });
        }).then(function (items) {
            return items.reduce(function (chain, item) {
                return chain.then(function (shouldContinue) {
                    if (!shouldContinue || !navigator.onLine) {
                        return false;
                    }

                    item.status = 'syncing';
                    item.attempts = (item.attempts || 0) + 1;

                    return putRequest(item).then(function () {
                        return requestJson(item);
                    }).then(function () {
                        return deleteRequest(item.id).then(function () {
                            notify('success', item.title + ' berhasil disinkronkan.');
                            window.dispatchEvent(new CustomEvent('alami-offline-queue-changed'));
                            return true;
                        });
                    }).catch(function (error) {
                        item.lastError = firstServerError(error);

                        // Tidak ada koneksi, sesi habis (401/419), atau server error
                        // (5xx/408/429): data tetap antre dan pengiriman dihentikan
                        // supaya urutan data terjaga. Hanya penolakan server (mis.
                        // validasi, stok kurang) yang ditandai gagal.
                        if (isRetryableError(error)) {
                            item.status = 'pending';

                            if (error.status === 401 || error.status === 419) {
                                item.lastError = 'Sesi login berakhir. Login kembali agar data tersinkron.';
                                notify('warning', item.lastError);
                            }

                            return putRequest(item).then(function () { return false; });
                        }

                        item.status = 'failed';
                        return putRequest(item).then(function () {
                            notify('error', item.title + ': ' + item.lastError);
                            return true;
                        });
                    });
                });
            }, Promise.resolve(true));
        }).finally(function () {
            synchronizing = false;
            updateIndicator();
        });
    }

    function isRetryableError(error) {
        var status = error && error.status;

        return !status || status === 401 || status === 408 || status === 419 || status === 429 || status >= 500;
    }

    function retryFailed() {
        return allRequests().then(function (items) {
            items = currentUserRequests(items);
            return Promise.all(items.filter(function (item) {
                return item.status === 'failed';
            }).map(function (item) {
                item.status = 'pending';
                item.lastError = null;
                return putRequest(item);
            }));
        }).then(function () {
            return registerBackgroundSync().then(syncQueue);
        });
    }

    function discardFailed() {
        return allRequests().then(function (items) {
            items = currentUserRequests(items);

            return Promise.all(items.filter(function (item) {
                return item.status === 'failed';
            }).map(function (item) {
                return deleteRequest(item.id);
            }));
        }).then(updateIndicator);
    }

    function enqueueForm(form, title) {
        normaliseFormValues(form);
        validateOfflineForm(form);

        var item = buildFormRequest(form);
        if (title) {
            item.title = title;
        }

        return queueItem(item);
    }

    function installAjaxBridge() {
        if (!window.jQuery || !window.jQuery.ajax || window.jQuery.ajax.__alamiOfflineBridge) {
            return;
        }

        var $ = window.jQuery;
        var originalAjax = $.ajax;

        function offlineAjax(options) {
            var requestOptions = typeof options === 'string' ? { url: options } : (options || {});
            var method = String(requestOptions.method || requestOptions.type || 'GET').toUpperCase();

            if (!isUnsafeMethod(method) || isExcludedPath(requestOptions.url)) {
                return originalAjax.apply(this, arguments);
            }

            var item;
            try {
                item = buildAjaxRequest(requestOptions);
            } catch (error) {
                showServerError(error);
                return originalAjax.apply(this, arguments);
            }

            var deferred = $.Deferred();
            var promise = deferred.promise();

            function success(payload, state) {
                if (typeof requestOptions.success === 'function') {
                    requestOptions.success.call(requestOptions.context || requestOptions, payload, state, promise);
                }
                deferred.resolve(payload, state, promise);
                if (typeof requestOptions.complete === 'function') {
                    requestOptions.complete.call(requestOptions.context || requestOptions, promise, state);
                }
            }

            function failure(error) {
                var xhr = {
                    status: error && error.status ? error.status : 0,
                    responseJSON: error && error.payload ? error.payload : null,
                    responseText: error && error.payload ? JSON.stringify(error.payload) : ''
                };
                var state = error && error.status ? 'error' : 'offline';

                if (typeof requestOptions.error === 'function') {
                    requestOptions.error.call(requestOptions.context || requestOptions, xhr, state, error);
                }
                deferred.reject(xhr, state, error);
                if (typeof requestOptions.complete === 'function') {
                    requestOptions.complete.call(requestOptions.context || requestOptions, xhr, state);
                }
            }

            var request = navigator.onLine
                ? requestJson(item).catch(function (error) {
                    if (error && error.status) {
                        throw error;
                    }

                    return queueItem(item).then(function () {
                        return { success: true, queued: true };
                    });
                })
                : queueItem(item).then(function () {
                    return { success: true, queued: true };
                });

            request.then(function (payload) {
                success(payload, payload.queued ? 'queued' : 'success');
            }).catch(failure);

            return promise;
        }

        offlineAjax.__alamiOfflineBridge = true;
        $.ajax = offlineAjax;
    }

    function clearRuntimeCaches() {
        var scope = currentUserScope();
        var cacheName = scope ? 'alami-admin-pwa-user-v3-' + scope : null;

        if (navigator.serviceWorker && navigator.serviceWorker.controller && cacheName) {
            navigator.serviceWorker.controller.postMessage({
                type: 'clear-user-cache',
                cacheName: cacheName
            });
        }

        if (window.caches) {
            window.caches.keys().then(function (cacheNames) {
                cacheNames.filter(function (name) {
                    return name.indexOf('alami-admin-pwa-user-') === 0;
                }).forEach(function (name) {
                    window.caches.delete(name);
                });
            });
        }

        document.cookie = 'alami_pwa_user=; Max-Age=0; path=/; SameSite=Lax';

        // Setelah login berikutnya halaman harus disimpan ulang.
        try {
            if (scope) { window.localStorage.removeItem('alami-offline-warm-' + scope); }
        } catch (error) { /* abaikan */ }
    }

    // ------------------------------------------------------------------
    // Daftar antrean: lihat, perbaiki, coba lagi, atau hapus satu per satu.
    // ------------------------------------------------------------------
    var HIDDEN_FIELDS = ['_token', '_method', 'offline_client_id'];

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function statusLabel(item) {
        if (item.status === 'failed') { return '<span class="label label-danger">Gagal</span>'; }
        if (item.status === 'syncing') { return '<span class="label label-info">Mengirim</span>'; }

        return '<span class="label label-warning">Menunggu</span>';
    }

    function formatTime(timestamp) {
        try {
            return new Date(timestamp).toLocaleString('id-ID');
        } catch (error) {
            return '';
        }
    }

    // Ubah isi antrean menjadi daftar field yang bisa diedit (file tidak bisa diedit).
    function editableFields(item) {
        var fields = [];

        if (isMultipartItem(item)) {
            item.body.forEach(function (entry, index) {
                if (entry && !entry.file && HIDDEN_FIELDS.indexOf(entry.key) === -1) {
                    fields.push({ key: entry.key, value: entry.value, index: index });
                }
            });
        } else if (item.bodyType === 'json') {
            try {
                var json = JSON.parse(item.body);
                Object.keys(json).forEach(function (key) {
                    if (HIDDEN_FIELDS.indexOf(key) === -1 && (json[key] === null || typeof json[key] !== 'object')) {
                        fields.push({ key: key, value: json[key] });
                    }
                });
            } catch (error) { /* tidak bisa diedit */ }
        } else if (typeof item.body === 'string') {
            var seen = {};
            new URLSearchParams(item.body).forEach(function (value, key) {
                if (HIDDEN_FIELDS.indexOf(key) === -1) {
                    seen[key] = (seen[key] || 0) + 1;
                    fields.push({ key: key, value: value, occurrence: seen[key] });
                }
            });
        }

        return fields;
    }

    function applyEdits(item, values) {
        if (isMultipartItem(item)) {
            values.forEach(function (change) {
                item.body[change.field.index].value = change.value;
            });
        } else if (item.bodyType === 'json') {
            var json = JSON.parse(item.body);
            values.forEach(function (change) { json[change.field.key] = change.value; });
            item.body = JSON.stringify(json);
        } else {
            var source = new URLSearchParams(item.body);
            var counts = {};
            var result = new URLSearchParams();
            var byKey = {};
            values.forEach(function (change) {
                byKey[change.field.key + '#' + change.field.occurrence] = change.value;
            });
            source.forEach(function (value, key) {
                counts[key] = (counts[key] || 0) + 1;
                var token = key + '#' + counts[key];
                result.append(key, Object.prototype.hasOwnProperty.call(byKey, token) ? byKey[token] : value);
            });
            item.body = result.toString();
        }

        item.status = 'pending';
        item.lastError = null;
    }

    function closeQueueModal() {
        var modal = document.getElementById('offline-queue-modal');
        if (modal && modal.parentNode) {
            modal.parentNode.removeChild(modal);
        }
    }

    function openQueueModal(editId) {
        closeQueueModal();

        return allRequests().then(function (items) {
            items = currentUserRequests(items).sort(function (a, b) { return a.createdAt - b.createdAt; });

            var modal = document.createElement('div');
            modal.id = 'offline-queue-modal';
            modal.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.45);overflow:auto;padding:16px;';

            var html = '<div style="background:#fff;max-width:760px;margin:20px auto;border-radius:4px;padding:16px;box-shadow:0 4px 18px rgba(0,0,0,.3);">'
                + '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">'
                + '<h4 style="margin:0;">Data offline</h4>'
                + '<button type="button" class="btn btn-default btn-sm" data-oq="close">Tutup</button></div>';

            if (!items.length) {
                html += '<p class="text-muted">Tidak ada data yang menunggu.</p>';
            }

            items.forEach(function (item) {
                html += '<div style="border:1px solid #ddd;border-radius:3px;padding:10px;margin-bottom:8px;">'
                    + '<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">'
                    + '<strong>' + escapeHtml(item.title || 'Perubahan data') + '</strong>' + statusLabel(item) + '</div>'
                    + '<div class="text-muted" style="font-size:12px;">' + escapeHtml(formatTime(item.createdAt))
                    + ' · ' + escapeHtml(item.method) + ' ' + escapeHtml(pathOf(item.url))
                    + (item.attempts ? ' · percobaan ' + item.attempts : '') + '</div>';

                if (item.lastError) {
                    html += '<div class="text-danger" style="margin-top:4px;">' + escapeHtml(item.lastError) + '</div>';
                }

                if (editId === item.id) {
                    var fields = editableFields(item);
                    html += '<div data-oq-form="' + escapeHtml(item.id) + '" style="margin-top:8px;max-height:260px;overflow:auto;">';
                    if (!fields.length) {
                        html += '<p class="text-muted">Data ini tidak bisa diedit. Hapus lalu input ulang.</p>';
                    }
                    fields.forEach(function (field, index) {
                        html += '<div class="form-group" style="margin-bottom:6px;"><label style="font-size:12px;margin:0;">'
                            + escapeHtml(field.key) + '</label><input class="form-control input-sm" data-oq-field="' + index
                            + '" value="' + escapeHtml(field.value) + '"></div>';
                    });
                    html += '</div><div style="margin-top:8px;">'
                        + (fields.length ? '<button type="button" class="btn btn-primary btn-sm" data-oq="save" data-id="' + escapeHtml(item.id) + '">Simpan &amp; antre ulang</button> ' : '')
                        + '<button type="button" class="btn btn-default btn-sm" data-oq="list">Batal</button></div>';
                } else {
                    html += '<div style="margin-top:8px;">'
                        + (item.status === 'failed' ? '<button type="button" class="btn btn-default btn-sm" data-oq="retry" data-id="' + escapeHtml(item.id) + '">Coba lagi</button> ' : '')
                        + '<button type="button" class="btn btn-default btn-sm" data-oq="edit" data-id="' + escapeHtml(item.id) + '">Perbaiki</button> '
                        + '<button type="button" class="btn btn-danger btn-sm" data-oq="delete" data-id="' + escapeHtml(item.id) + '">Hapus</button></div>';
                }

                html += '</div>';
            });

            html += '</div>';
            modal.innerHTML = html;
            document.body.appendChild(modal);

            modal.addEventListener('click', function (event) {
                var target = event.target.closest ? event.target.closest('[data-oq]') : null;

                if (event.target === modal) { closeQueueModal(); return; }
                if (!target) { return; }

                var action = target.getAttribute('data-oq');
                var id = target.getAttribute('data-id');
                var current = items.filter(function (entry) { return entry.id === id; })[0];

                if (action === 'close') { closeQueueModal(); return; }
                if (action === 'list') { openQueueModal(); return; }
                if (action === 'edit') { openQueueModal(id); return; }

                if (action === 'delete' && current) {
                    if (!window.confirm('Hapus data offline ini? Data yang belum terkirim akan hilang.')) { return; }
                    deleteRequest(id).then(function () { return updateIndicator(); }).then(function () { openQueueModal(); });
                    return;
                }

                if (action === 'retry' && current) {
                    current.status = 'pending';
                    current.lastError = null;
                    putRequest(current).then(registerBackgroundSync).then(syncQueue).then(function () { openQueueModal(); });
                    return;
                }

                if (action === 'save' && current) {
                    var fields = editableFields(current);
                    var changes = [];
                    Array.prototype.forEach.call(modal.querySelectorAll('[data-oq-field]'), function (input) {
                        var field = fields[parseInt(input.getAttribute('data-oq-field'), 10)];
                        if (field && input.value !== String(field.value)) {
                            changes.push({ field: field, value: input.value });
                        }
                    });

                    try {
                        applyEdits(current, changes);
                    } catch (error) {
                        notify('error', 'Data tidak bisa diedit.');
                        return;
                    }

                    putRequest(current).then(registerBackgroundSync).then(syncQueue).then(function () {
                        notify('success', 'Data diperbarui dan diantre ulang.');
                        openQueueModal();
                    });
                }
            });
        });
    }

    function installQueueButton() {
        var indicator = document.getElementById('offline-sync-indicator');

        if (!indicator || document.getElementById('offline-queue-button')) {
            return;
        }

        var button = document.createElement('button');
        button.type = 'button';
        button.id = 'offline-queue-button';
        button.className = 'btn btn-xs btn-default';
        button.style.cssText = 'display:none;margin-left:8px;';
        button.textContent = 'Lihat data';
        button.addEventListener('click', function () { openQueueModal(); });
        indicator.appendChild(button);
    }

    // ------------------------------------------------------------------
    // Identitas user, cookie, dan cache halaman offline (warm cache).
    // ------------------------------------------------------------------
    function validScope(scope) {
        return typeof scope === 'string' && /^[a-f0-9]{64}$/.test(scope);
    }

    function warmUrlsFromPage() {
        var urls = [];
        var element = document.querySelector('meta[name="offline-warm-urls"]');

        try {
            urls = element ? JSON.parse(element.getAttribute('content') || '[]') : [];
        } catch (error) {
            urls = [];
        }

        // Halaman detail/pembayaran yang tertaut di halaman ini ikut disimpan,
        // supaya bisa dibuka offline (dibatasi 30 tautan).
        var extra = [];
        Array.prototype.forEach.call(document.querySelectorAll('a[href]'), function (link) {
            var path = pathOf(link.getAttribute('href'));

            if (link.origin === window.location.origin
                && /^\/(penjualan\/\d+(\/pembayaran\/edit)?|refund\/\d+|customer-penjualan\/[a-z]+\/\d+\/edit)$/.test(path)
                && extra.indexOf(path) === -1 && extra.length < 30) {
                extra.push(path);
            }
        });

        return urls.concat(extra);
    }

    function activateUserCache() {
        var scope = currentUserScope();

        if (!validScope(scope) || !navigator.serviceWorker) {
            return;
        }

        document.cookie = 'alami_pwa_user=' + encodeURIComponent(scope) + '; path=/; max-age=31536000; SameSite=Lax';

        var warmKey = 'alami-offline-warm-' + scope;
        var lastWarm = 0;
        try { lastWarm = parseInt(window.localStorage.getItem(warmKey) || '0', 10); } catch (error) { lastWarm = 0; }

        // Pertama kali setelah login, lalu paling cepat tiap 30 menit.
        var shouldWarm = navigator.onLine && (Date.now() - lastWarm > 30 * 60 * 1000);
        var message = { type: 'set-user-cache', key: scope };

        if (shouldWarm) {
            message.warmUrls = warmUrlsFromPage();
        }

        navigator.serviceWorker.ready.then(function (registration) {
            var worker = registration.active || navigator.serviceWorker.controller;

            if (!worker) { return; }

            worker.postMessage(message);

            if (shouldWarm) {
                try { window.localStorage.setItem(warmKey, String(Date.now())); } catch (error) { /* abaikan */ }

                // Aset (CSS/JS/gambar) halaman ini ikut disimpan untuk mode offline.
                var assets = [];
                Array.prototype.forEach.call(document.querySelectorAll('link[rel="stylesheet"][href], script[src], link[rel="icon"][href]'), function (node) {
                    assets.push(node.href || node.src);
                });
                worker.postMessage({ type: 'warm-static', urls: assets });
            }
        }).catch(function () { /* service worker tidak tersedia */ });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.hasAttribute('data-clear-offline-cache')) {
            clearRuntimeCaches();
            return;
        }

        var explicit = form.hasAttribute('data-offline-queue');
        var generic = !explicit && isQueueableForm(form);

        if (!explicit && !generic) {
            return;
        }

        // Let page-level validators and submit handlers prepare the form first.
        // Custom AJAX handlers already have their own offline bridge.
        if (!explicit && event.defaultPrevented) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        handleFormSubmit(form);
    });

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.getElementById('offline-sync-button');
        var discardButton = document.getElementById('offline-discard-button');

        if (button) {
            button.addEventListener('click', function () {
                button.disabled = true;
                retryFailed().finally(function () {
                    button.disabled = false;
                });
            });
        }

        if (discardButton) {
            discardButton.addEventListener('click', function () {
                if (!window.confirm('Hapus semua data offline yang gagal disinkronkan?')) {
                    return;
                }

                discardButton.disabled = true;
                discardFailed().then(function () {
                    notify('success', 'Data offline yang gagal telah dihapus.');
                }).finally(function () {
                    discardButton.disabled = false;
                });
            });
        }

        installQueueButton();
        activateUserCache();
        installAjaxBridge();
        registerBackgroundSync();
        updateIndicator();
        syncQueue();
    });

    window.addEventListener('online', function () {
        updateIndicator();
        syncQueue();
    });

    window.addEventListener('offline', updateIndicator);

    if (navigator.serviceWorker) {
        navigator.serviceWorker.addEventListener('message', function (event) {
            if (event.data && event.data.type === 'alami-offline-queue-changed') {
                updateIndicator();
                if (document.getElementById('offline-queue-modal') && !document.querySelector('#offline-queue-modal [data-oq-field]')) { openQueueModal(); }
            }
        });
    }

    window.AlamiOfflineQueue = {
        sync: syncQueue,
        refresh: updateIndicator,
        enqueueForm: enqueueForm,
        discardFailed: discardFailed,
        clearRuntimeCaches: clearRuntimeCaches,
        enqueue: function (options) {
            return queueItem(buildAjaxRequest(options));
        }
    };
}());
