# HireSwipe - Phase 1

Swipe-style job matching platform ("Efficient recruitment processes") built with **plain PHP 8 + MySQL/MariaDB**, HTML, CSS and vanilla JavaScript. Responsive, mobile-first.

## Run it on XAMPP
1. Copy the `hireswipe` folder to `C:\xampp\htdocs\` (or `/opt/lampp/htdocs/`). Needs PHP 8.0+ with `pdo_mysql`, `fileinfo`, `mbstring`.
2. Start Apache and MySQL, open phpMyAdmin, and **import `database/hireswipe.sql`** (creates the `hireswipe` database, tables, reference lists and sample data).
3. `config/config.php` already exists with XAMPP defaults (user `root`, empty password). Edit it if your MySQL differs. It is git-ignored; `config/config.sample.php` is the template.
4. Open **http://localhost/hireswipe/public/** (the `public` folder is the web root; `storage/` and `includes/` are never web-served).

Alternative (PHP built-in server): `php -S localhost:8000 -t public`

## Sample logins (password for all: `password`)
| Email | What it is |
|---|---|
| employer@hireswipe.test | Employer (Acme Infotech, 2 jobs, a pending invite to Arjun) |
| employer2@hireswipe.test | Employer (Bright Logistics) |
| seeker1@hireswipe.test | Job seeker (Riya Patel) |
| seeker2@hireswipe.test | Job seeker (Arjun Mehta, has a pending invitation) |
| seeker3@hireswipe.test | Job seeker (Neha Shah, already applied to Delivery Driver) |
| both@hireswipe.test | Both roles (employer first; use Profile > Switch user) |
| new@hireswipe.test | Brand-new user, no role yet (tests role selection / setup wizards) |

## Requirements coverage
| Area | Files |
|---|---|
| A1-A5 Sign up / sign in / sign out / redirect rules / messages | `signup.php`, `signin.php`, `signout.php`, `includes/bootstrap.php` (`active_role`) |
| A6 Phone OTP (test OTP shown on screen + `storage/logs/otp.log`) | `phone.php`, `otp.php` |
| A7 Google sign-in (set `google_client_id` in config) | `google_login.php`, `signin.php` |
| B, C Role choice + setup wizards (one question per screen, map pin, tickets, picture crop <=1 MB, CV PDF with name/size) | `choose_role.php`, `employer_setup.php`, `seeker_setup.php`, `includes/forms.php` |
| D Job cards (Accept/Reject buttons + drag) , details | `home.php`, `job_view.php`, `action.php` |
| E Apply tab: Invited / Applied / More jobs, debounced search, 10 per page | `apply.php` |
| F Candidate cards + full profile + CV download | `home.php`, `candidate_view.php` |
| G Post / edit / soft-delete jobs, thousand separators | `post_job.php`, `search.php`, `action.php` |
| H Search: People / Job / Invited / Applied, invite, filters | `search.php` |
| I Interviews with auto Jitsi link (mutual interest or accepted invitation) | `includes/bootstrap.php` (`try_match`), `interview.php` |
| J Notifications + Notification Center switches (stored per user) | `notifications.php`, `notification_center.php` |
| K Profile, picture, CV, Edit Basic Details, Switch user, Sign out | `profile.php`, `edit_profile.php`, `switch_user.php` |
| L 14-day trial, Monthly/Quarterly/Yearly plans (no payment) | `plan.php` |

## Security notes
Passwords hashed (`password_hash`), every query uses PDO prepared statements, CSRF token on every POST, output escaped with `htmlspecialchars`, uploads checked by real MIME type and size and stored with random names in `storage/uploads` (outside the web root, served through `file.php` with permission checks), raw errors are logged to `storage/logs/php_errors.log` and users see friendly messages.

## Working assumptions (please confirm with the client)
- Test OTP is acceptable for Phase 1. Prices/currency for plans are "to be confirmed".
- Interviews are created on mutual interest **and** on an accepted invitation (as stated in Section 14).
- An employer must choose one of their jobs when inviting (a job must exist first).
- Employer **swipe-right on a candidate** shows interest in that person; a match happens for any job of that employer the candidate has also shown interest in (now or later).
- Rejected jobs/candidates never return. Jobs the person already marked interested are also not shown again on Home.
- Job "Employment type" uses the employer list (Full time / Part time / Internship).
- Employer setup "Salary" is stored on the employer profile (typical salary offered).
- Minimum password length is 6 (the document only says "not empty").
- Text fields allow letters, digits, spaces and `. , _ & ' ( ) / -`, up to 255 characters.
- Maps use Leaflet + OpenStreetMap (internet needed); offline you can type latitude/longitude by hand.
- Reminder notification switches (meeting / pending reminders) are stored but no reminders are sent (out of scope: reminders by email/SMS are "Won't").

## Folder structure
`config/` settings - `database/` SQL - `includes/` shared PHP (bootstrap, layout, forms/wizard, messages) - `public/` pages + assets - `storage/` uploads and logs (not web accessible).
