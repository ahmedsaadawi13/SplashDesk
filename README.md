# SplashDesk

A complete multi-tenant SaaS ticketing and helpdesk platform built with pure PHP and MySQL. No frameworks, clean beginner-friendly code, fully scalable architecture.

## Features

### Core Ticketing System
- **Ticket Management**: Create, update, assign, and track support tickets
- **Ticket Timeline**: Conversation threading with public replies and internal notes
- **Ticket Workflow**: Status tracking (new, open, pending, resolved, closed)
- **Priority Levels**: Low, normal, high, urgent
- **Departments**: Organize tickets by department with agent assignments
- **Tags**: Categorize tickets with custom tags
- **SLA Tracking**: Response due dates and resolution due dates

### Multi-Tenant Architecture
- **Complete Tenant Isolation**: Each company's data is fully separated
- **Subscription Plans**: Starter, Professional, and Enterprise tiers
- **Usage Tracking**: Monitor tickets, agents, and storage per tenant
- **Quota Enforcement**: Automatic limits based on subscription plan
- **Billing System**: Invoices and payment tracking (simulation)

### Customer Portal
- **Self-Service**: Customers can submit tickets via public portal
- **Ticket Tracking**: View ticket status and conversation history
- **Email-based Access**: Simple authentication via email

### API Integration
- **REST API**: Create and retrieve tickets programmatically
- **API Key Authentication**: Secure tenant-specific API access
- **Email-to-Ticket**: Convert incoming emails to tickets (simulation)
- **JSON Responses**: Clean, structured API responses

### User Management
- **Role-Based Access**: Platform admin, tenant admin, agent, end user
- **Department Assignment**: Agents can be assigned to multiple departments
- **Activity Logging**: Complete audit trail of all ticket actions

### Analytics & Reporting
- **Dashboard Metrics**: Tickets by status, priority, department
- **Performance Stats**: Avg resolution time, first response time
- **Agent Performance**: Tickets handled per agent
- **Usage Reports**: Current usage vs subscription limits

## Technology Stack

- **Backend**: PHP 7.0+ (compatible up to PHP 8.x)
- **Database**: MySQL 5.7+ / 8.0+ with InnoDB engine
- **Architecture**: Custom lightweight MVC pattern
- **Frontend**: Vanilla JavaScript, HTML5, CSS3
- **Security**: CSRF protection, password hashing, prepared statements

## Project Structure

```
SplashDesk/
├── app/
│   ├── core/                 # Core MVC framework
│   │   ├── Database.php      # PDO database connection
│   │   ├── Router.php        # URL routing
│   │   ├── Controller.php    # Base controller
│   │   ├── Model.php         # Base model
│   │   └── View.php          # View helpers
│   ├── controllers/          # Application controllers
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── TicketsController.php
│   │   ├── ContactsController.php
│   │   ├── ApiController.php
│   │   └── PortalController.php
│   ├── models/               # Data models
│   │   ├── User.php
│   │   ├── Tenant.php
│   │   ├── Ticket.php
│   │   ├── Contact.php
│   │   ├── Department.php
│   │   ├── Subscription.php
│   │   └── ...
│   └── views/                # HTML templates
│       ├── layouts/
│       ├── auth/
│       ├── dashboard/
│       ├── tickets/
│       ├── contacts/
│       └── portal/
├── public/                   # Public web root
│   ├── index.php             # Application entry point
│   ├── .htaccess             # Apache rewrite rules
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
├── config/                   # Configuration files
│   ├── database.php
│   └── app.php
├── storage/                  # File uploads and logs
│   ├── uploads/
│   └── logs/
├── tests/                    # Test files
│   ├── test_basic.php
│   └── test_api.php
├── database.sql              # Complete schema with seed data
├── .env.example              # Environment variables template
└── README.md                 # This file
```

## Installation

### Requirements

- PHP 7.0 or higher (7.0, 7.1, 7.2, 7.3, 7.4, 8.0, 8.1, 8.2, 8.3)
- MySQL 5.7+ or MySQL 8.0+
- Apache with mod_rewrite enabled (or Nginx with rewrite configuration)
- PHP Extensions:
  - PDO
  - pdo_mysql
  - mbstring
  - openssl (for password hashing)

### Step 1: Clone or Download

```bash
git clone https://github.com/ahmedsaadawi13/splashdesk.git
cd splashdesk
```

### Step 2: Configure Environment

```bash
# Copy environment file
cp .env.example .env

# Edit .env with your database credentials
nano .env
```

Update the following in `.env`:
```
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=splashdesk
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Step 3: Create Database

```bash
# Create the database
mysql -u root -p -e "CREATE DATABASE splashdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema and seed data
mysql -u root -p splashdesk < database.sql
```

### Step 4: Set Permissions

```bash
# Make storage directories writable
chmod -R 777 storage/
chmod -R 777 storage/uploads/
chmod -R 777 storage/logs/
```

### Step 5: Configure Web Server

#### Apache

Point your document root to the `public` folder:

```apache
<VirtualHost *:80>
    ServerName splashdesk.local
    DocumentRoot /path/to/splashdesk/public

    <Directory /path/to/splashdesk/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashdesk-error.log
    CustomLog ${APACHE_LOG_DIR}/splashdesk-access.log combined
</VirtualHost>
```

Enable mod_rewrite:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

```nginx
server {
    listen 80;
    server_name splashdesk.local;
    root /path/to/splashdesk/public;

    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

### Step 6: Access the Application

Open your browser and navigate to:
```
http://splashdesk.local
```

## Default Login Credentials

### Platform Admin
- Email: `admin@splashdesk.com`
- Password: `password`

### Tenant Admin (TechCorp Solutions)
- Email: `admin@techcorp.example`
- Password: `password`

### Agent (TechCorp Solutions)
- Email: `sarah.agent@techcorp.example`
- Password: `password`

**IMPORTANT**: Change these passwords in production!

## Demo Data

The database includes:
- 2 Demo Tenants (TechCorp Solutions, Global Services Inc)
- 3 Subscription Plans (Starter, Professional, Enterprise)
- Multiple users per tenant (admins and agents)
- 3 Departments per tenant
- 5+ Contacts per tenant
- 6+ Sample tickets with full conversation history
- Tags, activity logs, and usage records

## Usage

### Creating a Ticket

1. Log in as agent or tenant admin
2. Navigate to **Tickets** → **Create Ticket**
3. Select contact, fill in subject and description
4. Choose department, priority, and tags
5. Click **Create Ticket**

### Managing Tickets

- **View All Tickets**: Navigate to Tickets page
- **Filter Tickets**: Use status, priority, department, or assigned agent filters
- **Update Status**: Change from new → open → resolved → closed
- **Assign Agents**: Select agent from dropdown in ticket sidebar
- **Add Replies**: Public replies visible to customers, internal notes hidden
- **Add Tags**: Categorize tickets for better organization

### Customer Portal

Customers can submit tickets without logging in:

```
http://yourdomain.com/portal?tenant_id=1
```

They can track their tickets using:
```
http://yourdomain.com/portal/ticket/SD-000001?email=customer@example.com
```

### API Usage

#### Create Ticket

```bash
curl -X POST http://yourdomain.com/api/tickets \
  -H "X-API-KEY: your_api_key_here" \
  -H "Content-Type: application/json" \
  -d '{
    "subject": "Issue with product",
    "description": "Detailed description of the issue",
    "priority": "high",
    "requester": {
      "name": "John Doe",
      "email": "john@example.com"
    }
  }'
```

Response:
```json
{
  "success": true,
  "ticket_id": 123,
  "ticket_number": "SD-000123",
  "status": "created"
}
```

#### Get Ticket

```bash
curl -X GET http://yourdomain.com/api/tickets/123 \
  -H "X-API-KEY: your_api_key_here"
```

Response:
```json
{
  "ticket": {
    "id": 123,
    "ticket_number": "SD-000123",
    "subject": "Issue with product",
    "status": "open",
    "priority": "high",
    "created_at": "2025-01-20 10:30:00"
  },
  "requester": {
    "name": "John Doe",
    "email": "john@example.com"
  },
  "messages": [...]
}
```

#### Email to Ticket

```bash
curl -X POST http://yourdomain.com/api/email-to-ticket \
  -H "X-API-KEY: your_api_key_here" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "customer@example.com",
    "from_name": "Customer Name",
    "subject": "Support Request",
    "body": "Email body content"
  }'
```

### API Keys

Find your API key in the database:
```sql
SELECT key_value FROM api_keys WHERE tenant_id = YOUR_TENANT_ID;
```

Or generate a new one in tenant settings (feature can be added).

## Testing

### Run Basic Tests

```bash
php tests/test_basic.php
```

This tests:
- Database connectivity
- User authentication
- Tenant isolation
- Ticket creation
- Contact management

### Run API Tests

Make sure the application is running, then:

```bash
php tests/test_api.php
```

This tests:
- API ticket creation
- API authentication
- Email-to-ticket conversion
- API validation

## Security Features

### Implemented Security Measures

1. **CSRF Protection**: All forms include CSRF tokens
2. **Password Hashing**: Using PHP's `password_hash()` with bcrypt
3. **SQL Injection Prevention**: All queries use PDO prepared statements
4. **XSS Prevention**: All output is escaped with `htmlspecialchars()`
5. **Tenant Isolation**: All queries filter by tenant_id
6. **Session Security**: HttpOnly cookies, secure session handling
7. **Input Validation**: Server-side validation for all inputs
8. **API Authentication**: API key-based authentication for external access

### Security Best Practices

- Change default passwords immediately
- Use HTTPS in production
- Set secure session configuration
- Implement rate limiting for API endpoints
- Regular security audits
- Keep PHP and MySQL updated

## Subscription & Billing

### Plans

- **Starter**: 5 agents, 100 tickets/month, 1GB storage - $29/month
- **Professional**: 15 agents, 500 tickets/month, 5GB storage - $79/month
- **Enterprise**: 50 agents, 2000 tickets/month, 20GB storage - $199/month

### Quota Enforcement

The system automatically checks limits before:
- Creating new tickets
- Adding new agents
- Uploading files

When limits are exceeded, users receive clear error messages.

## Deployment Guide

### Production Deployment

1. **Use Production Server**
   - Linux-based server (Ubuntu, CentOS, Debian)
   - At least 2GB RAM, 20GB storage
   - PHP 8.1+ recommended for performance

2. **Security Configuration**
   ```bash
   # Set proper file permissions
   find . -type f -exec chmod 644 {} \;
   find . -type d -exec chmod 755 {} \;
   chmod -R 777 storage/
   ```

3. **Environment Variables**
   - Set `APP_ENV=production`
   - Set `APP_DEBUG=false`
   - Use strong database password
   - Configure HTTPS

4. **Database Optimization**
   - Add indexes for frequently queried columns
   - Configure MySQL for production workload
   - Set up regular backups

5. **Caching** (Optional)
   - Implement OPcache for PHP
   - Add Redis/Memcached for session storage
   - Configure browser caching

6. **Monitoring**
   - Set up error logging
   - Monitor disk usage
   - Track database performance
   - Monitor API rate limits

### Performance Tips

- Enable PHP OPcache
- Use MySQL query cache
- Implement CDN for static assets
- Compress responses with gzip
- Optimize images
- Use database connection pooling

## Customization

### Adding Custom Fields to Tickets

1. Add column to database:
   ```sql
   ALTER TABLE tickets ADD COLUMN custom_field VARCHAR(255);
   ```

2. Update Ticket model in `/app/models/Ticket.php`

3. Add form field in `/app/views/tickets/create.php`

4. Update controller to handle new field

### Creating Custom Reports

1. Create new method in model for data aggregation
2. Create new controller for report
3. Create view to display report
4. Add route in `/public/index.php`

### Extending the API

1. Add new method in `/app/controllers/ApiController.php`
2. Implement authentication check
3. Add route in `/public/index.php`
4. Document endpoint in README

## Troubleshooting

### Common Issues

**Issue**: "Database connection failed"
- Check `.env` file has correct credentials
- Verify MySQL is running: `sudo systemctl status mysql`
- Test connection: `mysql -u username -p database_name`

**Issue**: "404 Not Found" for all pages
- Enable Apache mod_rewrite: `sudo a2enmod rewrite`
- Check `.htaccess` exists in `/public`
- Verify `AllowOverride All` in Apache config

**Issue**: "Permission denied" errors
- Set storage permissions: `chmod -R 777 storage/`
- Check web server user has access

**Issue**: "CSRF token validation failed"
- Ensure cookies are enabled
- Check session is starting correctly
- Clear browser cache/cookies

## Development

### Code Standards

- Use PHP 7.0 compatible syntax
- Follow PSR-2 coding standards where practical
- Comment complex logic
- Use meaningful variable names
- Keep functions small and focused

### Database Migrations

For schema changes in development:

```sql
-- Add migration SQL to a new file: migrations/001_add_field.sql
ALTER TABLE table_name ADD COLUMN new_field VARCHAR(255);
```

### Contributing

This is a demonstration project. For real-world use:
1. Fork the repository
2. Create feature branch
3. Make changes
4. Add tests
5. Submit pull request

## License

This project is provided as-is for educational and demonstration purposes.

## Support

For questions, issues, or feature requests, please create an issue in the GitHub repository.

## Credits

**SplashDesk** - A complete multi-tenant SaaS helpdesk system built with pure PHP.

Developed with ❤️ for clean, scalable, beginner-friendly code.

---

## Appendix: Database Schema

### Core Tables

- `tenants` - Company accounts
- `users` - All system users
- `departments` - Support departments
- `contacts` - Customer records
- `tickets` - Support tickets
- `ticket_messages` - Ticket conversation
- `tags` - Ticket categorization
- `plans` - Subscription plans
- `tenant_subscriptions` - Active subscriptions
- `invoices` - Billing invoices
- `payments` - Payment records
- `usage_records` - Usage tracking
- `api_keys` - API authentication
- `activity_log` - Audit trail

See `database.sql` for complete schema with indexes and foreign keys.
