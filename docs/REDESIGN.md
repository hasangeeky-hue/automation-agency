# The redesign (theme v6.0.0) and the previous site

This file records what changed in v6.0.0, where the previous site is kept, and how to go back to it.

## What v6.0.0 is

The site was redrawn: navy, brass and ivory ("Boardroom"), Mona Sans and Newsreader type, one
message (we build a small business its own control room of AI agents, dashboards and a database).

Redrawn pages (19):

| Address | Page |
|---|---|
| `/` | Homepage |
| `/services/` | All ten automations |
| `/services/website-in-8-hours/` | Website in under 8 hours |
| `/services/seo-automation/` | SEO automation |
| `/services/website-automation/` | Website automation |
| `/services/ad-tracking-automation/` | Ad tracking automation |
| `/services/live-google-tracking/` | Live Google tracking |
| `/services/email-automation/` | Email automation |
| `/services/whatsapp-automation/` | WhatsApp automation |
| `/services/ecommerce-automation/` | E-commerce automation |
| `/services/ecommerce-auto-setup/` | E-commerce auto-setup |
| `/services/database-automation/` | Database automation |
| `/industries/restaurants/` | Restaurants |
| `/industries/medical-practices/` | Medical practices |
| `/industries/law-firms/` | Law firms |
| `/industries/online-shops/` | Online shops |
| `/industries/tax-advisers/` | Tax advisers and accountants |
| `/industries/content-creators/` | Content creators |
| `/industries/marketing-teams/` | Marketing teams |

Kept as they were, in the new colours and with the new header and closing block: blog, articles,
guides, FAQ, About, and the legal pages. Their content lives in the WordPress database and was not touched.

Old service addresses are redirected (302, so the targets can still be changed):

| Old address | Goes to |
|---|---|
| `/services/regulated-professionals/` | `/industries/law-firms/` |
| `/services/medical-professionals/` | `/industries/medical-practices/` |
| `/services/ecommerce-retail/` | `/industries/online-shops/` |
| `/services/creators-coaches/` | `/industries/content-creators/` |
| `/services/freelancers-agencies/` | `/industries/marketing-teams/` |
| `/services/b2b-providers/` | `/industries/marketing-teams/` |
| `/services/service-professionals/` | `/services/` |
| `/marketing-automation/` | `/services/` |
| `/social-media-automation/` | `/services/` |
| `/business-launch/` | `/services/` |
| `/industries/` | `/services/` |

## How the new pages work

- The page HTML is static and sits in `redesign/pages/`. It is generated; do not edit it by hand.
- `redesign/routes.json` lists every address, its title and description, and the redirects.
- `inc/redesign.php` reads that list and serves the right page. It never writes to the database
  and creates no WordPress pages.
- `assets/js/aa-runtime.js` plus one `aa-tpl-*.js` per page type make the interactive parts work
  (the business switch, the sliders, the before and after views). `assets/css/aa-kit.css` styles them.
- `assets/css/aa-modal.css` restyles the consultation pop-up and the cookie banner on the new pages.
- `style.css` now carries the previous stylesheet in the new colours, for the pages that were not redrawn.
- The consultation pop-up (`inc/consultation.php`), the cookie banner and analytics are unchanged.
  The short form at the bottom of each page hands its two answers to that pop-up (`assets/js/aa-site.js`).
- three.js is no longer loaded. The old canvas decorations are hidden.

The sources and the build script are not in this repository. They are on the founder's computer in
`anthropos-website-redesign/` (`src/`, `partials/`, `wp/build-wp.js`). To change a redrawn page, edit
the source there and run `node wp/build-wp.js`, which rewrites the generated files in this theme.

## The previous site

- Version: **5.67.0**
- Commit: **41204a5** ("Release 5.67.0: Facebook domain verification tag")
- Branch that points at it: **`previous-site-v5.67.0`**

Everything of the previous design is in that commit: the dark glass look, the three.js hero, the
seven customer-segment service pages, the two standalone service pages and the old homepage.
`git show 41204a5:front-page.php` prints any old file without changing anything.

The old page data is also still in this version (`inc/segments.php`, `template-service.php`), unused
by the new pages, so old copy can be read or reused later.

## How to go back to the previous site

Git Updater only installs a version number higher than the live one, so going back is a new,
higher version that contains the old files.

```
git checkout main
git revert --no-edit <hash of the "v6.0.0" commit>
```

Then set the version to something above the live one (for example `6.0.1`) in two places:
`Version:` at the top of `style.css` and `ANTHROPOS_VERSION` in `functions.php`. Commit, push to
`main`, and update the theme in WordPress (Dashboard, Updates). If the theme shows as inactive
afterwards, activate it again under Appearance, Themes.

## Known gaps in v6.0.0

- The new pages are not listed in `wp-sitemap.xml` yet (they are virtual, not WordPress pages).
- `/privacy-policy/` returned "not found" on the live site before this version. The pop-up and the
  footer link to it, so the page needs to be published in WordPress.
- The About page still shows the old team section. It is no longer linked from the navigation.
- No WhatsApp number is set, so no WhatsApp button or line is shown anywhere.
- The theme prints its own browser-tab icon (the seal). The icon uploaded in WordPress (Settings,
  General) still shows the previous logo inside the admin area.
