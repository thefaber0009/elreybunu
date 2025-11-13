<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

class SiteAccess {
    private static $db = null;
    
    private static function getDB() {
        if (self::$db === null) {
            self::$db = getDB();
        }
        return self::$db;
    }
    
    public static function isSiteEnabled() {
        try {
            $db = self::getDB();
            $stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'site_enabled'");
            $stmt->execute();
            $result = $stmt->fetch();
            
            // Por defecto deshabilitado si no existe configuración
            return $result && $result['setting_value'] === '1';
        } catch (Exception $e) {
            error_log("Error checking site status: " . $e->getMessage());
            return false;
        }
    }
    
    public static function canAccessSite() {
        // Solo control manual
        return self::isSiteEnabled();
    }
    
    public static function setSiteStatus($enabled) {
        try {
            $db = self::getDB();
            $value = $enabled ? '1' : '0';
            
            $stmt = $db->prepare("
                INSERT INTO site_settings (setting_key, setting_value, updated_at) 
                VALUES ('site_enabled', ?, NOW())
                ON DUPLICATE KEY UPDATE 
                setting_value = ?, 
                updated_at = NOW()
            ");
            $stmt->execute([$value, $value]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error setting site status: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getSiteStatus() {
        $isEnabled = self::isSiteEnabled();
        return [
            'manually_enabled' => $isEnabled,
            'can_access' => $isEnabled,
            'current_time' => date('H:i:s')
        ];
    }
}