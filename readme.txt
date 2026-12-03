=== Alchemy Forms ===
Contributors: websitealchemy
Tags: forms, form builder, contact form, multi-step forms, entries
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 3.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted WordPress form builder — drag-and-drop fields, per-form styling, multi-step forms with conditional logic, and an entries dashboard with CSV export.

== Description ==

Alchemy Forms is a lightweight, self-hosted form builder for the Website Alchemy client portfolio.

**Features**

* Drag-and-drop field builder: text, email, phone, URL, number, date, paragraph, dropdown, radio, checkbox, single checkbox, file upload, hidden fields, HTML content blocks, and step breaks
* Multi-step forms with a progress bar and Back/Next navigation
* Per-field conditional visibility and per-field placeholder text
* Per-form styling: the Style panel is organized by component (Title/Label/Inputs/Placeholder/Button/Steps/Container), each with its own colors and, where it renders text, its own independent font, weight, and size (curated Google Fonts)
* Entries dashboard with CSV export and email notification (any number of recipients supported) on each submission
* Optional email marketing sync on submission — Flodesk, AWeber, or Mailchimp, with field mapping and audience/list/segment assignment
* Optional Cloudflare Turnstile spam-challenge verification, configured once for the whole site
* Optional Stripe payment collection — a fixed price or a visitor-entered amount, via Stripe's hosted Checkout page (card details never touch this site)
* One-click import from a Ninja Forms `.nff` export
* Spam honeypot and nonce-verified submissions
* On WordPress 6.9+: read-only WordPress Abilities API support, so an AI client connected through the WordPress MCP Adapter can list forms and inspect their fields, settings, and submitted entries — see "Abilities API support" below

== Installation ==

Not distributed via WordPress.org. Download the latest release zip from the GitHub repository's Releases page and upload it via **Plugins → Add New → Upload Plugin**. After the first install, updates are checked against the GitHub repo directly and show up as a normal "Update available" notice on the Plugins page.

== Abilities API support ==

Requires **WordPress 6.9+** (the plugin itself still works on older versions — this integration simply doesn't register on them, with no errors or notices). No setup needed; it registers automatically once the site is on 6.9+.

Alchemy Forms registers three **read-only** abilities in the `alchemy-forms` category, so an AI client connected through the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) can list and inspect forms and entries. None of them can create, update, or delete anything.

* `alchemy-forms/list-forms` — lists forms (ID, title, status, embed shortcode). Optional `title` (partial match) and `status` filters.
* `alchemy-forms/get-form` — input `form_id`. Returns every field (uid, label, type, required, width, options, order, its show/hide `conditions` exactly as stored, an "html" field's `content`, and any other per-field setting such as placeholder text under a field-level `settings` object) and the form's own settings (recipients, submit button text, success message, and other per-form configuration). Stored integration API keys/secrets are always stripped from the response, even though the permission check below already restricts this to administrators.
* `alchemy-forms/get-entries` — input `form_id`, optional `entry_id`, `limit` (default 20, max 100), and `offset`. Returns submitted entries newest-first with their field values and submission timestamp.

All three require `manage_options` — entries can contain personal information submitted by site visitors, so this is intentionally not loosened to a lower capability.

== Changelog ==

= 3.5.0 =
* Mailchimp tags. On the Mailchimp tab, add tags to everyone who submits, and/or pick a dropdown, radio or checkbox field and choose which tag(s) each answer adds — e.g. a newsletter picker where "Practice News (weekly)" adds the tag "Practice News" and "All Newsletters" adds all four. Tags are only ever added (never removed, and existing tags on the contact are untouched), and Mailchimp creates a tag the first time it's used. A checkbox field can add several answers' tags at once. Nothing changes for forms that don't use it.
* The Ninja Forms importer now carries over dropdown/radio/checkbox option values: when options have stored values that differ from their labels (a newsletter picker is the typical case), they're set up as the Mailchimp tag mapping — with a value of "all" given every other option's tag — and the import summary says so. Mailchimp is left switched off, because a Ninja Forms export doesn't include the API key or audience; connect it on the Mailchimp tab.

= 3.4.0 =
* File upload fields have an "Allow multiple files" option — visitors can pick up to 10 files at once (PDF/JPG/PNG, 5MB each). Every file is checked before any is saved, an error names the offending file, and the entry, notification email attachments and entry view list/link every file.
* New Style options for the file upload box (Inputs tab, under "File upload fields"): box padding (the box had a fixed 16px inner padding, which made upload fields look like they had extra spacing regardless of the form's gap setting), box background color, a "Transparent background" switch, and the text color for the "No file chosen"/hint text (previously labelled "File upload hint color") — e.g. white text on a transparent box over a dark background.
* New Button options: its own corner radius (leave empty to keep matching the Container tab's radius; large values give a pill shape) and a margin on each side that accepts negative values, applied to the Submit button and the multi-step Next/Back buttons. Both are off by default — existing forms look exactly as before.

= 3.3.1 =
* Fixed the Ninja Forms importer skipping dropdown ("listselect") fields with a "fields aren't supported" warning, even though the import page lists dropdowns as carried over. They now import as dropdown fields with their label, required flag and options, and can be used as a condition trigger like any other imported field. (Multi-select dropdowns, "listmultiselect", are still skipped — there's no equivalent field type.)

= 3.3.0 =
* Added a form-level "Hide labels, show placeholders only" setting (Form Settings box). Text, email, phone, URL, number and paragraph fields hide their label and show their placeholder instead — or the label text itself if no placeholder is set (with a * when required) — and a dropdown shows its label as its first option. Radio buttons, checkboxes, dates and file uploads have no placeholder to carry the label, so they keep it. Hidden labels remain in the page for screen readers. Off by default; the existing per-field "Hide label" option is unchanged.

= 3.2.0 =
* `alchemy-forms/get-form` now returns each field's complete stored definition, not just uid/label/type/required/width/options/order: a `conditions` property with its show/hide rule exactly as stored (or null), a `content` property for an "html" field's markup (or null for every other type), and a per-field `settings` object holding anything else that field has stored (placeholder text, hide_label, a hidden field's source/static_value, and any future per-field setting, automatically, with no ability update needed). Still read-only, still requires manage_options, still strips integration API keys/secrets.

= 3.1.1 =
* Add read-only Abilities API integration for MCP clients (WordPress 6.9+ only) — `alchemy-forms/list-forms`, `alchemy-forms/get-form`, `alchemy-forms/get-entries`. See "Abilities API support" above.

= 3.1.0 =
* Added a "Mobile" tab to the Style panel (applied at 560px and narrower): container padding, title font size, and a toggle to let the form ignore its own Container width limit on phones. Note this only removes Alchemy Forms' own width limit — it can't override spacing a page builder adds around the shortcode (e.g. a Beaver Builder module's margin); that's fixed in the page builder itself.

= 3.0.2 =
* Fixed forms overflowing off the right edge of the screen on mobile. Cause: CSS Grid (and flexbox) items don't shrink below their content's natural width by default — one wide-enough field (a `<select>` with long option text, the file upload input's native minimum width) was forcing the whole row, and therefore the whole form, wider than the screen. Confirmed live on a real form before and after the fix.
* Added `overflow-wrap: break-word` as a safety net against a long unbroken string (a long URL or email in field content) causing the same kind of overflow in the future.

= 3.0.1 =
* Added "Krub" to the curated Google Fonts list.
* Added a "Container width" setting (Container tab) — previously fixed at 720px.
* Added an independent "File upload button hover color" setting (Inputs tab) — previously always an auto-darkened version of the Focus color, with no way to set it directly.

= 3.0.0 =
* Added Stripe payment collection. Turn it on per form in the new Payment box: a fixed price or let the visitor enter their own amount, in USD/NZD/AUD/GBP/EUR/CAD. Uses Stripe's own hosted Checkout page — card details never reach this site. A submission that requires payment holds its data until payment is confirmed (both by the visitor's return to the page and by a webhook, so a payment is still recorded even if they close the tab before coming back), then saves the entry, sends the notification email, and syncs any enabled email-marketing integration exactly like a normal submission — with the amount paid added to the entry.
* Connect Stripe once under Alchemy Forms → Settings (a Secret Key, plus a Webhook Signing Secret for the webhook URL shown there).

= 2.5.0 =
* Added a Mailchimp integration — a third Email Marketing tab alongside Flodesk and AWeber. Connect with an API key, pick an audience, map email/first/last name fields.

= 2.4.0 =
* The Style panel is redesigned around 7 component tabs — Title, Label, Inputs, Placeholder, Button, Steps, Container — and every tab now owns its own color(s) plus, where it renders text, its own independent Google Font, weight, and font size. Nothing is shared across tabs any more (previously Primary/Border/Muted colors and the Heading/Body fonts applied to several components at once, which made it unclear what a given setting actually affected).
* Added a "Title" tab for the main form heading, and a "Success message" section on the Container tab — both previously had no dedicated color/font controls at all.
* Forms saved before this update keep rendering exactly as they did — each new field falls back to its old shared equivalent until the form is next edited and saved, at which point it moves onto the new independent fields.

= 2.3.1 =
* The builder screen now busts any admin-theme/plugin max-width it inherits so it always uses the full browser width, instead of leaving empty space on the right on wide screens.
* Widened the Style and sidebar (Publish/Settings/Email Marketing/Usage) columns from 280px to 340px so tabs wrap less and dropdowns/color pickers have more room.

= 2.3.0 =
* Replaced the single "Font pairing" preset with independent Heading font, Body font, and Placeholder font pickers — each a dropdown of ~30 curated Google Fonts (plus two no-load system-font options) with its own font weight (Light through Extrabold). Forms saved under the old preset system keep rendering exactly as before until next edited and saved.
* The Style panel has a new "Typography" tab holding all of the above, moved out of the Colors tab.

= 2.2.0 =
* The Style panel is now tabbed (Colors/Label/Inputs/Button/Steps/Container) instead of one long scroll with section headers, matching the Email Marketing tabs.

= 2.1.0 =
* Added AWeber integration via OAuth2 — connect once under Alchemy Forms → Settings (Client ID/Secret + a "Connect to AWeber" button), then enable it per form with its own list picker and field mapping.
* Email Marketing is now Flodesk/AWeber tabs instead of one flat panel, now that there are two providers to keep separated.

= 2.0.0 =
* Added Cloudflare Turnstile spam-challenge integration. New global "Alchemy Forms → Settings" page holds the site key/secret key (one Turnstile site covers the whole domain); each form gets its own "Require Cloudflare Turnstile verification" checkbox once those keys are set.

= 1.9.2 =
* Fixed the multi-step Back button not picking up the Button section's colors — it was styled as a separate transparent/outlined secondary button; now matches Next/Submit exactly.

= 1.9.1 =
* Added a "Secondary text color" option (Colors section) for the "Step X of Y" label, file upload hint text, success message text, and the Back button's hover border — previously all hardcoded to one fixed color.

= 1.9.0 =
* Added a "Text color" option for the submit/Next button, previously hardcoded white.
* Added a "Step indicator color" (Steps section) for the progress bar and step titles on multi-step forms, previously tied to Primary color.
* The always-visible sidebar (Publish/Form Settings/Email Marketing/Usage) now has clearly bordered, distinctly-shaded boxes instead of relying on subtle default spacing.

= 1.8.1 =
* Added a "Placeholder font" option, independent of the Font pairing used for real input text — defaults to matching the body font, so nothing changes unless you pick something else.

= 1.8.0 =
* Added a "Drop shadow" toggle plus color/opacity/blur controls for the form container, replacing the previously fixed shadow.
* Added a "Placeholder text style" option (Normal/Italic) so placeholder hints can look visually distinct from real input text.
* Added a "Space above button" control for the gap between the fields and the submit button/nav row, previously a fixed 1.75rem.

= 1.7.1 =
* Added a loading spinner to the submit button while an AJAX submission is in progress.

= 1.7.0 =
* The Flodesk segment picker now fetches real segment names from your account instead of requiring segment IDs to be copied in by hand — click "Refresh segments from Flodesk" after entering an API key.
* Forms now submit via AJAX instead of a normal page POST — no more full page reload and scroll-to-top on every submission, whether it succeeds or shows a validation error.

= 1.6.0 =
* Added optional placeholder text for text-like fields (single line text, email, phone, website/URL, number, paragraph text). Purely supplementary — the field's label still always renders, including when "Hide label" is on.

= 1.5.0 =
* Added Style controls for submit button width (auto/full) and alignment, and container padding and border width — all previously fixed values.

= 1.4.1 =
* Publish, Form Settings, Email Marketing, and Usage are now always visible in a sidebar next to the Style panel, instead of hidden behind a "Settings" button.
* Fixed the plugin's listed URL (websitealchemy.co.nz → websitealchemy.com).

= 1.4.0 =
* Added an Email Marketing panel: sync submissions to a Flodesk audience via API key, with email/first name/last name field mapping and segment ID assignment.

= 1.3.0 =
* Added Single Checkbox and Hidden Field types, and taught the Ninja Forms importer to map onto them (including resolving common `{wp:...}` merge tags on hidden fields).

= 1.2.0 =
* The "Send submissions to" setting now accepts multiple email addresses, separated by commas, instead of exactly one.

= 1.1.2 =
* Fixed a bug where a leading, trailing, or consecutive page-break could leave a multi-step form's last step without a Submit button, or reopen the form on the wrong step after a validation error.
* Fixed a bug where a checkbox- or file-triggered condition, if imported from Ninja Forms, silently dropped the dependent field's answers on every submission.
* Fixed orphaned file uploads left behind in the Media Library when a submission with multiple file fields failed validation.
* Deduplicated the style defaults hardcoded in two places.

= 1.1.1 =
* First release as Alchemy Forms (renamed from WA Forms). Code review pass completed; GitHub-based automatic updates wired in.
