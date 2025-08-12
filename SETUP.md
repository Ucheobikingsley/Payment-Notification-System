# 🚀 Quick Setup Guide

## ⚡ 5-Minute Setup

### 1. **Clone & Install**

```bash
git clone <repository-url>
cd payment_notifier
composer install
npm install
```

### 2. **Environment Setup**

```bash
cp .env.example .env
php artisan key:generate
```

### 3. **Database Setup**

```bash
php artisan migrate
php artisan db:seed
```

### 4. **Start Services**

```bash
# Terminal 1: Laravel
php artisan serve

# Terminal 2: Queue Worker
php artisan queue:work

# Terminal 3: WebSocket Server
php artisan reverb:start --host=127.0.0.1 --port=8081

# Terminal 4: Frontend (Optional)
npm run dev
```

### 5. **Access Application**

- **URL**: http://localhost:8000
- **Admin**: `admin@example.com` / `password`
- **User**: `user1@example.com` / `password`

## 🔑 Default Users

| Email               | Password   | Role  | Capabilities                      |
| ------------------- | ---------- | ----- | --------------------------------- |
| `admin@example.com` | `password` | Admin | Initiate payments, view all users |
| `john@example.com`  | `password` | User  | View balance, receive payments    |
| `jane@example.com`  | `password` | User  | View balance, receive payments    |

## 🧪 Test the System

1. **Login as Admin**
2. **Send Payment** to another user
3. **Login as Recipient** in another browser
4. **Watch Real-time Update** - balance should update instantly!

## 🐛 Common Issues

- **WebSocket not working?** Check if Reverb server is running on port 8081
- **Events not received?** Clear config cache: `php artisan config:clear`
- **Redis errors?** Install Redis or use Docker: `docker run -d -p 6379:6379 redis:alpine`

## 📚 Full Documentation

See [README.md](README.md) for complete documentation.
