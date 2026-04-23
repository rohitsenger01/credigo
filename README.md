# Credigo - AI-Powered Loan Approval System

A full-stack loan approval and prediction platform inspired by mPokket, featuring AI-powered credit scoring, instant loan approval, and comprehensive loan management.

## Features

### Core Features
- **User Authentication**: JWT-based auth with email/phone OTP verification
- **KYC Verification**: Upload Aadhaar/PAN with admin approval workflow
- **Loan Application**: Apply for loans ₹500 - ₹50,000 with instant AI approval
- **AI Credit Scoring**: ML-powered risk assessment (300-900 score range)
- **EMI Calculator**: Dynamic calculation with amortization schedule
- **Virtual Wallet**: Track loan disbursements and repayments
- **Repayment System**: EMI schedule with late fee logic
- **Admin Dashboard**: Analytics, fraud detection, and user management
- **AI Chat Assistant**: Rule-based and OpenAI-powered support bot

## Tech Stack

### Backend (Laravel)
- PHP 8.0+ with Laravel 8.x
- Laravel Sanctum for API authentication
- MySQL database
- RESTful API architecture

### Frontend (Next.js)
- React 18 with TypeScript
- Next.js 14
- Tailwind CSS for styling
- Zustand for state management
- Axios for API calls

### AI/ML (Python)
- Flask API for ML predictions
- scikit-learn for model training
- Random Forest & Gradient Boosting algorithms

## Project Structure

```
CREDIGO/
├── backend/              # Laravel PHP Backend
│   ├── app/
│   │   ├── Http/Controllers/Api/  # API Controllers
│   │   └── Models/                # Eloquent Models
│   ├── database/migrations/       # Database migrations
│   ├── routes/api.php             # API routes
│   └── config/                    # Configuration files
│
├── frontend/           # Next.js React Frontend
│   ├── src/
│   │   ├── app/                   # Next.js pages
│   │   ├── components/            # React components
│   │   ├── lib/                   # API & utilities
│   │   └── stores/                # Zustand stores
│   ├── package.json
│   └── tailwind.config.ts
│
└── ml_api/              # Python ML API
    ├── app.py                      # Flask application
    ├── model.py                    # ML model training & prediction
    └── requirements.txt
```

## Setup Instructions

### Prerequisites
- PHP 8.0+
- Composer
- Node.js 16+
- Python 3.8+
- MySQL 5.7+

### 1. Laravel Backend Setup

```bash
cd backend

# Install dependencies
composer install

# Environment setup
cp .env.example .env
php artisan key:generate

# Database configuration (update .env)
DB_DATABASE=credigo
DB_USERNAME=root
DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Start development server
php artisan serve --port=8000
```

### 2. Python ML API Setup

```bash
cd ml_api

# Create virtual environment
python -m venv venv
source venv/bin/activate  # Windows: venv\Scripts\activate

# Install dependencies
pip install -r requirements.txt

# Train the model (optional - auto-trains on first run)
python model.py

# Start Flask server
python app.py
```

The ML API runs on http://localhost:5000

### 3. Next.js Frontend Setup

```bash
cd frontend

# Install dependencies
npm install

# Start development server
npm run dev
```

The frontend runs on http://localhost:3000

## API Endpoints

### Authentication
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `POST /api/send-otp` - Send OTP to phone
- `POST /api/verify-otp` - Verify OTP
- `POST /api/logout` - Logout
- `GET /api/profile` - Get user profile

### KYC
- `POST /api/kyc/submit` - Submit KYC documents
- `GET /api/kyc/status` - Check KYC status

### Loans
- `POST /api/loans/apply` - Apply for loan
- `GET /api/loans` - Get all loans
- `GET /api/loans/{id}` - Get loan details
- `GET /api/loans/eligibility/check` - Check eligibility

### Wallet
- `GET /api/wallet/balance` - Get wallet balance
- `GET /api/wallet/transactions` - Get transaction history
- `POST /api/wallet/pay-emi` - Pay EMI
- `GET /api/wallet/emi-schedule` - Get EMI schedule

### Admin
- `GET /api/admin/dashboard` - Dashboard statistics
- `GET /api/admin/users` - List users
- `GET /api/admin/kyc/pending` - Pending KYC applications
- `PUT /api/admin/kyc/{id}/review` - Review KYC
- `GET /api/admin/loans` - List all loans
- `PUT /api/admin/loans/{id}/status` - Update loan status
- `GET /api/admin/fraud-report` - Fraud detection report

## Database Schema

### Users
- id, name, email, phone, password, role, credit_score, is_verified

### KYC Documents
- user_id, aadhaar_number, aadhaar_paths, pan_number, pan_path, status

### Loans
- user_id, amount, tenure_months, interest_rate, emi_amount, total_payable, status, risk_score

### Repayments
- loan_id, user_id, emi_number, emi_amount, due_date, paid_date, status

### Wallets
- user_id, balance, total_loaned, total_repaid

### Transactions
- user_id, loan_id, type, amount, transaction_id, status

## Deployment

### Shared Hosting (cPanel)

1. **Upload Backend**:
   - Zip the `backend` folder (excluding vendor/)
   - Upload via File Manager
   - Extract and run `composer install`
   - Update .env with production database credentials
   - Set public directory to `public/`

2. **Database**:
   - Create MySQL database in cPanel
   - Import migration SQL or run `php artisan migrate`

3. **ML API**:
   - Deploy to Python-enabled hosting or VPS
   - Or use services like Heroku, AWS Lambda

4. **Frontend**:
   - Build: `npm run build`
   - Upload `out/` or `.next/` folder to hosting
   - Or deploy to Vercel/Netlify

### VPS Deployment (Ubuntu)

```bash
# Install dependencies
sudo apt update
sudo apt install php8.0 php8.0-mysql php8.0-mbstring php8.0-xml php8.0-curl
sudo apt install mysql-server nginx python3-pip nodejs npm

# Configure Nginx for Laravel
server {
    listen 80;
    server_name api.credigo.com;
    root /var/www/credigo/backend/public;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}

# Setup Python ML API with systemd
sudo nano /etc/systemd/system/credigo-ml.service
[Unit]
Description=Credigo ML API
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/credigo/ml_api
Environment="PATH=/var/www/credigo/ml_api/venv/bin"
ExecStart=/var/www/credigo/ml_api/venv/bin/python app.py

[Install]
WantedBy=multi-user.target

sudo systemctl start credigo-ml
sudo systemctl enable credigo-ml
```

## Environment Variables

### Backend (.env)
```
APP_NAME=Credigo
APP_ENV=production
APP_KEY=your_app_key
APP_DEBUG=false
APP_URL=https://api.credigo.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=credigo
DB_USERNAME=root
DB_PASSWORD=your_secure_password

SANCTUM_STATEFUL_DOMAINS=app.credigo.com
SESSION_DOMAIN=.credigo.com
```

### Frontend (.env.local)
```
NEXT_PUBLIC_API_URL=https://api.credigo.com/api
```

### ML API
```
OPENAI_API_KEY=your_openai_key  # Optional for AI chat
```

## Security Considerations

- All passwords are hashed with bcrypt
- API protected with Sanctum tokens
- File uploads restricted to images/PDFs, max 5MB
- Private storage for KYC documents
- SQL injection prevention via Eloquent ORM
- CORS configured for frontend domain
- Input validation on all endpoints

## License

MIT License

## Support

For issues and feature requests, please use the GitHub issue tracker.
