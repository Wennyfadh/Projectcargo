# CargoTrace — Global Export Logistics Visibility Platform

> **PT Mayora Indah Tbk Export Supply Chain & Cargo Visibility Platform**  
> Built with Laravel 12, Tailwind CSS, Leaflet.js OpenStreetMap, Globe.gl 3D Earth Visualization, Chart.js, and Real-Time Multi-Currency & Telemetry Streaming.

---

## Overview

**CargoTrace** is an enterprise-grade shipment visibility and supply chain management web application tailored for **PT Mayora Indah Tbk**'s international export operations. The platform monitors multi-modal cargo movements (Sea, Air, Land) across 100+ export destination countries, providing real-time tracking, an interactive 3D Globe with great-circle arcs, foreign exchange volatility risk detection, 7-language localization, and live maritime telemetry feeds.

---

## Key Features

### 1. 🌍 Interactive 3D Earth Globe & 2D Flat Map Toggle
- **Instant 2D/3D View Switcher**: Effortlessly toggle between **2D Flat Map** (Leaflet.js / OpenStreetMap / Esri World Imagery) and **3D Earth Globe** (Globe.gl & Three.js WebGL) without losing active filters or fleet telemetry.
- **3D Great-Circle Curved Arcs**: Photorealistic arcs soaring across the curvature of the earth with animated pulsating dash light beams.
- **Mode-Specific Color Themes**:
  - 🚢 **Ocean Freight (Sea)**: Vibrant Teal (`#00a884`)
  - ✈️ **Air Cargo (Air)**: High-Altitude Sky Blue (`#0284c7`)
  - 🚛 **Overland Freight (Road)**: Highway Emerald (`#059669`)
- **Pulsing Radar Sonar Rings**: Dynamic expanding radar rings at the origin hub (PT Mayora Indah Tbk in Tanjung Priok / Tangerang, Indonesia) and international destination ports.
- **3D Vehicle Markers**: Live GPS pins representing cargo ships, airplanes, and logistics trucks positioned at their real-time coordinates.
- **Full Interactive Controls**:
  - 360-degree free rotation (click & drag)
  - Smooth zoom in/out (scroll wheel / pinch)
  - **🔄 Auto-Rotate** toggle mode with idle pause
  - **🎯 Reset View** to smoothly center on Indonesia and active routes
- **Floating Interactive Shipment Card**: Clicking any route arc or vehicle marker instantly displays a sleek glassmorphic card with shipment number, carrier, origin, destination, delivery status, and direct link to full tracking details.
- **Dual Availability**: Fully available on both the **Main Dashboard** and the **Shipment Tracking Detail** page (`/tracking/{id}`).

---

### 2. 🗺️ Multi-Modal Live 2D Tracking & Visual Maps
- **Uniform Multi-Modal Animation**: Synchronized pulse radar waves (2.4s rhythm) and custom SVG vehicle templates for **Sea Freight (Container Ship)**, **Air Cargo (Freighter Aircraft)**, and **Overland Freight (Semi-Trailer Truck)**.
- **Interactive OpenStreetMap & Tile Layers**: Multi-layer basemap switcher supporting Esri World Street Map, CartoDB Voyager, OpenStreetMap Standard, and Satellite Imagery.
- **Deterministic ETA & Delay Engine**: Categorizes delays into `ON_TIME`, `LOW_DELAY`, `MEDIUM_DELAY`, and `HIGH_DELAY` with automated delay reasons and hour adjustments.
- **Marine Weather Context**: Integrated with the Open-Meteo Marine Forecast API to display air temperature, wind speeds (knots and km/h), wave condition, and sea state for active ports and waypoints.

---

### 3. 💱 100% Real-Time Multi-Currency Monitoring (Zero Hardcoding)
- **Live External API Feeds**: Directly fetches genuine real-time FX exchange rates from Open Exchange Rates (`open.er-api.com`) with redundant fallback to `api.exchangerate-api.com` and cached backend proxies.
- **Global Multi-Currency Agnostic**: Supports 14 major world trading currencies (`USD`, `IDR`, `EUR`, `SGD`, `CNY`, `SAR`, `AED`, `PHP`, `MYR`, `JPY`, `GBP`, `AUD`, `THB`, `VND`).
- **1-to-1 Mode (Single Target Focus)**:
  - Custom amount input, quick amount chips (1, 100, 1,000, 10,000), and Mayora export presets (Kopiko FCL, Danisa FCL, Air Express, 12-Ton Tronton Truck).
  - Instant swap button (⇄), live exchange rate, and inverse rate display (`1 IDR = ... USD`).
- **1-to-Many Mode (Global Market Grid)**:
  - Multi-target currency cards with regional filter chips (`All`, `🌏 ASEAN`, `🇪🇺 Europe`, `🕌 Middle East`, `🇨🇳 East Asia`).
  - "Focus ➔" shortcut to immediately target any currency in 1-to-1 mode.
- **Change Detection Alert Engine**:
  - Compares live rates against session baselines in `localStorage`.
  - Configurable threshold (`≥ 0.10%`, `≥ 0.25%`, `≥ 0.50%`, `≥ 1.00%`).
  - Prominent alert banner highlighting triggered currency pairs, shift directions (`▲` / `▼`), delta values, and percentages.
- **Simulation Test Mode**:
  - Dedicated simulation buttons (`+1.5% Surge`, `-1.2% Drop`) with high-visibility warning notices cleanly separated from official live API feeds, plus a 1-click restore to live API rates.
- **Chart.js FX Visualizer**: Historical trend chart with 7-day, 14-day, and 30-day selectors alongside high/low/current statistics.
- **Central Bank Benchmark Rates**: Key policy rates for Bank Indonesia (BI Rate), Federal Reserve (Fed Funds), European Central Bank (ECB), Bank of England (BoE), People's Bank of China (PBOC), Bank of Japan (BOJ), and SOFR.

---

### 4. 🌐 Multilingual Localization (7 World Languages)
Instant reactive language switcher in the top navigation bar supporting complete translation coverage with zero hardcoded strings:
- 🇮🇩 **Indonesian (ID)**
- 🇬🇧 **English (EN)**
- 🇨🇳 **Mandarin Chinese / 简体中文 (ZH)**
- 🇸🇦 **Arabic / العربية (AR - Right-to-Left RTL)**
- 🇪🇸 **Spanish / Español (ES)**
- 🇫🇷 **French / Français (FR)**
- 🇷🇺 **Russian / Русский (RU)**

---

### 5. 📡 Real-Time Telemetry Marquee Ticker
- Top streaming marquee ticker displaying live port temperatures, weather conditions, central bank rate movements, and international shipping news headlines.

---

### 6. 🔐 Role-Based Access Control (RBAC)
- **Administrator**: Comprehensive operational oversight, carrier directory, user management, and audit logs.
- **Logistics Operator**: Route management, milestone event timeline updates, and exception resolution.
- **Global Buyer / Customer**: Scoped access restricted to viewing only their assigned consignments.

---

## Technology Stack

| Layer | Technologies |
|---|---|
| **Backend Framework** | PHP 8.3+, Laravel 12, MySQL 8.0, Laravel Sanctum |
| **Frontend UI** | Blade Templates, Tailwind CSS (Custom Ocean/Navy Theme), Vanilla JavaScript (ES6+) |
| **3D & 2D Mapping** | Globe.gl (Three.js WebGL 3D Globe), Leaflet.js 1.9.4, OpenStreetMap / Esri Tiles |
| **Data Visualization** | Chart.js 4.x (Bar, Doughnut, Line Charts) |
| **Live External APIs** | Open Exchange Rates API, Open-Meteo Marine Forecast API, World Time API |
| **Automated Testing** | PHPUnit 12 (100% Passing Feature Tests with `DatabaseTransactions`) |

---

## Installation & Setup Guide

### 1. Prerequisites
- [Laragon](https://laragon.org/) (or Apache/Nginx + MySQL 8.0 + PHP 8.3+)
- Composer 2+
- Git

### 2. Clone Repository & Setup Environment
```bash
git clone https://github.com/Wennyfadh/Projectcargo.git
cd Projectcargo

# Copy environment configuration
cp .env.example .env
```

### 3. Configure Database
Ensure MySQL is running, then create database `cargotrace`:
```sql
CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Update your `.env` configuration file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Install Dependencies & Generate Application Key
```bash
composer install
php artisan key:generate
```

### 5. Run Database Migrations & Comprehensive Seeders
```bash
php artisan migrate:fresh --seed
```

### 6. Start Development Server
```bash
php artisan serve --port=8000
```
Open your web browser and navigate to:  
👉 **`http://127.0.0.1:8000`**

---

## Demo Login Accounts

All pre-seeded demo accounts share the standard password: `password`

| Role | Email | Password | Scope |
|---|---|---|---|
| **System Admin** | `admin@admin.com` | `password` | Full Global Access |
| **CargoTrace Admin** | `admin@cargotrace.com` | `password` | Full Global Access |
| **Mayora Logistics Director** | `admin@cargotrace.mayora.co.id` | `password` | Internal Supply Chain Oversight |
| **Logistics Operator** | `operator@cargotrace.mayora.co.id` | `password` | Port & Fleet Dispatch |
| **Global Buyer (USA)** | `buyer.usa@asianfoodgrocer.com` | `password` | US Shipments Only |
| **Global Buyer (Europe)** | `buyer.europe@orientalgroup.nl` | `password` | European Shipments Only |
| **Global Buyer (Middle East)** | `buyer.middleeast@lulugroup.ae` | `password` | Gulf Region Shipments Only |

---

## Automated Testing Suite

CargoTrace features automated feature test coverage spanning authentication, multi-language switching, RBAC permissions, deterministic ETA calculations, and currency conversion workflows:

```bash
php artisan test
```

Test results summary:
```text
Pass: 23 passed (187 assertions)
```

---

## License & Attribution

Developed for **PT Mayora Indah Tbk Global Logistics Visibility Platform**.  
All product trademarks (Kopiko, Danisa, Torabika, Beng-Beng) are the registered property of PT Mayora Indah Tbk.
