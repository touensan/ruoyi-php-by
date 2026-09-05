# Security

This is a PHP 7 compatibility baseline built on Laravel 8, which is end of security support. Known dependency advisories remain; see [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md). It is not presented as a production security baseline.

Do not publish real passwords, merchant keys, SMTP credentials, environment files, uploaded data or database dumps. The initial administrator password must be set by the installer. Payments implement configuration/signature verification only, not an order ledger.

Report vulnerabilities using GitHub private vulnerability reporting when available. If unavailable, open an issue requesting a private contact channel without disclosing exploit details or credentials. No response-time guarantee is made.
