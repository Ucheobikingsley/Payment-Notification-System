# ⚙️ Configuration Reference

## 🔧 Environment Variables

### **Application Settings**

```env
APP_NAME="Payment Notifier"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_KEY=base64:your-generated-key
```

### **Database Configuration**

```env
# SQLite (Development)
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# MySQL (Production)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=payment_notifier
DB_USERNAME=root
DB_PASSWORD=
```

### **Broadcasting Configuration**

```env
# Reverb (Recommended)
BROADCAST_CONNECTION=reverb

# Alternative: Pusher
# BROADCAST_CONNECTION=pusher
```

### **Reverb WebSocket Server**

```env
REVERB_APP_ID=168755
REVERB_APP_KEY=v63xy0qbwiwgkcnq2r4a
REVERB_APP_SECRET=srgttjooocxanb1fut6z
REVERB_HOST=localhost
REVERB_PORT=8081
REVERB_SCHEME=http
```

### **Redis Configuration**

```env
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_DB=0
REDIS_QUEUE=default
```

### **Queue Configuration**

```env
QUEUE_CONNECTION=redis
QUEUE_FAILED_DRIVER=database-uuids
```

## 📁 Configuration Files

### **1. Broadcasting (`config/broadcasting.php`)**

```php
'default' => env('BROADCAST_CONNECTION', 'reverb'),

'connections' => [
    'reverb' => [
        'driver' => 'reverb',
        'key' => env('REVERB_APP_KEY'),
        'secret' => env('REVERB_APP_SECRET'),
        'app_id' => env('REVERB_APP_ID'),
        'options' => [
            'host' => env('REVERB_HOST'),
            'port' => env('REVERB_PORT', 8081),
            'scheme' => env('REVERB_SCHEME', 'http'),
            'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
        ],
    ],
],
```

### **2. Reverb Server (`config/reverb.php`)**

```php
'servers' => [
    'reverb' => [
        'host' => env('REVERB_SERVER_HOST', '0.0.0.0'),
        'port' => env('REVERB_PORT', 8081),
        'hostname' => env('REVERB_HOST'),
    ],
],

'apps' => [
    'provider' => 'config',
    'apps' => [
        [
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 8081),
                'scheme' => env('REVERB_SCHEME', 'http'),
            ],
        ],
    ],
],
```

### **3. WebSocket Channels (`routes/channels.php`)**

```php
// Public payments channel - accessible by all authenticated users
Broadcast::channel('payments', function ($user) {
    return true;
});

// Private user channels - users can only access their own
Broadcast::channel('user.{userId}', function ($user, $userId) {
    if ($user->is_admin) {
        return true; // Admins can access any channel
    }
    return (int) $user->id === (int) $userId;
});
```

### **4. Frontend Echo (`resources/js/bootstrap.js`)**

```javascript
window.Echo = new Echo({
    broadcaster: 'pusher', // Compatible with Reverb
    key: reverbKey,
    wsHost: reverbHost,
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: false,
    encrypted: false,
    authEndpoint: '/broadcasting/auth',
    auth: {
        headers: {
            'X-CSRF-TOKEN': finalCsrfToken || '',
        },
    },
});
```

## 🚀 Production Configuration

### **Environment Variables**

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=your-db-host
DB_DATABASE=payment_notifier
DB_USERNAME=your-db-user
DB_PASSWORD=your-db-password

# Reverb
REVERB_HOST=your-reverb-server.com
REVERB_PORT=443
REVERB_SCHEME=https

# Redis
REDIS_HOST=your-redis-host
REDIS_PASSWORD=your-redis-password
```

### **SSL Configuration**

```env
REVERB_SCHEME=https
REVERB_PORT=443
```

### **Security Headers**

```php
// In App\Http\Middleware\TrustProxies.php
protected $proxies = '*';
protected $headers = [
    Request::HEADER_X_FORWARDED_FOR => 'FOR',
    Request::HEADER_X_FORWARDED_HOST => 'FOR',
    Request::HEADER_X_FORWARDED_PORT => 'FOR',
    Request::HEADER_X_FORWARDED_PROTO => 'FOR',
];
```

## 🔒 Security Configuration

### **CSRF Protection**

```php
// In routes/web.php
Broadcast::routes(['middleware' => ['web', 'auth']]);

// In resources/js/bootstrap.js
auth: {
    headers: {
        'X-CSRF-TOKEN': finalCsrfToken || '',
    },
},
```

### **Channel Authorization**

```php
// Private channels require authentication
Broadcast::channel('payments', function ($user) {
    return auth()->check(); // Must be authenticated
});

// User-specific channels
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return $user->is_admin || (int) $user->id === (int) $userId;
});
```

### **Rate Limiting**

```php
// In routes/api.php
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('/admin/payments/process', [PaymentController::class, 'processPayment']);
});
```

## 📊 Monitoring Configuration

### **Logging**

```env
LOG_CHANNEL=stack
LOG_LEVEL=info
LOG_STACK=single
```

### **Queue Monitoring**

```env
QUEUE_FAILED_DRIVER=database-uuids
QUEUE_FAILED_TABLE=failed_jobs
```

### **WebSocket Monitoring**

```php
// In config/reverb.php
'pulse_ingest_interval' => env('REVERB_PULSE_INGEST_INTERVAL', 15),
'telescope_ingest_interval' => env('REVERB_TELESCOPE_INGEST_INTERVAL', 15),
```

## 🔧 Troubleshooting Configuration

### **Check Current Configuration**

```bash
# View all broadcasting config
php artisan config:show broadcasting

# View Reverb config
php artisan config:show reverb

# View database config
php artisan config:show database
```

### **Clear Configuration Cache**

```bash
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

### **Test Configuration**

```bash
# Test WebSocket event
php artisan test:websocket "Test message"

# Test database connection
php artisan tinker --execute="DB::connection()->getPdo();"

# Test Redis connection
php artisan tinker --execute="Redis::ping();"
```

## 📝 Configuration Best Practices

1. **Environment-specific**: Use `.env` files for different environments
2. **Security**: Never commit sensitive credentials to version control
3. **Validation**: Validate configuration values on application startup
4. **Monitoring**: Log configuration changes and errors
5. **Backup**: Keep backup copies of production configurations
6. **Documentation**: Document all configuration options and their purposes
