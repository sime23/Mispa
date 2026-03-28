<?php
/**
 * SiteSettings Class
 * Manages global site configuration
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class SiteSettings {
    private static array $cache = [];
    
    /**
     * Get a setting value
     */
    public static function get(string $key, mixed $default = null): mixed {
        // Return from cache if available
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        
        $db = getDB();
        $stmt = $db->prepare("SELECT setting_value, setting_type FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        if (!$result) {
            return $default;
        }
        
        $value = self::castValue($result['setting_value'], $result['setting_type']);
        self::$cache[$key] = $value;
        
        return $value;
    }
    
    /**
     * Set a setting value
     */
    public static function set(string $key, mixed $value, ?int $updatedBy = null): bool {
        $db = getDB();
        
        // Determine type
        $type = match(gettype($value)) {
            'boolean' => 'boolean',
            'integer' => 'integer',
            'array', 'object' => 'json',
            default => 'string'
        };
        
        // Convert value to string for storage
        $storedValue = match($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => (string) $value
        };
        
        $stmt = $db->prepare("
            INSERT INTO site_settings (setting_key, setting_value, setting_type, updated_by) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                setting_type = VALUES(setting_type),
                updated_by = VALUES(updated_by),
                updated_at = CURRENT_TIMESTAMP
        ");
        
        $result = $stmt->execute([$key, $storedValue, $type, $updatedBy]);
        
        if ($result) {
            self::$cache[$key] = $value;
        }
        
        return $result;
    }
    
    /**
     * Get all settings
     */
    public static function getAll(): array {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM site_settings ORDER BY setting_key");
        $settings = [];
        
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = [
                'value' => self::castValue($row['setting_value'], $row['setting_type']),
                'type' => $row['setting_type'],
                'description' => $row['description'],
                'updated_at' => $row['updated_at'],
                'updated_by' => $row['updated_by']
            ];
        }
        
        return $settings;
    }
    
    /**
     * Delete a setting
     */
    public static function delete(string $key): bool {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM site_settings WHERE setting_key = ?");
        $result = $stmt->execute([$key]);
        
        if ($result && isset(self::$cache[$key])) {
            unset(self::$cache[$key]);
        }
        
        return $result;
    }
    
    /**
     * Check if maintenance mode is enabled
     */
    public static function isMaintenanceMode(): bool {
        return self::get('maintenance_mode', false);
    }
    
    /**
     * Get site name
     */
    public static function getSiteName(): string {
        return self::get('site_name', 'Mispa');
    }
    
    /**
     * Get accent color
     */
    public static function getAccentColor(): string {
        return self::get('accent_color', '#FF4500');
    }
    
    /**
     * Cast stored value to proper type
     */
    private static function castValue(?string $value, string $type): mixed {
        if ($value === null) {
            return null;
        }
        
        return match($type) {
            'boolean' => $value === '1' || $value === 'true',
            'integer' => (int) $value,
            'json' => json_decode($value, true),
            default => $value
        };
    }
    
    /**
     * Clear cache
     */
    public static function clearCache(): void {
        self::$cache = [];
    }
}








