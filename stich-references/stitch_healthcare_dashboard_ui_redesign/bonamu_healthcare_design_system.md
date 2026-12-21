---
name: "Bonamu Healthcare"
description: "A clean, high-trust healthcare SaaS design system built on crisp white surfaces, subtle clinical blue accents, and clear typographic hierarchy."
---

## Overview

Bonamu Healthcare is a modern clinical operations and queue management system designed for clinic administrators, medical staff, and scheduling coordinators. The interface prioritizes clarity, scannability, and calm precision in high-frequency operational workflows.

Built in a **Corporate / Modern** style with minimalist restraint, the system pairs pure white and soft cool-neutral surfaces with subtle clinical blue accents. Visual hierarchy is driven by generous whitespace, structured tabular alignment, and clear typographic contrast rather than heavy borders or decorative gradients.

## Colors

The palette anchors on a trustworthy clinical blue (`#004AC6` / `#2563EB`) paired with crisp white (`#FFFFFF`) primary surfaces and subtle cool-tinted containers (`#F3F3FE`, `#EEF0FF`) for gentle sectioning.

- **Primary & Primary Container:** Used for primary actions (`Kelola Antrean`, `Tambah Jadwal`), active sidebar navigation states, and key interactive links.
- **Surfaces & Containers:** Pure white (`#FFFFFF`) cards and main canvas with subtle cool-neutral container tiers (`#F3F3FE`, `#EDEDF9`) and hairline `outline-variant` (`#C3C6D7`) borders.
- **Semantic Status:** `success` and `success-container` are reserved strictly for active clinic/doctor status (`Aktif`); `tertiary` / `error` are reserved for capacity warnings and destructive actions (`Keluar`).

```yaml
colors:
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#DCFCE7"
  on-success-container: "#14532D"
  primary-soft: "#EEF0FF"
  on-primary-soft: "#003EA8"
  light:
    primary: "#004AC6"
    on-primary: "#FFFFFF"
    primary-container: "#2563EB"
    on-primary-container: "#EEEFFF"
    secondary: "#495C95"
    on-secondary: "#FFFFFF"
    secondary-container: "#DBE1FF"
    on-secondary-container: "#182D63"
    tertiary: "#943700"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#FFEDE7"
    on-tertiary-container: "#581E00"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FFFFFF"
    on-background: "#191B23"
    surface: "#FFFFFF"
    surface-dim: "#D9D9E5"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F3F3FE"
    surface-container: "#EDEDF9"
    surface-container-high: "#E7E7F3"
    surface-container-highest: "#E1E2ED"
    on-surface: "#191B23"
    surface-variant: "#DFE1F4"
    on-surface-variant: "#434655"
    outline: "#737686"
    outline-variant: "#C3C6D7"
    inverse-surface: "#2E3039"
    inverse-on-surface: "#F0F0FB"
    inverse-primary: "#B4C5FF"
  dark:
    primary: "#B4C5FF"
    on-primary: "#002A78"
    primary-container: "#2563EB"
    on-primary-container: "#EEEFFF"
    secondary: "#B4C5FF"
    on-secondary: "#182D63"
    secondary-container: "#33467E"
    on-secondary-container: "#DBE1FF"
    tertiary: "#FFB596"
    on-tertiary: "#581E00"
    tertiary-container: "#7D2D00"
    on-tertiary-container: "#FFEDE7"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#11131B"
    on-background: "#E1E2ED"
    surface: "#11131B"
    surface-dim: "#11131B"
    surface-bright: "#373942"
    surface-container-lowest: "#0C0E16"
    surface-container-low: "#191B23"
    surface-container: "#1D1F27"
    surface-container-high: "#282A32"
    surface-container-highest: "#32343D"
    on-surface: "#E1E2ED"
    surface-variant: "#434655"
    on-surface-variant: "#C3C6D7"
    outline: "#8D90A0"
    outline-variant: "#434655"
    inverse-surface: "#E1E2ED"
    inverse-on-surface: "#2E3039"
    inverse-primary: "#0053DB"
```

## Typography

**Mulish** provides crisp geometric clarity for page titles, KPI metrics, and section headings. **Radio Canada Big** delivers high legibility for operational tables, navigation labels, and form controls. **Source Code Pro** is used for clinic department codes (`PGT`, `ANK`, `IMN`) and time ranges with `tabular-nums`.

```yaml
typography:
  display-md:
    fontFamily: "Mulish"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-md-mobile:
    fontFamily: "Mulish"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Mulish"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Mulish"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 28px
    letterSpacing: -0.15px
  title-lg:
    fontFamily: "Mulish"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Radio Canada Big"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.25px
  label-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.3px
  mono-sm:
    fontFamily: "Source Code Pro"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
```

## Layout & Spacing

The application uses a persistent **left sidebar navigation** (`256px` width on desktop `lg:`, collapsible drawer on mobile) paired with a fluid main workspace (`max-w-[1440px]`). A strict `4px` / `8px` spacing scale ensures consistent rhythm across KPI cards, data tables, and form controls.

- **Desktop (`>= 1024px`):** Persistent sidebar + sticky top utility bar + 5-column KPI summary grid + 12-column asymmetric split (`col-span-7` for *Jadwal Dokter Hari Ini*, `col-span-5` for *Master Data Poli*).
- **Mobile (`< 1024px`):** Single-column flow with a sticky top bar containing a menu toggle for the slide-over sidebar, stacked KPI cards (`grid-cols-1` or `sm:grid-cols-2`), and horizontally scrollable or stacked data tables.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 32px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **low-contrast hairline outlines** (`outline-variant`) and subtle tonal surface contrast (`surface` `#FFFFFF` cards over `surface-container-low` `#F3F3FE` subtle canvas regions or clean white with crisp `1px` borders). Heavy drop shadows and decorative gradients are avoided; only floating menus or modals use a soft ambient shadow.

## Shapes

Clean, approachable geometric corners unify cards, buttons, and table badges without feeling overly playful.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are crisp and understated—hover states and sidebar drawer toggles respond immediately without distracting bounce or decorative looping animations.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Clear, professional, and operational in **Indonesian** (matching the Bonamu clinic domain: *Selamat Datang, Admin Bonamu*, *Jadwal Dokter Hari Ini*, *Master Data Poli*).
- **Capitalisation:** Title Case for navigation items, card headers, and button labels (`Kelola Antrean`, `Tambah Poli`); uppercase tracking for table column headers and KPI category labels (`CABANG KLINIK`, `DOKTER`, `STATUS`).
- **Numbers & Dates:** Tabular numerals (`tabular-nums`) for all counts, quotas (`10 Pasien`), and time ranges (`07:00 - 23:00`). Full Indonesian date format (`Hari Minggu, 29 November 2026`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
