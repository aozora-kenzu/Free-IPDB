<div align="center">

# 🌍 Free-IPDB

**Automated GeoIP & IP2Proxy Database Mirror via GitHub Actions**

A lightweight, secure PHP CLI script that automatically downloads, validates, and publishes up-to-date **GeoIP** and **IP2Proxy** databases to **GitHub Releases**.

[![Auto Update](https://img.shields.io/github/actions/workflow/status/aozora-kenzu/Free-IPDB/update-db.yml?branch=main&style=for-the-badge&logo=githubactions&logoColor=white&label=Auto%20Update)](https://github.com/aozora-kenzu/Free-IPDB/actions/workflows/update-db.yml)
[![Last Updated](https://img.shields.io/github/release-date/aozora-kenzu/Free-IPDB?style=for-the-badge&logo=github&label=Last%20Updated&color=0ea5e9)](https://github.com/aozora-kenzu/Free-IPDB/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/aozora-kenzu/Free-IPDB/total?style=for-the-badge&logo=github&color=22c55e)](https://github.com/aozora-kenzu/Free-IPDB/releases)
[![Auto Update](https://img.shields.io/github/actions/workflow/status/aozora-kenzu/Free-IPDB/update-db.yml?branch=main&style=for-the-badge&logo=githubactions&logoColor=white&label=Auto%20Update)](https://github.com/aozora-kenzu/Free-IPDB/actions/workflows/update-db.yml)
[![Last Updated](https://img.shields.io/github/release-date/aozora-kenzu/Free-IPDB?style=for-the-badge&logo=github&label=Last%20Updated&color=0ea5e9)](https://github.com/aozora-kenzu/Free-IPDB/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/aozora-kenzu/Free-IPDB/total?style=for-the-badge&logo=github&color=22c55e)](https://github.com/aozora-kenzu/Free-IPDB/releases)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Schedule](https://img.shields.io/badge/Schedule-Daily%2002%3A00%20GMT%2B8-6366f1?style=for-the-badge&logo=clockify&logoColor=white)](.github/workflows/update-db.yml)

[📦 Downloads](#-latest-database-downloads) •
[✨ Features](#-key-features) •
[🚀 GitHub Actions Setup](#-github-actions-setup) •
[💻 Local Usage](#-running-locally) •
[📜 Attribution](#-data-attribution--licensing)

</div>

---

## 📦 Latest Database Downloads

All database files are automatically updated **every day at 18:00 UTC (02:00 GMT+8)** and published via **[GitHub Releases (`latest`)](https://github.com/aozora-kenzuaozora-kenzu/Free-IPDB/releases/latest)**.

| Database                  | Filename                     |   Format    | Direct Link                                                                                               |
| :------------------------ | :--------------------------- | :---------: | :-------------------------------------------------------------------------------------------------------- |
| **IPInfo.io Lite**        | `ipinfo_lite.mmdb`           |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/ipinfo_lite.mmdb)           |
| **MaxMind GeoLite2 ASN**  | `GeoLite2-ASN.mmdb`          |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/GeoLite2-ASN.mmdb)          |
| **MaxMind GeoLite2 City** | `GeoLite2-City.mmdb`         |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/GeoLite2-City.mmdb)         |
| **IP2Proxy Lite PX12**    | `IP2PROXY-LITE-PX12.BIN.ZIP` | `ZIP (BIN)` | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/IP2PROXY-LITE-PX12.BIN.ZIP) |
| **SHA-256 Checksums**     | `SHA256SUMS.txt`             |    `TXT`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/SHA256SUMS.txt)             |
| Database                  | Filename                     |   Format    | Direct Link                                                                                               |
| :---                      | :---                         |    :---:    | :---                                                                                                      |
| **IPInfo.io Lite**        | `ipinfo_lite.mmdb`           |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/ipinfo_lite.mmdb)           |
| **MaxMind GeoLite2 ASN**  | `GeoLite2-ASN.mmdb`          |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/GeoLite2-ASN.mmdb)          |
| **MaxMind GeoLite2 City** | `GeoLite2-City.mmdb`         |   `MMDB`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/GeoLite2-City.mmdb)         |
| **IP2Proxy Lite PX12**    | `IP2PROXY-LITE-PX12.BIN.ZIP` | `ZIP (BIN)` | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/IP2PROXY-LITE-PX12.BIN.ZIP) |
| **SHA-256 Checksums**     | `SHA256SUMS.txt`             |    `TXT`    | [Download](https://github.com/aozora-kenzu/Free-IPDB/releases/latest/download/SHA256SUMS.txt)             |

### Quick Download & Verification (CLI)

```bash
# Download the databases you need
curl -fsSLO https://github.com/aozora-kenzuaozora-kenzu/Free-IPDB/releases/latest/download/GeoLite2-City.mmdb
curl -fsSLO https://github.com/aozora-kenzuaozora-kenzu/Free-IPDB/releases/latest/download/SHA256SUMS.txt

# Verify file integrity using SHA-256
sha256sum --ignore-missing -c SHA256SUMS.txt
```

---

## ✨ Key Features

- **Scheduled Automation** — Runs automatically via GitHub Actions (`schedule`) with on-demand manual triggering (`workflow_dispatch`).
- **Random Token Rotation & Fallback** — Supports multiple comma-separated API tokens with randomized order and automatic fallback to backup tokens/URLs if a rate limit or failure occurs.
- **Zero Hardcoded Secrets & Log Sanitization** — Credentials are loaded strictly from **GitHub Secrets** or a local `.env` file, protected by a CLI-only guard (`PHP_SAPI === 'cli'`) and automatic `[REDACTED]` masking in logs.
- **Strict Integrity Validation** — Verifies HTTP `200` status, minimum file size (`>= 10 KB`), HTML/JSON error-page detection, ZIP archive consistency (`ZipArchive::CHECKCONS`), and atomic file replacement via `.tmp` staging.
- **Clean Distribution via GitHub Releases** — Keeps binary database files out of Git history by publishing directly to the `latest` release tag alongside `SHA256SUMS.txt`.

---

## 📁 Project Structure

```text
Free-IPDB/
├── .github/
│   └── workflows/
│       └── update-db.yml        # Automated update & GitHub Releases workflow
├── logs/
│   └── .gitkeep                 # Local execution log directory (geoip-cron.log ignored)
├── storage/
│   └── Database/
│       └── .gitkeep             # Database output directory (binary files ignored)
├── .env.example                 # Environment variable template
├── .gitignore                   # Ignores .env, downloaded binaries, and log files
├── updb.php                     # Main database downloader & validator script
└── README.md
```

---

## 🚀 GitHub Actions Setup

If you fork or self-host this repository on your own GitHub account:

### 1. Configure Repository Secrets

Go to **Settings → Secrets and variables → Actions → New repository secret**, and add the following secrets:

| Secret Name          | Required | Description                                                          | Example Format         |
| :------------------- | :------: | :------------------------------------------------------------------- | :--------------------- |
| `IPINFO_TOKENS`      |   Yes    | One or more IPInfo.io tokens (comma-separated for rotation/fallback) | `token1,token2,token3` |
| `IP2LOCATION_TOKENS` |   Yes    | One or more IP2Location download tokens (comma-separated)            | `token1,token2,token3` |
| Secret Name          | Required | Description                                                          | Example Format         |
| :---                 |  :---:   | :---                                                                 | :---                   |
| `IPINFO_TOKENS`      |   Yes    | One or more IPInfo.io tokens (comma-separated for rotation/fallback) | `token1,token2,token3` |
| `IP2LOCATION_TOKENS` |   Yes    | One or more IP2Location download tokens (comma-separated)            | `token1,token2,token3` |

### 2. Enable & Run the Workflow

1. Ensure GitHub Actions has write access under **Settings → Actions → General → Workflow permissions** (the workflow explicitly declares `permissions: contents: write`).
2. Open the **Actions** tab → select **Update GeoIP & IP2Proxy Databases** → click **Run workflow** to trigger the initial sync.
3. Once completed, all database binaries and `SHA256SUMS.txt` will be published under **Releases (`latest`)**.

### 3. Customize the Schedule (Optional)

Edit the cron expression in [`.github/workflows/update-db.yml`](.github/workflows/update-db.yml):

```yaml
on:
  schedule:
    # Format: minute hour day-of-month month day-of-week (UTC)
    # 18:00 UTC = 02:00 GMT+8
    - cron: "0 18 * * *"
```

---

## 💻 Running Locally

### Requirements

- **PHP 8.0+** (PHP 8.3 recommended)
- PHP extensions: `curl` and `zip`

### Usage

```bash
# 1. Clone the repository
git clone https://github.com/aozora-kenzuaozora-kenzu/Free-IPDB.git
cd Free-IPDB

# 2. Copy the environment template and add your tokens
cp .env.example .env

# 3. Run the updater via CLI
php updb.php
```

> [!NOTE]
> `.env` is listed in `.gitignore` and will never be committed to Git. `updb.php` is also restricted to CLI execution only (`PHP_SAPI === 'cli'`) for security.

---

## 📜 Data Attribution & Licensing

This project synchronizes free/lite IP databases provided by third-party vendors. Please ensure your usage complies with each provider's license terms:

- **MaxMind GeoLite2**: This product includes GeoLite2 data created by MaxMind, available from [https://www.maxmind.com](https://www.maxmind.com) (CC BY-SA 4.0 / GeoLite2 EULA).
- **IP2Location / IP2Proxy LITE**: Proxy database provided by [IP2Location LITE](https://lite.ip2location.com) (CC BY-SA 4.0).
- **IPInfo Lite**: IP geolocation & ASN database provided by [IPinfo.io](https://ipinfo.io).

> [!WARNING]
> Before publishing downloaded databases in a public repository, please review the redistribution terms of each respective data provider.
