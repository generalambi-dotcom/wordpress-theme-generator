<?php
/**
 * Device Detector Class
 * Parses user agent to detect browser, OS, and device type
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Device_Detector {

    private $user_agent;

    /**
     * Constructor
     */
    public function __construct($user_agent) {
        $this->user_agent = $user_agent;
    }

    /**
     * Detect all device information
     */
    public function detect() {
        return array(
            'browser' => $this->detect_browser(),
            'browser_version' => $this->detect_browser_version(),
            'os' => $this->detect_os(),
            'os_version' => $this->detect_os_version(),
            'device_type' => $this->detect_device_type()
        );
    }

    /**
     * Detect browser name
     */
    private function detect_browser() {
        $ua = strtolower($this->user_agent);

        $browsers = array(
            'edge' => array('edg/', 'edge'),
            'opera' => array('opera', 'opr/'),
            'brave' => array('brave'),
            'vivaldi' => array('vivaldi'),
            'chrome' => array('chrome', 'crios'),
            'firefox' => array('firefox', 'fxios'),
            'safari' => array('safari'),
            'ie' => array('msie', 'trident'),
            'samsung' => array('samsungbrowser'),
            'ucbrowser' => array('ucbrowser')
        );

        // Check Edge first (it contains 'chrome' in UA)
        if (strpos($ua, 'edg') !== false) {
            return 'Edge';
        }

        // Check Opera (it also contains 'chrome')
        if (strpos($ua, 'opr/') !== false || strpos($ua, 'opera') !== false) {
            return 'Opera';
        }

        // Check for other browsers
        foreach ($browsers as $name => $patterns) {
            foreach ($patterns as $pattern) {
                if (strpos($ua, $pattern) !== false) {
                    return ucfirst($name);
                }
            }
        }

        return 'Unknown';
    }

    /**
     * Detect browser version
     */
    private function detect_browser_version() {
        $ua = $this->user_agent;

        $patterns = array(
            '/(?:edge|edg(?:a|ios)?)\/(\d+(?:\.\d+)?)/i',
            '/(?:opr|opera)[\s\/](\d+(?:\.\d+)?)/i',
            '/chrome\/(\d+(?:\.\d+)?)/i',
            '/firefox\/(\d+(?:\.\d+)?)/i',
            '/version\/(\d+(?:\.\d+)?)/i', // Safari
            '/msie\s(\d+(?:\.\d+)?)/i',
            '/rv:(\d+(?:\.\d+)?)/i' // IE 11
        );

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $ua, $matches)) {
                return $matches[1];
            }
        }

        return '';
    }

    /**
     * Detect operating system
     */
    private function detect_os() {
        $ua = strtolower($this->user_agent);

        // Check for mobile OS first
        if (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false) {
            return 'iOS';
        }

        if (strpos($ua, 'android') !== false) {
            return 'Android';
        }

        // Desktop OS
        if (strpos($ua, 'windows nt') !== false) {
            return 'Windows';
        }

        if (strpos($ua, 'mac os x') !== false || strpos($ua, 'macintosh') !== false) {
            return 'macOS';
        }

        if (strpos($ua, 'linux') !== false) {
            return 'Linux';
        }

        if (strpos($ua, 'cros') !== false) {
            return 'Chrome OS';
        }

        return 'Unknown';
    }

    /**
     * Detect OS version
     */
    private function detect_os_version() {
        $ua = $this->user_agent;

        $patterns = array(
            '/windows nt (\d+(?:\.\d+)?)/i',
            '/mac os x (\d+[._]\d+(?:[._]\d+)?)/i',
            '/iphone os (\d+[._]\d+)/i',
            '/android (\d+(?:\.\d+)?)/i',
            '/cros[\s\w]+(\d+(?:\.\d+)?)/i'
        );

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $ua, $matches)) {
                return str_replace('_', '.', $matches[1]);
            }
        }

        return '';
    }

    /**
     * Detect device type
     */
    private function detect_device_type() {
        $ua = strtolower($this->user_agent);

        // Tablets (check before phones as some tablets may have 'mobile' in UA)
        $tablet_patterns = array('ipad', 'tablet', 'playbook', 'silk');
        foreach ($tablet_patterns as $pattern) {
            if (strpos($ua, $pattern) !== false) {
                return 'Tablet';
            }
        }

        // Android tablet (Android without Mobile)
        if (strpos($ua, 'android') !== false && strpos($ua, 'mobile') === false) {
            return 'Tablet';
        }

        // Mobile phones
        $mobile_patterns = array(
            'iphone', 'ipod', 'android', 'mobile', 'phone',
            'blackberry', 'windows phone', 'opera mini', 'opera mobi'
        );
        foreach ($mobile_patterns as $pattern) {
            if (strpos($ua, $pattern) !== false) {
                return 'Mobile';
            }
        }

        return 'Desktop';
    }

    /**
     * Get browser icon class
     */
    public static function get_browser_icon($browser) {
        $icons = array(
            'chrome' => 'fab fa-chrome',
            'firefox' => 'fab fa-firefox',
            'safari' => 'fab fa-safari',
            'edge' => 'fab fa-edge',
            'opera' => 'fab fa-opera',
            'ie' => 'fab fa-internet-explorer'
        );

        $browser_lower = strtolower($browser);
        return $icons[$browser_lower] ?? 'fas fa-globe';
    }

    /**
     * Get OS icon class
     */
    public static function get_os_icon($os) {
        $icons = array(
            'windows' => 'fab fa-windows',
            'macos' => 'fab fa-apple',
            'ios' => 'fab fa-apple',
            'android' => 'fab fa-android',
            'linux' => 'fab fa-linux',
            'chrome os' => 'fab fa-chrome'
        );

        $os_lower = strtolower($os);
        return $icons[$os_lower] ?? 'fas fa-desktop';
    }

    /**
     * Get device icon class
     */
    public static function get_device_icon($device_type) {
        $icons = array(
            'desktop' => 'fas fa-desktop',
            'mobile' => 'fas fa-mobile-alt',
            'tablet' => 'fas fa-tablet-alt'
        );

        $type_lower = strtolower($device_type);
        return $icons[$type_lower] ?? 'fas fa-desktop';
    }
}
