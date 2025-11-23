/**
 * Jexi Analytics - Frontend Tracking Script
 * Tracks page views, session duration, scroll depth, and user interactions
 */

(function() {
    'use strict';

    // Check if tracking data exists
    if (typeof jexiAnalytics === 'undefined') {
        return;
    }

    const config = jexiAnalytics;
    const storage = window.localStorage;

    // Session and visitor management
    const SESSION_DURATION = 30 * 60 * 1000; // 30 minutes
    const VISITOR_KEY = 'jexi_visitor_id';
    const SESSION_KEY = 'jexi_session_id';
    const SESSION_TIME_KEY = 'jexi_session_time';

    let visitorId = null;
    let sessionId = null;
    let isNewSession = false;
    let pageStartTime = Date.now();
    let totalTimeOnPage = 0;
    let maxScrollDepth = 0;
    let heartbeatInterval = null;
    let isPageVisible = true;

    /**
     * Generate unique ID
     */
    function generateId() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    /**
     * Get or create visitor ID
     */
    function getVisitorId() {
        let id = storage.getItem(VISITOR_KEY);
        if (!id) {
            id = generateId();
            storage.setItem(VISITOR_KEY, id);
        }
        return id;
    }

    /**
     * Get or create session ID
     */
    function getSessionId() {
        const lastActivity = storage.getItem(SESSION_TIME_KEY);
        const now = Date.now();

        // Check if session expired
        if (lastActivity && (now - parseInt(lastActivity)) > SESSION_DURATION) {
            // Session expired, create new one
            storage.removeItem(SESSION_KEY);
            isNewSession = true;
        }

        let id = storage.getItem(SESSION_KEY);
        if (!id) {
            id = generateId();
            storage.setItem(SESSION_KEY, id);
            isNewSession = true;
        }

        // Update last activity time
        storage.setItem(SESSION_TIME_KEY, now.toString());

        return id;
    }

    /**
     * Get UTM parameters from URL
     */
    function getUtmParams() {
        const params = new URLSearchParams(window.location.search);
        return {
            utm_source: params.get('utm_source') || '',
            utm_medium: params.get('utm_medium') || '',
            utm_campaign: params.get('utm_campaign') || '',
            utm_term: params.get('utm_term') || '',
            utm_content: params.get('utm_content') || ''
        };
    }

    /**
     * Calculate scroll depth percentage
     */
    function getScrollDepth() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const docHeight = Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight,
            document.body.offsetHeight,
            document.documentElement.offsetHeight
        );
        const winHeight = window.innerHeight;
        const scrollPercent = Math.round((scrollTop / (docHeight - winHeight)) * 100) || 0;
        return Math.min(100, Math.max(0, scrollPercent));
    }

    /**
     * Track page view
     */
    function trackPageView() {
        visitorId = getVisitorId();
        sessionId = getSessionId();

        const utmParams = getUtmParams();

        const data = {
            action: 'jexi_track_view',
            nonce: config.nonce,
            visitor_id: visitorId,
            session_id: sessionId,
            is_new_session: isNewSession ? 'true' : 'false',
            page_id: config.page_id,
            page_type: config.page_type,
            page_title: config.page_title,
            page_url: config.page_url,
            referrer: document.referrer,
            screen_width: window.screen.width,
            screen_height: window.screen.height,
            ...utmParams
        };

        sendRequest(data, function(response) {
            if (response.success && response.data.session_id) {
                sessionId = response.data.session_id;
                storage.setItem(SESSION_KEY, sessionId);
            }
        });

        // Start heartbeat
        startHeartbeat();
    }

    /**
     * Send heartbeat to update session duration
     */
    function sendHeartbeat() {
        if (!isPageVisible) {
            return;
        }

        const currentScrollDepth = getScrollDepth();
        if (currentScrollDepth > maxScrollDepth) {
            maxScrollDepth = currentScrollDepth;
        }

        const sessionStart = parseInt(storage.getItem(SESSION_TIME_KEY)) || pageStartTime;
        const totalDuration = Math.round((Date.now() - sessionStart) / 1000);
        const pageTime = Math.round((Date.now() - pageStartTime) / 1000);

        const data = {
            action: 'jexi_track_heartbeat',
            nonce: config.nonce,
            session_id: sessionId,
            duration: totalDuration,
            page_time: pageTime,
            scroll_depth: maxScrollDepth
        };

        sendRequest(data);

        // Update last activity
        storage.setItem(SESSION_TIME_KEY, Date.now().toString());
    }

    /**
     * Start heartbeat interval
     */
    function startHeartbeat() {
        // Send initial heartbeat after 5 seconds
        setTimeout(sendHeartbeat, 5000);

        // Then send every configured interval
        heartbeatInterval = setInterval(sendHeartbeat, config.heartbeat_interval || 15000);
    }

    /**
     * Stop heartbeat
     */
    function stopHeartbeat() {
        if (heartbeatInterval) {
            clearInterval(heartbeatInterval);
            heartbeatInterval = null;
        }
    }

    /**
     * Send AJAX request
     */
    function sendRequest(data, callback) {
        const formData = new FormData();
        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                formData.append(key, data[key]);
            }
        }

        fetch(config.ajax_url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (callback) {
                callback(data);
            }
        })
        .catch(error => {
            console.debug('Jexi Analytics tracking error:', error);
        });
    }

    /**
     * Handle visibility change
     */
    function handleVisibilityChange() {
        if (document.hidden) {
            isPageVisible = false;
        } else {
            isPageVisible = true;
            pageStartTime = Date.now();
        }
    }

    /**
     * Handle page unload
     */
    function handleUnload() {
        // Send final heartbeat using sendBeacon for reliability
        if (navigator.sendBeacon) {
            const currentScrollDepth = getScrollDepth();
            if (currentScrollDepth > maxScrollDepth) {
                maxScrollDepth = currentScrollDepth;
            }

            const sessionStart = parseInt(storage.getItem(SESSION_TIME_KEY)) || pageStartTime;
            const totalDuration = Math.round((Date.now() - sessionStart) / 1000);
            const pageTime = Math.round((Date.now() - pageStartTime) / 1000);

            const data = new FormData();
            data.append('action', 'jexi_track_heartbeat');
            data.append('nonce', config.nonce);
            data.append('session_id', sessionId);
            data.append('duration', totalDuration);
            data.append('page_time', pageTime);
            data.append('scroll_depth', maxScrollDepth);

            navigator.sendBeacon(config.ajax_url, data);
        }

        stopHeartbeat();
    }

    /**
     * Track scroll depth
     */
    function handleScroll() {
        const currentDepth = getScrollDepth();
        if (currentDepth > maxScrollDepth) {
            maxScrollDepth = currentDepth;
        }
    }

    /**
     * Initialize tracking
     */
    function init() {
        // Don't track if DNT is enabled (optional respect)
        // if (navigator.doNotTrack === '1') {
        //     return;
        // }

        // Track page view on load
        if (document.readyState === 'complete') {
            trackPageView();
        } else {
            window.addEventListener('load', trackPageView);
        }

        // Listen for visibility changes
        document.addEventListener('visibilitychange', handleVisibilityChange);

        // Track scroll depth
        window.addEventListener('scroll', handleScroll, { passive: true });

        // Handle page unload
        window.addEventListener('beforeunload', handleUnload);
        window.addEventListener('pagehide', handleUnload);
    }

    // Start tracking
    init();

    // Expose API for custom event tracking
    window.jexiTrack = {
        event: function(type, name, value) {
            sendRequest({
                action: 'jexi_track_event',
                nonce: config.nonce,
                session_id: sessionId,
                visitor_id: visitorId,
                event_type: type,
                event_name: name,
                event_value: value,
                page_url: config.page_url
            });
        }
    };

})();
