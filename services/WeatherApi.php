<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Weather API Wrapper
 * Version: 1.0.0
 * 
 * This file provides a wrapper for the OpenWeatherMap API
 * to get weather data for sports events.
 */

class WeatherApi {
    
    /**
     * @var string API base URL
     */
    private $baseUrl;
    
    /**
     * @var string API key
     */
    private $apiKey;
    
    /**
     * @var string Units (imperial, metric, standard)
     */
    private $units;
    
    /**
     * @var int Cache TTL in seconds
     */
    private $cacheTTL = 1800; // 30 minutes
    
    /**
     * @var bool Enable caching
     */
    private $cachingEnabled = true;
    
    /**
     * @var array Rate limit tracking
     */
    private $rateLimit = [
        'remaining' => 60,
        'reset' => 0
    ];
    
    /**
     * @var array Cache for weather data
     */
    private $cache = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Load configuration
        $this->baseUrl = defined('WEATHER_API_BASE_URL') 
            ? WEATHER_API_BASE_URL 
            : 'https://api.openweathermap.org/data/2.5';
        
        $this->apiKey = defined('WEATHER_API_KEY') 
            ? WEATHER_API_KEY 
            : '';
        
        $this->units = defined('WEATHER_API_UNITS') 
            ? WEATHER_API_UNITS 
            : 'imperial';
        
        // Set cache TTL from config
        if (defined('API_CACHE_WEATHER_TTL')) {
            $this->cacheTTL = API_CACHE_WEATHER_TTL;
        }
        
        // Disable caching if configured
        if (defined('API_CACHE_ENABLED')) {
            $this->cachingEnabled = API_CACHE_ENABLED;
        }
    }
    
    /**
     * Get current weather for a location
     * 
     * @param string|array $location City name or coordinates [lat, lon]
     * @param array $options Additional options
     * @return array Weather data
     */
    public function getCurrentWeather($location, $options = []) {
        $cacheKey = $this->getCacheKey('current', $location, $options);
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Determine location parameter
        if (is_array($location) && isset($location[0], $location[1])) {
            $params = [
                'lat' => $location[0],
                'lon' => $location[1]
            ];
        } else {
            $params = [
                'q' => $location
            ];
        }
        
        // Add options
        if (isset($options['lang'])) {
            $params['lang'] = $options['lang'];
        }
        
        $params['units'] = $options['units'] ?? $this->units;
        
        // Make API request
        $response = $this->makeRequest('/weather', $params);
        
        if ($response && isset($response['data'])) {
            $processedData = $this->processWeatherData($response['data']);
            
            // Cache result
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processedData);
            }
            
            return $processedData;
        }
        
        return ['error' => 'Failed to fetch weather data'];
    }
    
    /**
     * Get weather forecast for a location
     * 
     * @param string|array $location City name or coordinates [lat, lon]
     * @param array $options Additional options
     * @return array Forecast data
     */
    public function getForecast($location, $options = []) {
        $cacheKey = $this->getCacheKey('forecast', $location, $options);
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Determine location parameter
        if (is_array($location) && isset($location[0], $location[1])) {
            $params = [
                'lat' => $location[0],
                'lon' => $location[1]
            ];
        } else {
            $params = [
                'q' => $location
            ];
        }
        
        // Add options
        if (isset($options['cnt'])) {
            $params['cnt'] = $options['cnt'];
        }
        
        $params['units'] = $options['units'] ?? $this->units;
        
        // Make API request
        $response = $this->makeRequest('/forecast', $params);
        
        if ($response && isset($response['data'])) {
            $processedData = $this->processForecastData($response['data']);
            
            // Cache result
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processedData);
            }
            
            return $processedData;
        }
        
        return ['error' => 'Failed to fetch forecast data'];
    }
    
    /**
     * Get hourly forecast for a location
     * 
     * @param string|array $location City name or coordinates [lat, lon]
     * @param array $options Additional options
     * @return array Hourly forecast data
     */
    public function getHourlyForecast($location, $options = []) {
        // OpenWeatherMap free tier doesn't support hourly forecast endpoint
        // Use 3-hour forecast with hourly data extracted
        $forecast = $this->getForecast($location, $options);
        
        if (isset($forecast['error'])) {
            return $forecast;
        }
        
        // Extract hourly data from forecast
        $hourly = [];
        if (isset($forecast['list'])) {
            foreach ($forecast['list'] as $item) {
                $hourly[] = [
                    'dt' => $item['dt'],
                    'dt_txt' => $item['dt_txt'],
                    'temp' => $item['main']['temp'],
                    'feels_like' => $item['main']['feels_like'],
                    'temp_min' => $item['main']['temp_min'],
                    'temp_max' => $item['main']['temp_max'],
                    'pressure' => $item['main']['pressure'],
                    'humidity' => $item['main']['humidity'],
                    'weather' => $item['weather'][0] ?? [],
                    'wind_speed' => $item['wind']['speed'] ?? 0,
                    'wind_deg' => $item['wind']['deg'] ?? 0,
                    'clouds' => $item['clouds']['all'] ?? 0,
                    'pop' => $item['pop'] ?? 0, // Probability of precipitation
                    'rain' => $item['rain']['3h'] ?? 0,
                    'snow' => $item['snow']['3h'] ?? 0
                ];
            }
        }
        
        return [
            'city' => $forecast['city'] ?? [],
            'hourly' => $hourly
        ];
    }
    
    /**
     * Get weather for a specific time
     * 
     * @param string|array $location City name or coordinates [lat, lon]
     * @param string $datetime Date/time to get weather for
     * @param array $options Additional options
     * @return array Weather data for specific time
     */
    public function getWeatherForTime($location, $datetime, $options = []) {
        // Get forecast and find closest time
        $forecast = $this->getForecast($location, $options);
        
        if (isset($forecast['error'])) {
            return $forecast;
        }
        
        $targetTime = strtotime($datetime);
        $closest = null;
        $closestDiff = PHP_INT_MAX;
        
        if (isset($forecast['list'])) {
            foreach ($forecast['list'] as $item) {
                $itemTime = strtotime($item['dt_txt']);
                $diff = abs($targetTime - $itemTime);
                
                if ($diff < $closestDiff) {
                    $closestDiff = $diff;
                    $closest = $item;
                }
            }
        }
        
        if ($closest) {
            return $this->processWeatherData($closest);
        }
        
        return ['error' => 'No forecast data available for this time'];
    }
    
    /**
     * Process current weather data
     * 
     * @param array $data Raw weather data
     * @return array Processed weather data
     */
    private function processWeatherData($data) {
        $processed = [
            'location' => [
                'name' => $data['name'] ?? null,
                'country' => $data['sys']['country'] ?? null,
                'latitude' => $data['coord']['lat'] ?? null,
                'longitude' => $data['coord']['lon'] ?? null,
                'timezone' => $data['timezone'] ?? 0
            ],
            'weather' => [
                'main' => $data['weather'][0]['main'] ?? null,
                'description' => $data['weather'][0]['description'] ?? null,
                'icon' => $data['weather'][0]['icon'] ?? null
            ],
            'temperature' => [
                'current' => $data['main']['temp'] ?? null,
                'feels_like' => $data['main']['feels_like'] ?? null,
                'min' => $data['main']['temp_min'] ?? null,
                'max' => $data['main']['temp_max'] ?? null
            ],
            'pressure' => $data['main']['pressure'] ?? null,
            'humidity' => $data['main']['humidity'] ?? null,
            'visibility' => $data['visibility'] ?? null,
            'wind' => [
                'speed' => $data['wind']['speed'] ?? 0,
                'deg' => $data['wind']['deg'] ?? 0,
                'gust' => $data['wind']['gust'] ?? null
            ],
            'clouds' => $data['clouds']['all'] ?? 0,
            'rain' => [
                '1h' => $data['rain']['1h'] ?? 0,
                '3h' => $data['rain']['3h'] ?? 0
            ],
            'snow' => [
                '1h' => $data['snow']['1h'] ?? 0,
                '3h' => $data['snow']['3h'] ?? 0
            ],
            'sunrise' => $data['sys']['sunrise'] ?? null,
            'sunset' => $data['sys']['sunset'] ?? null,
            'dt' => $data['dt'] ?? null
        ];
        
        // Add sport-friendly conditions
        $processed['conditions'] = $this->getWeatherConditions($processed);
        
        return $processed;
    }
    
    /**
     * Process forecast data
     * 
     * @param array $data Raw forecast data
     * @return array Processed forecast data
     */
    private function processForecastData($data) {
        $processed = [
            'city' => [
                'name' => $data['city']['name'] ?? null,
                'country' => $data['city']['country'] ?? null,
                'latitude' => $data['city']['coord']['lat'] ?? null,
                'longitude' => $data['city']['coord']['lon'] ?? null,
                'timezone' => $data['city']['timezone'] ?? 0
            ],
            'cnt' => $data['cnt'] ?? 0,
            'list' => []
        ];
        
        if (isset($data['list']) && is_array($data['list'])) {
            foreach ($data['list'] as $item) {
                $processed['list'][] = $this->processWeatherData($item);
            }
        }
        
        return $processed;
    }
    
    /**
     * Get weather conditions for sports
     * 
     * @param array $weather Processed weather data
     * @return array Sport-friendly conditions
     */
    private function getWeatherConditions($weather) {
        $conditions = [
            'is_extreme' => false,
            'is_indoor' => false,
            'is_rainy' => false,
            'is_snowy' => false,
            'is_windy' => false,
            'is_hot' => false,
            'is_cold' => false,
            'condition_type' => 'clear'
        ];
        
        // Temperature extremes
        $temp = $weather['temperature']['current'] ?? null;
        if ($temp !== null) {
            if ($temp < -5) {
                $conditions['is_cold'] = true;
                $conditions['is_extreme'] = true;
                $conditions['condition_type'] = 'extreme_cold';
            } elseif ($temp > 35) {
                $conditions['is_hot'] = true;
                $conditions['is_extreme'] = true;
                $conditions['condition_type'] = 'extreme_heat';
            } elseif ($temp < 5) {
                $conditions['is_cold'] = true;
                $conditions['condition_type'] = 'cold';
            } elseif ($temp > 30) {
                $conditions['is_hot'] = true;
                $conditions['condition_type'] = 'hot';
            }
        }
        
        // Weather conditions
        $main = $weather['weather']['main'] ?? null;
        if ($main) {
            switch ($main) {
                case 'Rain':
                case 'Drizzle':
                    $conditions['is_rainy'] = true;
                    $conditions['condition_type'] = 'rainy';
                    break;
                case 'Snow':
                    $conditions['is_snowy'] = true;
                    $conditions['condition_type'] = 'snowy';
                    break;
                case 'Thunderstorm':
                    $conditions['is_rainy'] = true;
                    $conditions['is_extreme'] = true;
                    $conditions['condition_type'] = 'storm';
                    break;
                case 'Fog':
                case 'Mist':
                    $conditions['condition_type'] = 'foggy';
                    break;
                case 'Clear':
                    $conditions['condition_type'] = 'clear';
                    break;
                case 'Clouds':
                    $conditions['condition_type'] = 'cloudy';
                    break;
            }
        }
        
        // Wind
        $windSpeed = $weather['wind']['speed'] ?? 0;
        if ($windSpeed > 20) {
            $conditions['is_windy'] = true;
            if ($windSpeed > 30) {
                $conditions['is_extreme'] = true;
                $conditions['condition_type'] = 'extreme_wind';
            } else {
                $conditions['condition_type'] = 'windy';
            }
        }
        
        return $conditions;
    }
    
    /**
     * Make API request
     * 
     * @param string $endpoint API endpoint
     * @param array $params Query parameters
     * @return array Response data
     */
    private function makeRequest($endpoint, $params = []) {
        // Check API key
        if (empty($this->apiKey)) {
            logMessage('Weather API key is not set', 'error');
            return ['error' => 'API key is not configured'];
        }
        
        // Check rate limit
        if (!$this->checkRateLimit()) {
            return ['error' => 'Rate limit exceeded'];
        }
        
        // Build URL
        $params['appid'] = $this->apiKey;
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);
        
        // Make request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Update rate limit tracking
        $this->updateRateLimit($httpCode);
        
        // Log API usage
        $this->logApiUsage($endpoint, $httpCode, $error);
        
        // Handle response
        if ($error) {
            logMessage('Weather API error: ' . $error, 'error');
            return ['error' => 'Request failed: ' . $error];
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($httpCode === 401) {
                $errorMsg = 'Invalid API key';
            } elseif ($httpCode === 429) {
                $errorMsg = 'Rate limit exceeded';
            } elseif ($httpCode === 404) {
                $errorMsg = 'Location not found';
            }
            logMessage('Weather API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            logMessage('Weather API invalid response', 'error');
            return ['error' => 'Invalid response format'];
        }
        
        // Check for API error
        if (isset($data['cod']) && $data['cod'] !== 200) {
            $errorMsg = $data['message'] ?? 'Unknown error';
            logMessage('Weather API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        return ['data' => $data];
    }
    
    /**
     * Check rate limit
     * 
     * @return bool Whether request is allowed
     */
    private function checkRateLimit() {
        // OpenWeatherMap free tier: 60 calls per minute
        $maxRequests = defined('WEATHER_API_MAX_REQUESTS_PER_MINUTE') 
            ? WEATHER_API_MAX_REQUESTS_PER_MINUTE 
            : 60;
        
        if ($this->rateLimit['remaining'] <= 0) {
            $resetTime = $this->rateLimit['reset'];
            if (time() < $resetTime) {
                return false;
            }
            // Reset rate limit
            $this->rateLimit['remaining'] = $maxRequests;
            $this->rateLimit['reset'] = time() + 60;
        }
        return true;
    }
    
    /**
     * Update rate limit tracking
     * 
     * @param int $httpCode HTTP response code
     * @return void
     */
    private function updateRateLimit($httpCode) {
        if ($httpCode === 429) {
            $this->rateLimit['remaining'] = 0;
            $this->rateLimit['reset'] = time() + 60;
        } elseif ($httpCode < 400) {
            $this->rateLimit['remaining']--;
        }
    }
    
    /**
     * Log API usage
     * 
     * @param string $endpoint API endpoint
     * @param int $httpCode HTTP response code
     * @param string $error Error message
     * @return void
     */
    private function logApiUsage($endpoint, $httpCode, $error = '') {
        $status = ($httpCode >= 200 && $httpCode < 300) ? 'success' : 'error';
        
        if (function_exists('logApiUsage')) {
            logApiUsage(
                'weather',
                $endpoint,
                $httpCode,
                0,
                $status,
                $error ?: null
            );
        } else {
            // Fallback logging
            $logEntry = date('Y-m-d H:i:s') . " | weather | {$endpoint} | {$httpCode} | {$status}\n";
            error_log($logEntry, 3, __DIR__ . '/../logs/api-usage.log');
        }
    }
    
    /**
     * Get cache key
     * 
     * @param string $type Cache type
     * @param string|array $location Location
     * @param array $options Options
     * @return string Cache key
     */
    private function getCacheKey($type, $location, $options) {
        $locationStr = is_array($location) ? implode(',', $location) : $location;
        $optionsStr = http_build_query($options);
        return 'weather_' . $type . '_' . md5($locationStr . '_' . $optionsStr);
    }
    
    /**
     * Get cache data
     * 
     * @param string $key Cache key
     * @return mixed|null Cached data
     */
    private function getCache($key) {
        $cacheFile = $this->getCacheFilePath($key);
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $data = file_get_contents($cacheFile);
        $cached = json_decode($data, true);
        
        if (!$cached) {
            return null;
        }
        
        if (time() - $cached['timestamp'] > $this->cacheTTL) {
            return null;
        }
        
        return $cached['data'];
    }
    
    /**
     * Set cache data
     * 
     * @param string $key Cache key
     * @param mixed $data Data to cache
     * @return bool Success
     */
    private function setCache($key, $data) {
        $cacheFile = $this->getCacheFilePath($key);
        $cacheData = [
            'data' => $data,
            'timestamp' => time()
        ];
        
        return file_put_contents($cacheFile, json_encode($cacheData)) !== false;
    }
    
    /**
     * Get cache file path
     * 
     * @param string $key Cache key
     * @return string Cache file path
     */
    private function getCacheFilePath($key) {
        $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : __DIR__ . '/../cache/';
        $filename = 'weather_' . md5($key) . '.json';
        return $cacheDir . $filename;
    }
    
    /**
     * Clear cache for a specific key or all
     * 
     * @param string|null $key Specific cache key or null for all
     * @return bool Success
     */
    public function clearCache($key = null) {
        if ($key === null) {
            $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : __DIR__ . '/../cache/';
            $pattern = $cacheDir . 'weather_*.json';
            $files = glob($pattern);
            foreach ($files as $file) {
                unlink($file);
            }
            return true;
        }
        
        $cacheFile = $this->getCacheFilePath($key);
        if (file_exists($cacheFile)) {
            return unlink($cacheFile);
        }
        return false;
    }
    
    /**
     * Get rate limit status
     * 
     * @return array Rate limit information
     */
    public function getRateLimitStatus() {
        return [
            'remaining' => $this->rateLimit['remaining'],
            'reset' => date('Y-m-d H:i:s', $this->rateLimit['reset']),
            'reset_timestamp' => $this->rateLimit['reset']
        ];
    }
    
    /**
     * Check if weather conditions are suitable for outdoor sports
     * 
     * @param array $weather Weather data
     * @return array Suitability assessment
     */
    public function checkSuitability($weather) {
        if (isset($weather['error'])) {
            return ['suitable' => false, 'reason' => 'Weather data unavailable'];
        }
        
        $conditions = $weather['conditions'] ?? [];
        $unsuitableReasons = [];
        
        // Check for extreme conditions
        if ($conditions['is_extreme'] ?? false) {
            $unsuitableReasons[] = 'Extreme weather conditions';
        }
        
        // Check for precipitation
        if ($conditions['is_rainy'] ?? false) {
            $unsuitableReasons[] = 'Rain expected';
        }
        
        if ($conditions['is_snowy'] ?? false) {
            $unsuitableReasons[] = 'Snow expected';
        }
        
        // Check for wind
        if ($conditions['is_windy'] ?? false) {
            $unsuitableReasons[] = 'Strong winds';
        }
        
        // Check for temperature extremes
        if ($conditions['is_hot'] ?? false) {
            $unsuitableReasons[] = 'Extreme heat';
        }
        
        if ($conditions['is_cold'] ?? false) {
            $unsuitableReasons[] = 'Extreme cold';
        }
        
        return [
            'suitable' => empty($unsuitableReasons),
            'reasons' => $unsuitableReasons,
            'severity' => count($unsuitableReasons) >= 2 ? 'high' : 
                         (count($unsuitableReasons) >= 1 ? 'medium' : 'low')
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$weatherApi = new WeatherApi();

// Get current weather for a city
$weather = $weatherApi->getCurrentWeather('New York', [
    'units' => 'imperial'
]);

print_r($weather);

// Get forecast for a stadium location (coordinates)
$forecast = $weatherApi->getForecast([40.7128, -74.0060], [
    'cnt' => 5,
    'units' => 'metric'
]);

print_r($forecast);

// Check suitability for outdoor sports
$suitability = $weatherApi->checkSuitability($weather);
print_r($suitability);
*/