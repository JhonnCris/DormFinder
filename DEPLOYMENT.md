# Deploying Dorm Finder

## Before the first deploy
- [ ] Copy `.env.production.example` to `.env` and fill in every blank. `APP_DEBUG` must be `false`.
- [ ] Use a MySQL user that only has rights to the `dorm_finder` database, with a strong password.
- [ ] Serve the site over **HTTPS** only (the app forces https links and sends HSTS once it sees https).
- [ ] Set up real email and check it: `php artisan mail:test you@example.com`.
- [ ] **Do not seed the demo accounts.** They are created only when `APP_ENV=local`. If they exist, delete them or change their passwords.
- [ ] Create your real admin: `php artisan tinker` then
      `User::create(['name'=>'Your Name','email'=>'you@domain.ph','password'=>'a-long-password','role'=>'admin','email_verified_at'=>now()]);`

## Every deploy
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link            # first time only: makes uploaded photos visible
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
First deploy only: `php artisan db:seed --force` (amenities + real places from OpenStreetMap).

## Keep running in the background
Add one cron line; Laravel then runs everything on its schedule (weekly price reminders, daily photo copy, token cleanup):
```
* * * * * cd /path/to/Dorm_Finder && php artisan schedule:run >> /dev/null 2>&1
```
Emails are sent immediately, so no queue worker is needed today. If you later queue them, run `php artisan queue:work` under Supervisor/systemd.

## Backups
- Database: a nightly dump kept for 14+ days, copied off the server, e.g.
  `mysqldump --single-transaction dorm_finder | gzip > /backups/dorm_finder-$(date +%F).sql.gz`
- Photos: back up `storage/app/public` the same way.
- **Test a restore** once. A backup you have never restored is a hope, not a backup.

## Health and monitoring
- `GET /up` returns 200 when the app boots. Point an uptime monitor (UptimeRobot, BetterStack) at it.
- Errors are in `storage/logs`. Rotate or ship them (`LOG_CHANNEL=daily`).

## After deploy smoke test
Open the map, search near a campus, open a place, sign up as an owner (check the verification email arrives), request a password reset.
