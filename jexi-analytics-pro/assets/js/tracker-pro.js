/**
 * Jexi Analytics Pro - Frontend Tracker
 */

(function() {
    'use strict';

    const JexiTracker = {
        visitorId: null,
        sessionId: null,
        currentPage: null,
        startTime: Date.now(),
        scrollDepth: 0,
        engaged: false,

        init: function() {
            if (typeof jexiProTracker === 'undefined') return;

            // Check consent if required
            if (jexiProTracker.requireConsent && !this.hasConsent()) {
                return;
            }

            // Check DNT
            if (jexiProTracker.respectDnt && navigator.doNotTrack === '1') {
                return;
            }

            this.getVisitorId();
            this.getSessionId();
            this.trackPageView();
            this.initEngagement();
            this.initClickTracking();
            this.initScrollTracking();
        },

        hasConsent: function() {
            const cookieName = jexiProTracker.consentCookie || 'cookie_consent';
            return document.cookie.indexOf(cookieName + '=') !== -1;
        },

        getVisitorId: function() {
            this.visitorId = localStorage.getItem('jexi_visitor_id');
            if (!this.visitorId) {
                this.visitorId = this.generateId();
                localStorage.setItem('jexi_visitor_id', this.visitorId);
            }
        },

        getSessionId: function() {
            const sessionData = sessionStorage.getItem('jexi_session');
            if (sessionData) {
                const data = JSON.parse(sessionData);
                if (Date.now() - data.time < 1800000) { // 30 minutes
                    this.sessionId = data.id;
                    data.time = Date.now();
                    sessionStorage.setItem('jexi_session', JSON.stringify(data));
                    return;
                }
            }

            this.sessionId = this.generateId();
            sessionStorage.setItem('jexi_session', JSON.stringify({
                id: this.sessionId,
                time: Date.now(),
                isNew: true
            }));

            // Track new session
            this.trackSession();
        },

        generateId: function() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                const r = Math.random() * 16 | 0;
                return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
            });
        },

        trackSession: function() {
            const data = {
                visitor_id: this.visitorId,
                session_id: this.sessionId,
                referrer: document.referrer,
                landing_page: window.location.href,
                utm_source: this.getUrlParam('utm_source'),
                utm_medium: this.getUrlParam('utm_medium'),
                utm_campaign: this.getUrlParam('utm_campaign'),
                utm_term: this.getUrlParam('utm_term'),
                utm_content: this.getUrlParam('utm_content'),
                screen_width: screen.width,
                screen_height: screen.height,
                viewport_width: window.innerWidth,
                viewport_height: window.innerHeight,
                language: navigator.language,
                timezone: Intl.DateTimeFormat().resolvedOptions().timeZone
            };

            this.send('session', data);
        },

        trackPageView: function() {
            const sessionData = JSON.parse(sessionStorage.getItem('jexi_session') || '{}');
            const isEntrance = sessionData.isNew === true;

            if (isEntrance) {
                sessionData.isNew = false;
                sessionStorage.setItem('jexi_session', JSON.stringify(sessionData));
            }

            this.currentPage = {
                url: window.location.href,
                start: Date.now()
            };

            const data = {
                visitor_id: this.visitorId,
                session_id: this.sessionId,
                page_url: window.location.pathname + window.location.search,
                page_title: document.title,
                referrer: document.referrer,
                is_entrance: isEntrance ? 1 : 0
            };

            this.send('pageview', data);

            // Track exit on page unload
            window.addEventListener('beforeunload', this.trackExit.bind(this));
        },

        trackExit: function() {
            if (!this.currentPage) return;

            const timeOnPage = Math.round((Date.now() - this.currentPage.start) / 1000);

            const data = {
                visitor_id: this.visitorId,
                session_id: this.sessionId,
                page_url: this.currentPage.url,
                time_on_page: timeOnPage,
                scroll_depth: this.scrollDepth,
                is_exit: 1,
                is_bounce: !this.engaged ? 1 : 0
            };

            // Use sendBeacon for reliability
            if (navigator.sendBeacon) {
                const formData = new FormData();
                formData.append('action', 'jexi_pro_track');
                formData.append('nonce', jexiProTracker.nonce);
                formData.append('type', 'exit');
                formData.append('data', JSON.stringify(data));
                navigator.sendBeacon(jexiProTracker.ajaxUrl, formData);
            } else {
                this.send('exit', data, true);
            }
        },

        initEngagement: function() {
            // Mark as engaged after 10 seconds or scroll
            setTimeout(() => {
                this.engaged = true;
            }, 10000);
        },

        initScrollTracking: function() {
            let ticking = false;

            window.addEventListener('scroll', () => {
                if (!ticking) {
                    window.requestAnimationFrame(() => {
                        const scrollTop = window.scrollY;
                        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                        const scrollPercent = docHeight > 0 ? Math.round((scrollTop / docHeight) * 100) : 0;

                        if (scrollPercent > this.scrollDepth) {
                            this.scrollDepth = scrollPercent;
                        }

                        if (scrollPercent > 25) {
                            this.engaged = true;
                        }

                        ticking = false;
                    });
                    ticking = true;
                }
            });
        },

        initClickTracking: function() {
            if (!jexiProTracker.trackClicks) return;

            document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (!link) return;

                const href = link.href;
                if (!href) return;

                const clickType = this.getClickType(link, href);
                if (!clickType) return;

                const data = {
                    visitor_id: this.visitorId,
                    session_id: this.sessionId,
                    click_url: href,
                    click_type: clickType,
                    link_text: link.textContent.trim().substring(0, 100),
                    page_url: window.location.pathname
                };

                // Don't delay navigation for external links
                if (clickType === 'external') {
                    this.send('click', data);
                } else {
                    e.preventDefault();
                    this.send('click', data, false, () => {
                        window.location.href = href;
                    });
                }
            });
        },

        getClickType: function(link, href) {
            const hostname = window.location.hostname;

            // Email
            if (href.startsWith('mailto:')) {
                return jexiProTracker.trackEmail ? 'email' : null;
            }

            // Phone
            if (href.startsWith('tel:')) {
                return jexiProTracker.trackPhone ? 'phone' : null;
            }

            // SMS
            if (href.startsWith('sms:')) {
                return 'sms';
            }

            // Download
            if (jexiProTracker.trackDownloads) {
                const ext = href.split('.').pop().toLowerCase().split('?')[0];
                if (jexiProTracker.downloadExtensions.includes(ext)) {
                    return 'download';
                }
            }

            // Affiliate
            if (jexiProTracker.affiliatePatterns) {
                const pathname = new URL(href, window.location.origin).pathname;
                for (const pattern of jexiProTracker.affiliatePatterns) {
                    if (this.matchPattern(pathname, pattern)) {
                        return 'affiliate';
                    }
                }
            }

            // External
            if (jexiProTracker.trackExternal) {
                try {
                    const linkHost = new URL(href).hostname;
                    if (linkHost && linkHost !== hostname) {
                        return 'external';
                    }
                } catch (e) {}
            }

            return null;
        },

        matchPattern: function(path, pattern) {
            const regex = pattern
                .replace(/[.+?^${}()|[\]\\]/g, '\\$&')
                .replace(/\*/g, '.*');
            return new RegExp('^' + regex + '$').test(path);
        },

        getUrlParam: function(name) {
            const params = new URLSearchParams(window.location.search);
            return params.get(name) || '';
        },

        send: function(type, data, async = true, callback = null) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', jexiProTracker.ajaxUrl, async);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

            if (callback) {
                xhr.onload = callback;
            }

            const params = new URLSearchParams();
            params.append('action', 'jexi_pro_track');
            params.append('nonce', jexiProTracker.nonce);
            params.append('type', type);
            params.append('data', JSON.stringify(data));

            xhr.send(params.toString());
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => JexiTracker.init());
    } else {
        JexiTracker.init();
    }

    // Expose for external use
    window.JexiTracker = JexiTracker;

})();
