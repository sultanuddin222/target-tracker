# Target Tracker

Nested targets and sub-targets with statuses. Plain PHP, data stored as JSON in `data/` on the server, password login.

## Deploy
Pushing to `main` runs `.github/workflows/deploy.yml`, which uploads the app over FTP.

Repository secrets: `FTP_SERVER`, `FTP_PORT`, `FTP_USERNAME`, `FTP_PASSWORD`, `APP_PASSWORD` (initial login password; the deploy writes `config.php` from it. A password changed inside the app is stored in `data/` and wins over this secret).
Optional repository variables: `FTP_DIR` (server folder, default `./`), `FTP_PROTOCOL` (`ftps` default, or `ftp`).

Data lives in `data/targets-<token>.json` on the server and is never overwritten by deploys.
