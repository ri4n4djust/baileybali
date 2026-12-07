<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Customer accounts

Customer accounts are separate from admin users. A guest booking requires an email and creates a passwordless customer account if one does not already exist. The guest can use Forgot password to set a password through the booking email. Bookings made while signed in appear in the account; guest bookings may be claimed using a time-limited link sent to the email recorded on the booking. Contact an administrator if no email is recorded.

On the login page, customers can track an order or transfer without signing in using its number and booking email. The result shows only the service, date, and status. Bookings without a recorded email cannot be tracked this way. Tracking is limited to five attempts per minute per IP; configure trusted proxies correctly when deploying behind a proxy or CDN.

After running migrations, run `php artisan bookings:provision-customers` to create passwordless accounts for existing bookings with valid emails. This command is safe to rerun, does not overwrite existing customer accounts or send email, and reports bookings with missing or invalid emails. It does not automatically attach booking history; guests must claim each booking through its confirmation link.

Run migrations during deployment. Configure a working mail transport for password resets and booking claims. For Google login, create a Google Cloud OAuth web application and add the HTTPS callback URL `https://your-domain/login/google/callback` to its authorized redirect URIs. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in the server environment, refresh the configuration cache, and keep the client secret private. Google login is disabled until all three settings are present. Existing email/password accounts are not automatically linked to Google accounts.

## Booking alerts

New orders and transfer bookings can notify two email addresses and two Telegram chats. Email and Telegram contain booking details and the customer's name, email, phone number, and note; use only trusted recipients and private chats. Details reflect the booking when the worker sends the message, and a new booking does not imply a confirmed booking or payment.

1. Configure a real email transport in the server's environment (`MAIL_MAILER`, SMTP/provider settings, and sender). The default `log` mailer does not send email.
2. In Telegram, create a bot with [@BotFather](https://t.me/BotFather). Keep its token private. Each recipient must open the bot and send `/start`.
3. Privately call the bot API `getUpdates` using the token, and copy each recipient's `message.chat.id`. The API URL contains the secret token: do not share it or paste it into chat. Telegram uses chat IDs, not phone numbers.
4. In the server environment, set `BOOKING_ALERT_EMAIL_1`, `BOOKING_ALERT_EMAIL_2`, `BOOKING_ALERT_TELEGRAM_BOT_TOKEN`, `BOOKING_ALERT_TELEGRAM_CHAT_ID_1`, and `BOOKING_ALERT_TELEGRAM_CHAT_ID_2`. Set `BOOKING_ALERTS_ENABLED=true` only when ready. Refresh cached configuration and restart queue workers after changes.
5. Run and supervise `php artisan queue:work database`. Alerts use the database queue on the same database connection as bookings, so the booking and its four jobs commit together. Run migrations before enabling alerts.

For step 3, after both recipients have sent `/start`, run this locally in PowerShell (do not share the token or command output):

```powershell
$secret = Read-Host 'Telegram bot token' -AsSecureString
$token = [System.Net.NetworkCredential]::new('', $secret).Password
(Invoke-RestMethod -Uri ("https://api.telegram.org/bot{0}/getUpdates" -f $token)).result | ForEach-Object { $_.message.chat.id }
Remove-Variable token, secret
```

`getUpdates` requires the bot not to have a webhook configured. Run it before another integration consumes these updates.

Each delivery is a separate job; missing or invalid settings and delivery errors appear in failed jobs (`php artisan queue:failed`). Long Telegram alerts may be split into multiple messages. After correcting the cause, retry only the intended failed jobs with `php artisan queue:retry <id>`. A timeout or failure may happen after some or all of a Telegram alert was delivered, so check before retrying to avoid duplicates. Never share failed-job logs without checking them for sensitive information.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
