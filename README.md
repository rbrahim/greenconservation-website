# Green Conservation Foundation website

Static, English-language website for Green Conservation Foundation. The production files are plain HTML, CSS, JavaScript and optimized media; Firebase is not used.

## Local testing

Run a local HTTP server from this directory. For example:

```powershell
python -m http.server 4173
```

Then open `http://127.0.0.1:4173/`. Do not open the HTML files directly because root-relative URLs require an HTTP server.

## Deployment

Copy the complete directory to the web root. IIS can use the included `web.config` for clean-directory defaults, custom 404 handling, AVIF MIME support and permanent redirects from the former `.html` URLs.

For Apache, translate the mappings in `docs/redirect-plan.md` into `.htaccess` rules. For another static host, configure the same redirects in that provider's redirect file or control panel.

## GitHub publishing

This directory is initialized as a Git repository on the `main` branch. To publish it after creating an empty GitHub repository:

```powershell
git remote add origin https://github.com/YOUR-ACCOUNT/YOUR-REPOSITORY.git
git push -u origin main
```

Do not add form-service secrets to the repository. Keep `.env` files local and store production secrets in the selected hosting or form-service settings.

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
