define([
    'jquery',
], function ($) {
    'use strict';

    // Must stay in sync with AnalyticsConfigProvider::DEFAULT_ANALYTICS_STORAGE_KEY
    // and the config.xml default - a mismatch yields no analytics data and no error.
    var DEFAULT_STORAGE_KEY = 'inpost_pay_analytics';

    var COOKIE_LIFETIME_SECONDS = 400 * 24 * 60 * 60;

    // Browsers cap a single cookie near 4096 bytes; stay clear of the limit because
    // this cookie is sent with every request to the domain.
    var MAX_COOKIE_BYTES = 3800;

    // Dropped first when the payload does not fit. The GA and click identifiers are
    // never dropped - they carry the attribution the module exists to preserve.
    var DROPPABLE_KEYS = [
        'gum_caller_id', 'rtb_lid', 'rtb_uid', 'session_number'
    ];

    // Mirrors AnalyticsCodeHandlerPool's per-code maxLength in di.xml, so a single
    // oversized value (e.g. a crafted ?fbclid=... link) can never blow the whole
    // cookie budget on its own - each value is capped before it ever gets there.
    var MAX_VALUE_LENGTHS = {
        client_id: 255,
        session_id: 32,
        session_number: 32,
        fbclid: 255,
        gclid: 255,
        ttclid: 255,
        wbraid: 255,
        gbraid: 255,
        rtb_uid: 255,
        rtb_lid: 255,
        gum_caller_id: 1024
    };
    var DEFAULT_MAX_VALUE_LENGTH = 255;

    // Magento stores consent as {websiteId: 1} in this cookie.
    var CONSENT_COOKIE_NAME = 'user_allowed_save_cookie';

    var LEGACY_LOCAL_STORAGE_KEYS = {
        client_id: 'client_id',
        fbclid: 'fbclid',
        gclid: 'gclid'
    };

    var URL_PARAM_KEYS = ['fbclid', 'gclid', 'ttclid', 'gbraid', 'wbraid'];

    var TRACKED_KEYS = [
        'client_id', 'session_id', 'session_number',
        'fbclid', 'gclid', 'ttclid', 'gbraid', 'wbraid',
        'rtb_uid', 'rtb_lid', 'gum_caller_id'
    ];

    /**
     * Accepts either the config object or a bare storage key.
     */
    function normalizeConfig(config) {
        if (typeof config === 'string' || !config) {
            return {
                storageKey: config || DEFAULT_STORAGE_KEY,
                gaStreamId: null,
                cookieRestrictionEnabled: false,
                websiteId: ''
            };
        }

        return {
            storageKey: config.storageKey || DEFAULT_STORAGE_KEY,
            gaStreamId: config.gaStreamId || null,
            cookieRestrictionEnabled: config.cookieRestrictionEnabled === true,
            websiteId: config.websiteId ? String(config.websiteId) : ''
        };
    }

    /**
     * Consent is per visitor, so it is read here rather than rendered into the page:
     * the widget markup is full page cached and a rendered value would serve one
     * visitor's consent state to every other visitor.
     */
    function isCookieAllowed(settings) {
        if (!settings.cookieRestrictionEnabled) {
            return true;
        }

        var rawConsent = readCookie(CONSENT_COOKIE_NAME);

        if (!rawConsent) {
            return false;
        }

        try {
            var acceptedWebsites = JSON.parse(rawConsent);

            return Boolean(acceptedWebsites && acceptedWebsites[settings.websiteId]);
        } catch (e) {
            return false;
        }
    }

    function readCookie(name) {
        try {
            var pattern = new RegExp('(?:^|; )' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)');
            var match = document.cookie.match(pattern);

            return match ? decodeURIComponent(match[1]) : null;
        } catch (e) {
            return null;
        }
    }

    function readStoredJson(storageKey) {
        try {
            var raw = window.localStorage.getItem(storageKey);

            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function writeStoredJson(storageKey, data) {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(data));
        } catch (e) {
            // localStorage unavailable (private mode, quota) - cookie fallback still works
        }
    }

    function readLegacyLocalStorage(key) {
        var legacyKey = LEGACY_LOCAL_STORAGE_KEYS[key];

        if (!legacyKey) {
            return null;
        }

        try {
            return window.localStorage.getItem(legacyKey);
        } catch (e) {
            return null;
        }
    }

    function readGaClientIdFromCookie() {
        var gaCookie = readCookie('_ga');

        if (!gaCookie) {
            return null;
        }

        // _ga=GA1.1.<client_id_part_1>.<client_id_part_2>
        var parts = gaCookie.split('.');

        return parts.length >= 4 ? parts[2] + '.' + parts[3] : null;
    }

    /**
     * The _ga_<STREAM_ID> cookie exists in two historical encodings.
     */
    function readGa4Session(streamId) {
        if (!streamId) {
            return null;
        }

        var value = readCookie('_ga_' + streamId);

        if (!value) {
            return null;
        }

        // GS2.1.s<session_id>$o<session_number>$...
        var gs2 = value.match(/\.s(\d+)\$o(\d+)/);

        if (gs2) {
            return {session_id: gs2[1], session_number: gs2[2]};
        }

        // GS1.1.<session_id>.<session_number>....
        var gs1 = value.match(/^GS\d\.\d\.(\d+)\.(\d+)/);

        return gs1 ? {session_id: gs1[1], session_number: gs1[2]} : null;
    }

    function readCriteoId() {
        return readCookie('cto_bundle');
    }

    /**
     * RTB House stores a JSON envelope; anonymous visitors and expired entries
     * carry no usable identifier.
     */
    function readRtbHouseId(cookieName) {
        var raw = readCookie(cookieName);

        if (!raw) {
            return null;
        }

        try {
            var entry = JSON.parse(raw);

            if (!entry || !entry.id || entry.id === '0' || entry.id === 'unknown') {
                return null;
            }

            if (entry.expiryDate && Date.parse(entry.expiryDate) < Date.now()) {
                return null;
            }

            return entry.id;
        } catch (e) {
            return null;
        }
    }

    var COOKIE_READERS = {
        client_id: readGaClientIdFromCookie,
        fbclid: function () {
            return readCookie('_fbc');
        },
        gclid: function () {
            return readCookie('_gcl_aw');
        },
        ttclid: function () {
            return readCookie('ttclid');
        },
        rtb_uid: function () {
            return readRtbHouseId('__rtbh.uid');
        },
        rtb_lid: function () {
            return readRtbHouseId('__rtbh.lid');
        },
        gum_caller_id: readCriteoId
    };

    function isFilled(value) {
        return value !== undefined && value !== null && value !== '';
    }

    function truncateValue(key, value) {
        var maxLength = MAX_VALUE_LENGTHS[key] || DEFAULT_MAX_VALUE_LENGTH;

        return String(value).slice(0, maxLength);
    }

    function fitToCookieBudget(data) {
        var payload = JSON.stringify(data);

        for (var i = 0; i < DROPPABLE_KEYS.length && encodeURIComponent(payload).length > MAX_COOKIE_BYTES; i++) {
            if (data.hasOwnProperty(DROPPABLE_KEYS[i])) {
                delete data[DROPPABLE_KEYS[i]];
                payload = JSON.stringify(data);
            }
        }

        return payload;
    }

    return {
        /**
         * Captures click identifiers from the current URL into the localStorage blob,
         * so later collect() calls keep returning them after the customer navigates on.
         *
         * @param {Object|string|undefined} config
         */
        captureUrlParams: function (config) {
            var settings = normalizeConfig(config);

            if (!isCookieAllowed(settings)) {
                return;
            }

            var params = new URLSearchParams(window.location.search),
                stored = readStoredJson(settings.storageKey),
                changed = false;

            URL_PARAM_KEYS.forEach(function (key) {
                var value = params.get(key);

                if (value) {
                    stored[key] = truncateValue(key, value);
                    changed = true;
                }
            });

            if (changed) {
                writeStoredJson(settings.storageKey, stored);
            }
        },

        /**
         * Resolves the merged analytics object using the read priority:
         * localStorage blob -> legacy single-purpose localStorage keys -> source cookies.
         *
         * @param {Object|string|undefined} config
         * @return {Object}
         */
        collect: function (config) {
            var settings = normalizeConfig(config),
                stored = readStoredJson(settings.storageKey),
                session = readGa4Session(settings.gaStreamId),
                result = {};

            TRACKED_KEYS.forEach(function (key) {
                if (isFilled(stored[key])) {
                    result[key] = truncateValue(key, stored[key]);

                    return;
                }

                var legacyValue = readLegacyLocalStorage(key);

                if (isFilled(legacyValue)) {
                    result[key] = truncateValue(key, legacyValue);

                    return;
                }

                if (session && isFilled(session[key])) {
                    result[key] = truncateValue(key, session[key]);

                    return;
                }

                var reader = COOKIE_READERS[key];

                if (reader) {
                    var cookieValue = reader();

                    if (isFilled(cookieValue)) {
                        result[key] = truncateValue(key, cookieValue);
                    }
                }
            });

            // A live session always wins: the stored copy goes stale after 30 minutes.
            if (session) {
                result.session_id = truncateValue('session_id', session.session_id);
                result.session_number = truncateValue('session_number', session.session_number);
            }

            return result;
        },

        /**
         * Persists the merged analytics object into the cookie the backend reads.
         *
         * @param {Object|string|undefined} config
         */
        refreshCookie: function (config) {
            var settings = normalizeConfig(config),
                data;

            if (!isCookieAllowed(settings)) {
                return;
            }

            data = this.collect(config);

            if ($.isEmptyObject(data)) {
                return;
            }

            // Deliberately does NOT write the merged result back into the localStorage blob.
            // collect() reads that blob first, so persisting cookie derived values into it
            // would freeze them: a later campaign updating _gcl_aw or ttclid could never
            // win over the cached copy. The blob is written only by captureUrlParams().
            $.mage.cookies.set(settings.storageKey, fitToCookieBudget(data), {
                lifetime: COOKIE_LIFETIME_SECONDS
            });
        }
    };
});
