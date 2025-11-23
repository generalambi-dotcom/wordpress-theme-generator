=== Jexi Analytics ===
Contributors: jexi
Tags: analytics, statistics, tracking, visitors, privacy
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A comprehensive, privacy-focused analytics solution for WordPress. Track visitors, page views, referrers, geographic data, and devices - all without external services.

== Description ==

Jexi Analytics is a powerful, self-hosted analytics plugin that keeps all your data on your own server. No external tracking scripts, no data sharing with third parties, and full GDPR compliance.

= Features =

* **Visitor Tracking** - Track unique visitors, page views, and sessions
* **Real-Time Analytics** - See who's on your site right now
* **Page Analytics** - Detailed statistics for every page
* **Referrer Analysis** - Know where your traffic comes from (search engines, social media, direct, referrals)
* **Geographic Data** - See which countries and cities your visitors are from
* **Device Detection** - Browser, operating system, and device type statistics
* **Session Duration** - Track how long visitors stay on your site
* **Bounce Rate** - Measure engagement with bounce rate tracking
* **Privacy Focused** - IP anonymization, no cookies required, GDPR compliant
* **Beautiful Dashboard** - Modern, intuitive interface with charts and graphs
* **Export Data** - Download your analytics data as CSV
* **Lightweight** - Minimal impact on page load times

= Privacy First =

* All data stored on your own server
* IP address anonymization option
* No cookies required for basic tracking
* GDPR compliant by design
* Configurable data retention

= Requirements =

* WordPress 5.0 or higher
* PHP 7.4 or higher
* MySQL 5.6 or higher

== Installation ==

1. Upload the `jexi-analytics` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to the 'Analytics' menu in your admin dashboard
4. Configure settings under Analytics > Settings

== Frequently Asked Questions ==

= Does this plugin use cookies? =

No, Jexi Analytics uses localStorage for session management, which is more privacy-friendly than cookies.

= Is this plugin GDPR compliant? =

Yes! The plugin includes IP anonymization, configurable data retention, and keeps all data on your own server.

= Will this slow down my website? =

No, the tracking script is lightweight (< 5KB) and loads asynchronously.

= How accurate is the geographic data? =

Geographic data is determined from IP addresses using the free ip-api.com service. Accuracy varies but is generally city-level accurate.

= Can I export my data? =

Yes, you can export all analytics data as CSV files from the dashboard.

== Screenshots ==

1. Dashboard overview with key metrics
2. Pages analytics with detailed statistics
3. Referrer analysis showing traffic sources
4. Geographic distribution of visitors
5. Device and browser statistics
6. Real-time visitor tracking
7. Settings page

== Changelog ==

= 1.0.0 =
* Initial release
* Visitor, page view, and session tracking
* Referrer analysis
* Geographic tracking
* Device detection
* Real-time analytics
* CSV export
* Privacy settings

== Upgrade Notice ==

= 1.0.0 =
Initial release of Jexi Analytics.
