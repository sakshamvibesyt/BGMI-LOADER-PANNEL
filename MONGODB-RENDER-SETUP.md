# Render + MongoDB deployment

This project uses the official MongoDB PHP library and the MongoDB PHP extension.

## Render

1. Push this project to a private GitHub repository.
2. In Render, create a Web Service from the repository and choose Docker (or use the included `render.yaml`).
3. Add `MONGODB_URI` using the Atlas connection string and `MONGODB_DATABASE=online_panel`.
4. Set `CI_ENVIRONMENT=production`, `APP_BASE_URL` to the Render service URL, and choose `PANEL_ADMIN_USERNAME` plus a strong `PANEL_ADMIN_PASSWORD`. The first administrator is created only if the `users` collection is empty.
5. Deploy. For local deployment, copy `.env.example` to `.env` and fill in the values. Apache serves the CodeIgniter `public/` directory.

## MongoDB Atlas

Create a database user with read/write access to the target database and allow network access from the Render service. For production, restrict network access as tightly as the hosting setup permits. Do not commit the real URI or credentials.

## Collections

The application creates these collections as they are first used: `users`, `keys_code`, `history`, `referral_code`, `modname`, `onoff`, `_ftext`, and `_counters`. A few safe configuration defaults are initialized automatically. The server starts in maintenance/offline mode until an administrator changes it. If the first-admin environment variables are set, the first administrator is bootstrapped once.

## Important migration note

The ZIP did not contain a MySQL `.sql` export. This conversion therefore initializes an empty MongoDB database; it cannot transfer existing accounts, keys, balances, referral codes, or history without a database export.

## Local checks

The runtime must have PHP 8.3, the `mongodb` PHP extension, and Composer dependencies installed. The included Dockerfile installs the extension and Composer dependencies.

## First deployment checklist

- [ ] Create an Atlas database user and database access rules.
- [ ] In Render, set `MONGODB_URI` and `MONGODB_DATABASE`.
- [ ] Set `APP_BASE_URL` to the exact `https://...onrender.com/` service URL.
- [ ] Set `PANEL_ADMIN_USERNAME` and a strong `PANEL_ADMIN_PASSWORD` before the first request initializes MongoDB.
- [ ] After first deployment, sign in with that bootstrap admin and change the default server/mod settings as needed.
- [ ] Keep the Render service private until the admin login and API behavior have been tested.

The bootstrap administrator is created only when `users` has no documents. Changing the environment password later does not reset an existing account password.
