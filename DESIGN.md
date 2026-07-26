---
name: Aoi.Kagase Works
description: A restrained personal portfolio organized as a living technical directory.
colors:
  paper: "oklch(98% .008 255)"
  surface-input: "oklch(100% 0 0)"
  surface-subtle: "oklch(100% 0 0 / .22)"
  surface-inactive: "oklch(94% .008 260)"
  ink: "oklch(24% .045 267)"
  ink-inactive: "oklch(49% .018 260)"
  blue: "oklch(49% .17 264)"
  blue-deep: "oklch(36% .11 266)"
  mist: "oklch(91% .025 255)"
  apricot: "oklch(70% .15 52)"
  danger: "oklch(44% .16 25)"
  danger-strong: "oklch(42% .17 28)"
  line: "oklch(54% .045 265 / .5)"
  line-soft: "oklch(78% .025 260)"
  muted: "oklch(43% .035 264)"
typography:
  display:
    fontFamily: '"Share Tech", "Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "1.625rem"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "0.02em"
  body:
    fontFamily: '"Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "1rem"
    fontWeight: 500
    lineHeight: 1.75
  label:
    fontFamily: '"Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "0.875rem"
    fontWeight: 700
  meta:
    fontFamily: '"Share Tech", "Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "0.8125rem"
    fontWeight: 400
  brand:
    fontFamily: '"Share Tech", "Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.045em"
  badge:
    fontFamily: '"Share Tech", "Noto Sans JP", "Noto Sans CJK JP", sans-serif'
    fontSize: "0.72rem"
    fontWeight: 400
    lineHeight: 1.15
rounded:
  sharp: "1px"
spacing:
  xs: "0.5rem"
  sm: "0.75rem"
  md: "1rem"
  lg: "1.5rem"
  xl: "clamp(2.25rem, 5vw, 4.5rem)"
  2xl: "clamp(3.5rem, 8vw, 7.5rem)"
components:
  button-primary:
    backgroundColor: "{colors.blue}"
    textColor: "{colors.paper}"
    rounded: "{rounded.sharp}"
    padding: "0.55rem 0.9rem"
    height: "2.75rem"
  button-quiet:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sharp}"
    padding: "0.55rem 0.8rem"
    height: "2.75rem"
  input:
    backgroundColor: "{colors.surface-input}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sharp}"
    padding: "0.6rem 0.7rem"
---

# Design System: Aoi.Kagase Works

## Overview

**Creative North Star: "The Personal Directory Ledger"**

Aoi.Kagase Works presents a maker's games, software, comics, and notes as a continuously maintained directory, not a promotional campaign. Cool paper, navy rules, compact metadata, and blue navigational marks make the work easy to scan while retaining the warmth of a personal archive.

The system is deliberately restrained: the content is the personality. It favors modest type scale, direct routes, and low-friction records over oversized statements, card grids, or decorative spectacle.

**Key Characteristics:**

- Paper-like light surfaces with navy structural rules.
- Directory rows and records rather than marketing cards.
- Technical display type used for names, dates, labels, and navigational cues.
- Blue is directional; apricot is reserved for keyboard focus and fresh status.

## Colors

The palette is a cool, high-legibility writing surface with a single saturated navigational accent.

### Primary

- **Directory Blue:** links, current navigation, directional arrows, and primary actions. It indicates where to go next, never broad decoration.
- **Deep Navy:** headings, primary text, and strong structural borders that anchor the directory rhythm.

### Secondary

- **Apricot Signal:** keyboard focus and the small “NEW” state. Its rarity keeps interactive and fresh content easy to find.

### Neutral

- **Cool Paper:** the default page and elevated-surface background.
- **Mist:** quiet hover fills and grouped controls.
- **Soft Rules:** low-emphasis row dividers; use the stronger rule only for meaningful boundaries.
- **Muted Ink:** supporting descriptions and metadata while preserving readable contrast.

**The Directional Blue Rule.** Use the blue accent for movement, selection, and actionable emphasis; do not use it to fill large decorative areas.

## Typography

**Display Font:** Share Tech, with Noto Sans JP / Noto Sans CJK JP fallback.

**Body Font:** Noto Sans JP, with installed Noto Sans CJK JP and system sans-serif fallback.

**Character:** Share Tech gives directory labels, dates, and work names a precise technical cadence. Noto Sans JP keeps Japanese body copy stable and highly readable at the base size across Windows and Android.

### Hierarchy

- **Display:** used for page titles and the site mark; compact and firm rather than oversized.
- **Section:** used for directory and section headings; a small step above body copy keeps density intentional.
- **Row title:** used for work and blog names; supports quick scan without competing with the page title.
- **Body:** 1rem with 1.75 line-height; article content remains within a 72ch reading measure.
- **Label / Meta:** 0.875rem and 0.8125rem for controls, dates, categories, and supporting metadata.
- **Brand / Badge:** 1.125rem for the site mark and 0.72rem for compact “NEW” status marks.

**The Modest Headline Rule.** Titles organize the page; they do not become the page's main visual event.

## Layout

The main shell is fluid up to 82rem with 1rem side gutters, narrowing to 0.625rem on the smallest screens. Reading articles use a narrower 48rem shell. Spacing follows a compact 0.5rem–1.5rem working rhythm, with responsive large section gaps only where page-level separation is needed.

Desktop directories may use two columns or multi-column rows. At 48rem, navigation becomes a controlled menu and content groups collapse to one column; at 30rem, metadata and definition lists stack rather than compressing text.

**The Record Rhythm Rule.** Group information in rows separated by fine rules, then use generous space only between distinct records or sections.

## Elevation & Depth

The site is flat by default. Depth comes from paper-toned surfaces, borders, and row dividers rather than floating cards. The analytics dialog is the sole deliberate elevation, using a crisp offset blue shadow to signal a temporary foreground decision.

**The Rule-First Depth Rule.** Establish hierarchy with rules and tonal changes before introducing elevation.

## Shapes

Corners are intentionally near-square (1px) and borders are thin, precise, and navy-tinted. The only recurring geometry beyond rules is the small pixel/folder motif, which reinforces the directory metaphor without becoming an illustration system.

## Components

### Buttons

- **Shape:** near-square corners with a 2.75rem minimum height for touch use.
- **Primary:** Directory Blue with Cool Paper text for positive actions.
- **Quiet:** Cool Paper with navy text for secondary or reversible actions.
- **Focus:** a 0.2rem Apricot outline offset from the control; preserve it in every interactive state.

### Inputs / Fields

- **Style:** Cool Paper input surface, thin tinted rule, and 0.6rem × 0.7rem padding.
- **Focus:** the shared Apricot focus outline, not a color-only border shift.
- **Error:** Danger Strong reinforces the invalid state while the nearby message explains recovery.

### Navigation

Navigation is text-led, bold, and divided by fine rules. The active or hovered item gains Directory Blue plus an underline. On small screens it becomes a bordered, single-column menu controlled by an explicitly labelled button.

### Directory Rows

Directory rows are the signature component: a clear title, compact source/date/type metadata, a directional mark, and a subtle rule between records. They are links when an external destination exists, not decorative containers.

### Containers

Panels use Cool Paper or Mist surfaces, thin rules, and no rounded-card treatment. The analytics dialog may use the offset blue shadow because it temporarily sits above the record layer.

## Do's and Don'ts

### Do:

- **Do** use the cool paper, navy rule, and blue-direction system consistently across public and admin surfaces.
- **Do** keep controls at least 2.75rem high and retain the Apricot focus outline.
- **Do** make lists and routes readable as records before adding any decorative treatment.
- **Do** use responsive stacking for metadata and multi-column groups below 48rem.

### Don't:

- **Don't** turn directory rows into soft, rounded card grids.
- **Don't** use large hero typography or oversized personal branding.
- **Don't** use blue as a generic background color or apricot as routine decoration.
- **Don't** remove borders, focus indication, or meaningful metadata to make the interface look simpler.
