# TodoHub PHP/MySQL account setup

This branch adds account registration/sign-in and account-owned task storage. GitHub Pages remains a static preview; the live login and database need PHP/MySQL hosting.

## Local preview

1. Install PHP with PDO MySQL support and MySQL.
2. Create local tables: `mysql -u root -p < database/schema.sql`.
3. Create a local MySQL user with access to `todohub`, then copy `private/config.example.php` to `private/config.php` and enter the local database settings. `private/config.php` is excluded from Git.
4. From the repository root, run `php -S 127.0.0.1:8000 -t html html/router.php` and visit `http://127.0.0.1:8000/`.

## Free online demo on InfinityFree

InfinityFree has a free PHP/MySQL subdomain plan. Its document root is the website's `htdocs` directory; check the directory shown for the created subdomain in its account panel.

1. Create the hosting account and a free subdomain. In its control panel, create a MySQL database and user.
2. Import `database/tables-only.sql` into that database using phpMyAdmin. The hosting panel may give the database a provider-prefixed name, so use the exact database name, user, host, and password it shows.
3. Upload the **contents** of this repository's `html/` folder directly into that subdomain's `htdocs/` directory.
4. Upload this repository's `private/` folder into `htdocs/private/`. Keep its `.htaccess` file: it blocks web access to the database settings. The PHP files support this protected in-site folder on shared hosts.
5. In `htdocs/private/`, create `config.php` from `config.example.php`. Replace the database name, username, host, and password with the values from the hosting panel. Do not upload the local `private/config.php`.
6. Visit the new subdomain, register an account, add a task, and sign in from another device to check sync. Users should install the web app from this new URL using their browser's install/add-to-home-screen option.

The free hosting account can be suspended if it receives too little traffic, and free hosting has usage limits. Keep regular task exports/backups and check the host's account notices. This plan has no cron jobs, so scheduled phone-call reminders would need a different host later.