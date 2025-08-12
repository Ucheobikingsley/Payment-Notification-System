# 🚀 Payment Notification System

A real-time payment notification system built with Laravel 11, Vue.js 3, and WebSockets using Laravel Reverb. This system allows administrators to initiate payments and users to receive real-time balance updates.

## 📋 Table of Contents

- [Features](#-features)
- [System Architecture](#-system-architecture)
- [Prerequisites](#-prerequisites)
- [Installation & Setup](#-installation--setup)
- [Configuration](#-configuration)
- [Running the Application](#-running-the-application)
- [How It Works](#-how-it-works)
- [User Roles & Permissions](#-user-roles--permissions)
- [API Endpoints](#-api-endpoints)
- [Troubleshooting](#-troubleshooting)
- [Testing](#-testing)

## ✨ Features

- **Real-time Payment Updates**: Instant WebSocket notifications when payment status changes
- **Role-based Access Control**: Admin users can initiate payments, regular users view their balance
- **WebSocket Integration**: Laravel Reverb for real-time communication
- **Responsive UI**: Modern Vue.js 3 interface with Tailwind CSS
- **Payment Simulation**: Test payment processing with randomized results
- **Balance Tracking**: Real-time balance updates for all users
- **Transaction History**: View recent payment transactions

## 🏗️ System Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Laravel       │    │   Reverb        │
│   (Vue.js)     │◄──►│   Backend       │◄──►│   WebSocket     │
│                 │    │                 │    │   Server        │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   WebSocket     │    │   Event         │    │   Redis         │
│   Connection    │    │   Broadcasting  │    │   Queue         │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

### **Components:**

- **Frontend**: Vue.js 3 SPA with real-time WebSocket updates
- **Backend**: Laravel 11 API with event broadcasting
- **WebSocket**: Laravel Reverb server for real-time communication
- **Database**: SQLite (development) / MySQL (production)
- **Queue**: Redis-backed queue system for notifications

## 📋 Prerequisites

- **PHP**: 8.2 or higher
- **Composer**: Latest version
- **Node.js**: 18 or higher
- **npm/yarn**: Package manager
- **Docker**: For Redis (optional)
- **Git**: Version control

## 🚀 Installation & Setup

### 1. Clone the Repository

```bash
git clone <repository-url>
cd payment_notifier
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Install Node.js Dependencies

```bash
npm install
```

### 4. Environment Setup

```bash
cp .env.example .env
```

Edit `.env` file with your configuration:

```env
APP_NAME="Payment Notifier"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# Broadcasting
BROADCAST_CONNECTION=reverb

# Reverb Configuration
REVERB_APP_ID=168755
REVERB_APP_KEY=v63xy0qbwiwgkcnq2r4a
REVERB_APP_SECRET=srgttjooocxanb1fut6z
REVERB_HOST=localhost
REVERB_PORT=8081
REVERB_SCHEME=http

# Redis Configuration
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_DB=0

# Queue
QUEUE_CONNECTION=redis
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Run Database Migrations

```bash
php artisan migrate
```

### 7. Seed the Database

```bash
php artisan db:seed
```

### 8. Build Frontend Assets

```bash
npm run build
```

## ⚙️ Configuration

### **Reverb WebSocket Server**

The system uses Laravel Reverb for real-time WebSocket communication.

**Start Reverb Server:**

```bash
php artisan reverb:start --host=127.0.0.1 --port=8081
```

**Configuration Files:**

- `config/broadcasting.php` - Broadcasting connections
- `config/reverb.php` - Reverb server configuration
- `routes/channels.php` - WebSocket channel authorization

### **Redis Setup**

Redis is used for the queue system and WebSocket scaling.

**Using Docker:**

```bash
docker run -d --name redis -p 6379:6379 redis:alpine
```

**Using Local Installation:**

```bash
# Windows: Download Redis from https://github.com/microsoftarchive/redis/releases
# macOS: brew install redis
# Linux: sudo apt-get install redis-server
```

### **Frontend Configuration**

The Vue.js frontend is configured in `resources/js/bootstrap.js`:

- WebSocket connection to Reverb server
- CSRF token handling
- Event listener setup

## 🏃‍♂️ Running the Application

### **1. Start the Backend**

```bash
# Start Laravel development server
php artisan serve

# Start queue worker (in separate terminal)
php artisan queue:work

# Start Reverb WebSocket server (in separate terminal)
php artisan reverb:start --host=127.0.0.1 --port=8081
```

### **2. Start the Frontend**

```bash
# Development mode with hot reload
npm run dev

# Or build and serve
npm run build
```

### **3. Access the Application**

- **Main Application**: http://localhost:8000
- **WebSocket Server**: ws://localhost:8081

## 🔄 How It Works

### **Payment Flow:**

1. **Admin Initiates Payment**: Admin user selects recipient and amount
2. **Payment Processing**: System simulates payment processing
3. **Event Broadcasting**: `PaymentStatusChanged` event is dispatched
4. **WebSocket Notification**: Event is broadcast to all connected clients
5. **Real-time Update**: Recipient's balance updates instantly
6. **UI Refresh**: Frontend reflects new balance and transaction

### **WebSocket Communication:**

1. **Connection**: Frontend connects to Reverb server via Laravel Echo
2. **Channel Subscription**: Users subscribe to `payments` channel
3. **Event Listening**: Frontend listens for `payment.status.changed` events
4. **Real-time Updates**: Events trigger immediate UI updates

### **Event Broadcasting:**

```php
// PaymentStatusChanged event
class PaymentStatusChanged implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [new Channel('payments')];
    }

    public function broadcastAs(): string
    {
        return 'payment.status.changed';
    }
}
```

## 👥 User Roles & Permissions

### **Admin Users**

- **Capabilities:**
    - Initiate payments to any user
    - View all users and their balances
    - Access payment history for all users
    - Manage system settings

- **Default Admin:**
    ```
    Email: admin@example.com
    Password: password
    Role: Administrator
    ```

### **Regular Users**

- **Capabilities:**
    - View own balance
    - See latest transaction
    - Receive real-time balance updates
    - Cannot initiate payments

- **Default Users:**

    ```
    Email: jane@example.com
    Password: password
    Role: Regular User

    Email: john@example.com
    Password: password
    Role: Regular User
    ```

## 🌐 API Endpoints

### **Authentication Required Endpoints**

#### **User Information**

```http
GET /api/payments/user-info
```

Returns current user's balance and latest transaction.

#### **Admin Payment Processing**

```http
POST /api/admin/payments/process
```

**Admin Only**: Initiate a payment to another user.

**Request Body:**

```json
{
    "recipient_id": 2,
    "amount": 100.0,
    "description": "Payment for services"
}
```

#### **User Management (Admin Only)**

```http
GET /api/admin/users/balances
```

Returns all users with their current balances.

```http
GET /api/admin/users/{userId}/payments
```

Returns payment history for a specific user.

### **Public Endpoints**

```http
GET /csrf-token
```

Returns CSRF token for AJAX requests.

## 🔧 Troubleshooting

### **Common Issues & Solutions**

#### **1. WebSocket Connection Failed**

**Symptoms:**

- Frontend shows "WebSocket connection failed"
- No real-time updates

**Solutions:**

```bash
# Check if Reverb server is running
netstat -an | findstr :8081

# Restart Reverb server
php artisan reverb:start --host=127.0.0.1 --port=8081

# Clear configuration cache
php artisan config:clear
```

#### **2. Events Not Broadcasting**

**Symptoms:**

- Backend logs show events dispatched
- Frontend not receiving events

**Solutions:**

```bash
# Check broadcasting configuration
php artisan config:show broadcasting.default

# Verify Reverb server configuration
php artisan config:show reverb

# Check queue worker
php artisan queue:work
```

#### **3. Redis Connection Issues**

**Symptoms:**

- "Class Redis not found" errors
- Queue jobs failing

**Solutions:**

```bash
# Install Redis extension
pecl install redis

# Or use Predis (already configured)
composer require predis/predis

# Clear configuration cache
php artisan config:clear
```

### **Debug Commands**

```bash
# Test WebSocket event
php artisan test:websocket "Test message"

# Check broadcasting configuration
php artisan config:show broadcasting

# View application logs
tail -f storage/logs/laravel.log

# Test queue system
php artisan queue:work --once
```

## 🧪 Testing

### **Manual Testing**

1. **Login as Admin**: Use `admin@example.com`
2. **Initiate Payment**: Send payment to another user
3. **Login as Recipient**: Use recipient's credentials
4. **Verify Real-time Update**: Check if balance updates instantly

### **Automated Testing**

```bash
# Run PHP tests
php artisan test

# Run specific test
php artisan test --filter=PaymentServiceTest
```

### **WebSocket Testing**

```bash
# Test event broadcasting
php artisan test:websocket "Hello WebSocket!"

# Check browser console for event reception
```

## 📁 Project Structure

```
payment_notifier/
├── app/
│   ├── Events/
│   │   ├── PaymentStatusChanged.php      # Payment event broadcasting
│   │   └── TestWebSocketEvent.php        # Test event
│   ├── Http/Controllers/
│   │   └── PaymentController.php         # Payment API endpoints
│   ├── Models/
│   │   ├── User.php                      # User model with roles
│   │   └── Payment.php                   # Payment model
│   └── Services/
│       └── PaymentService.php            # Payment processing logic
├── config/
│   ├── broadcasting.php                  # Broadcasting configuration
│   └── reverb.php                        # Reverb server config
├── resources/js/
│   ├── components/
│   │   └── BillingDashboard.vue         # Main Vue component
│   └── bootstrap.js                      # Echo configuration
├── routes/
│   ├── api.php                           # API routes
│   ├── channels.php                      # WebSocket channels
│   └── web.php                           # Web routes
└── database/
    ├── migrations/                       # Database schema
    └── seeders/                          # Sample data
```

## 🚀 Deployment

### **Production Considerations**

1. **Environment Variables**: Set `APP_ENV=production`
2. **Database**: Use MySQL/PostgreSQL instead of SQLite
3. **Redis**: Configure production Redis instance
4. **WebSocket**: Use production Reverb server or Pusher
5. **SSL**: Enable HTTPS for secure WebSocket connections

### **Environment Variables**

```env
APP_ENV=production
APP_DEBUG=false
BROADCAST_CONNECTION=reverb
REVERB_HOST=your-reverb-server.com
REVERB_PORT=443
REVERB_SCHEME=https
```

## 📞 Support

For issues and questions:

1. Check the troubleshooting section
2. Review Laravel and Reverb documentation
3. Check application logs in `storage/logs/`
4. Verify WebSocket connection in browser console

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

**Happy Coding! 🎉**
