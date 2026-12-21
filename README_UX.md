# HorseLane · UX milestone handover

**21 December 2026 · Revision 0.4**

Start with [the UX specification](docs/UX_Design.md), [the terminology guide](docs/Terminology.md), [the visual overview](docs/ux/screens/HorseLane-Banners.png) and [the offline mockup](docs/ux/HorseLane-Personal.html). Extract the archive first. Open the HTML in a desktop browser. Try **Multiple horses → Diary → Willow → Hacking**, then switch to **Single horse** and return Home.

## Brief for Codex

Read the repository instructions, current functional specifications, UI design and both Markdown documents in this pack. Reconcile newer repository changes before editing. Follow the seven workstreams in UX-32 within the authorised milestone scope.

Start with the shared reference, then review language across the entire application in UX.2. Include earlier milestones, administration, accessible labels, emails and printed outputs. Use UX-22 for the review record and U19–U22 for acceptance. Report coverage and unresolved decisions. Keep technical identifiers and behaviour stable. Apply the terminology guide to subsequent work.

For UX.3 compare the personal portal with UX-06 through UX-11 and UX-18 through UX-19. Reuse the shared PHP templates, Bootstrap components and authorised sources. Keep existing business and public journeys working. The screenshots predate the wording review. Follow the agreed terminology when the sample copy differs.

Use the 36 separate WebP files in [the asset manifest](assets/banners/manifest.json). Match the nine page keys in UX-07. Treat this archive as a source pack. Map paths to the repository’s asset structure. Keep reference HTML, screenshots and sample identities out of the public web root. Never import the mockup’s in-memory records or demo switches into live pages.

For an implementation task, follow the scope given by Stu. Test real behaviour against UX-30 and UX-31. Report changes, any differences from the reference, tests run and any outstanding device or human checks.

## Files and fidelity

- `docs/ux/screens/{Spring,Summer,Autumn,Winter}/` contains nine desktop views per season. The Spirit view shows the common profile treatment.
- `docs/ux/screens/Single horse/` contains nine desktop comparisons. `Mobile/` contains 13 phone screenshots at 390 CSS px. `Examples/` covers extra profiles, writing, a result and filtered Diary and Care.
- `docs/ux/reference/` preserves the earlier yard, club and venue desktop and phone studies.
- `assets/banners/<page>/<season>.webp` contains scenic backgrounds only. Eight sets are 1254 × 294 px. The meadow set is 965 × 396 px. The files use the original generated artwork with strip edges removed. Allow for slight framing differences from the HTML’s embedded sheets. Use a separate overlay, responsive type and the authorised profile photograph. Check wide and high-density displays at actual size before release.

## Checks and limits

The offline prototype was checked in Chromium at 320, 360, 768 and 1440 CSS px. The diary checks covered combined filters, missing horse validation, saving and reopening a record, profile navigation and switching to one horse. Mobile screenshots were additionally captured at 390 px. These are browser simulations. The live application, device accessibility, authorisation and performance remain to be tested.

The mockup uses fixed dates, example payments and a simplified schedule. The greeting follows UK time. The season control changes the scenery only. Five-horse search, zero horses, permission changes and live completion or payment updates are specification cases. The personal diary, operational care and user access rules remain governed by their functional specifications.
