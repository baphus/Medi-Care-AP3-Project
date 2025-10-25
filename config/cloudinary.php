<?php
// Cloudinary configuration for file uploads

class CloudinaryConfig {
    private static $cloudName;
    private static $apiKey;
    private static $apiSecret;
    
    public static function init() {
        // Set your Cloudinary credentials here
        self::$cloudName = 'your-cloud-name';
        self::$apiKey = 'your-api-key';
        self::$apiSecret = 'your-api-secret';
    }
    
    public static function getCloudName() {
        return self::$cloudName;
    }
    
    public static function getApiKey() {
        return self::$apiKey;
    }
    
    public static function getApiSecret() {
        return self::$apiSecret;
    }
    
    public static function isConfigured() {
        return !empty(self::$cloudName) && !empty(self::$apiKey) && !empty(self::$apiSecret);
    }
}

// Initialize Cloudinary configuration
CloudinaryConfig::init();

// Helper functions for file uploads
function uploadToCloudinary($file, $folder = 'medicare-clinic') {
    if (!CloudinaryConfig::isConfigured()) {
        throw new Exception('Cloudinary is not properly configured');
    }
    
    $cloudName = CloudinaryConfig::getCloudName();
    $apiKey = CloudinaryConfig::getApiKey();
    $apiSecret = CloudinaryConfig::getApiSecret();
    
    // Generate signature for upload
    $timestamp = time();
    $publicId = uniqid();
    $signature = sha1("folder={$folder}&public_id={$publicId}&timestamp={$timestamp}{$apiSecret}");
    
    // Prepare upload data
    $uploadData = [
        'file' => $file,
        'folder' => $folder,
        'public_id' => $publicId,
        'timestamp' => $timestamp,
        'api_key' => $apiKey,
        'signature' => $signature
    ];
    
    // Upload to Cloudinary
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.cloudinary.com/v1_1/{$cloudName}/image/upload");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $uploadData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        return [
            'success' => true,
            'url' => $result['secure_url'],
            'public_id' => $result['public_id']
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Upload failed'
        ];
    }
}

function deleteFromCloudinary($publicId) {
    if (!CloudinaryConfig::isConfigured()) {
        return false;
    }
    
    $cloudName = CloudinaryConfig::getCloudName();
    $apiKey = CloudinaryConfig::getApiKey();
    $apiSecret = CloudinaryConfig::getApiSecret();
    
    $timestamp = time();
    $signature = sha1("public_id={$publicId}&timestamp={$timestamp}{$apiSecret}");
    
    $url = "https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy";
    $data = [
        'public_id' => $publicId,
        'timestamp' => $timestamp,
        'api_key' => $apiKey,
        'signature' => $signature
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode === 200;
}

function generateCloudinaryUrl($publicId, $options = []) {
    $cloudName = CloudinaryConfig::getCloudName();
    $baseUrl = "https://res.cloudinary.com/{$cloudName}/image/upload";
    
    $transformations = [];
    if (isset($options['width'])) $transformations[] = "w_{$options['width']}";
    if (isset($options['height'])) $transformations[] = "h_{$options['height']}";
    if (isset($options['crop'])) $transformations[] = "c_{$options['crop']}";
    if (isset($options['quality'])) $transformations[] = "q_{$options['quality']}";
    if (isset($options['format'])) $transformations[] = "f_{$options['format']}";
    
    $transformString = implode(',', $transformations);
    
    if ($transformString) {
        return "{$baseUrl}/{$transformString}/{$publicId}";
    } else {
        return "{$baseUrl}/{$publicId}";
    }
}
?>
