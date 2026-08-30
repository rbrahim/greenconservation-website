# Green Conservation Foundation website

Static, English-language website for Green Conservation Foundation. The production files are plain HTML, CSS, JavaScript and optimized media; Firebase is not used.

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

## Research form

The form currently performs browser-side validation only and sends no information. Submission settings are isolated in `assets/js/form-config.js`.

Before launch with online submissions:

1. Select a secure form service or API that supports privacy controls and appropriate retention.
2. Set `submissionEnabled` to `true` and add its HTTPS endpoint.
3. Confirm the request payload expected by the service.
4. Add CSRF, bot protection and rate limiting where supported.
5. Add secure file storage before enabling proposal uploads.
6. Test successful, failed and duplicate submissions.

Do not enable uploads by changing the interface alone. The receiving service must validate file type, size, malware and access controls.

## Content maintenance

- The fieldwork checklist is published at `downloads/fieldwork-preparation-checklist-nl.docx` and is labelled as Dutch.
- The detailed research access agreement is deliberately not included.
- Research facility language is intentionally general until operational details are confirmed.
- Videos are not included; future YouTube links can be added after the channel and individual videos are approved.
