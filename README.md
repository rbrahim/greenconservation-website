# Green Conservation Foundation website

English-language website for Green Conservation Foundation. Public pages use HTML, CSS and JavaScript; PHP and MySQL power secure form submissions and the lightweight CMS.

## Local testing

Run a local HTTP server from this directory. For example:

```powershell
python -m http.server 4173
```

Then open `http://127.0.0.1:4173/`. Do not open the HTML files directly because root-relative URLs require an HTTP server.

## Deployment

Every push to `main` deploys the production website to the FTP directory configured in GitHub. The workflow is in `.github/workflows/deploy.yml` and can also be started manually from the repository's Actions page.

Configure these GitHub repository secrets under **Settings > Secrets and variables > Actions**:

- `FTP_SERVER`
- `FTP_USERNAME`
- `FTP_PASSWORD`

Configure this repository variable in the **Variables** tab:

- `FTP_SERVER_DIR` = `public_html/`

The workflow uses standard FTP on port 21. It excludes repository metadata, tests, internal documentation, `README.md` and the IIS-only `web.config` from the upload. The included `.htaccess` provides the Apache custom 404 page, AVIF MIME support, caching and permanent redirects from former URLs.

If the host later supports FTPS or SFTP, migrate away from unencrypted FTP and update the workflow protocol and port accordingly.

## GitHub publishing

The repository is hosted at `https://github.com/rbrahim/greenconservation-website`. Do not add FTP or form-service secrets to the repository; store them only in GitHub Actions secrets or the selected service's secure settings.

## Forms and CMS

Research requests and contact messages are submitted to `api/submit.php`. The endpoint validates the fields and upload, applies short-lived session rate limiting without storing IP addresses, stores the submission in MySQL, and sends a notification through Postmark. Research uploads are stored under `storage/uploads`, blocked from direct web access, and can only be downloaded by an authenticated CMS user.

The CMS is available at `/cms/`. It provides an inbox, filters, search, submission details, workflow statuses, protected attachment downloads and Postmark resend controls. Administrators can create and activate/deactivate CMS users. Reviewer accounts can manage submissions but cannot manage users. The GitHub-configured CMS account is maintained as the primary administrator.

### Production requirements

- PHP 8.1 or newer with PDO MySQL, cURL and Fileinfo extensions
- MySQL 5.7+/MariaDB 10.4+ with a dedicated database and user
- HTTPS
- A writable `storage/uploads` directory for the PHP process
- Apache support for `.htaccess` and `Require all denied`

Create the following GitHub Actions repository secrets before deploying:

- `DB_DSN`, for example `mysql:host=localhost;dbname=green_conservation;charset=utf8mb4`
- `DB_USER`
- `DB_PASSWORD`
- `POSTMARK_SERVER_TOKEN`
- `POSTMARK_FROM_EMAIL` (a verified Postmark sender)
- `FORM_NOTIFICATION_EMAIL`
- `CMS_USERNAME`
- `CMS_PASSWORD` (use a long, unique password; deployment stores only its hash in the live config)

The deployment refuses to run if any required application secret is missing. It hashes the CMS password and builds `app/config.production.json` inside the GitHub runner immediately before FTP upload; the generated file is ignored by Git and denied public access. The database table is created automatically on the first CMS visit or form submission.

## Content maintenance

- The fieldwork checklist is published at `downloads/fieldwork-preparation-checklist-nl.docx` and is labelled as Dutch.
- The detailed research access agreement is deliberately not included.
- Research facility language is intentionally general until operational details are confirmed.
- Videos are not included; future YouTube links can be added after the channel and individual videos are approved.
