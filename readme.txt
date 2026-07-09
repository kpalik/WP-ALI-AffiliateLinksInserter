=== Affiliate Links Inserter ===
Contributors:      yourname
Tags:              affiliate, links, keywords, airtable, monetization
Requires at least: 6.0
Tested up to:      6.6
Requires PHP:      8.0
Stable tag:        1.0.0
License:           GPL-2.0+
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Automatically insert affiliate links into your content based on keywords.
Includes click statistics, CSV import/export, and Airtable integration.

== Description ==

**Affiliate Links Inserter** replaces defined keywords in your posts and pages
with monetised affiliate links – automatically, without touching your content.

= Key features =

* **Keyword-based link insertion** – add any number of comma-separated keywords
  per link; the plugin replaces them in `the_content` filter.
* **Click statistics** – every click on an inserted link is tracked (privacy-safe
  SHA-256 IP hash). View totals and detailed logs per link.
* **Import / Export** – bulk-manage links via CSV. Export all links, edit in a
  spreadsheet, and re-import.
* **Airtable integration** – define a central link database in Airtable and pull
  it into WordPress on a schedule (hourly / twice daily / daily) or manually.
  Full field mapping lets you customise which Airtable column maps to which link
  property.
* **Per-link controls** – nofollow/sponsored, open in new tab, max replacements
  per post, enable/disable.

== Installation ==

1. Upload the `affiliate-links-inserter` folder to `/wp-content/plugins/`.
2. Activate the plugin through **Plugins > Installed Plugins**.
3. Go to **Affiliate Links > Add New** to add your first link.

== Airtable Setup ==

1. Create a table in Airtable with at least two columns: one for keywords
   (comma-separated) and one for the destination URL.
2. Generate a **Personal Access Token** at https://airtable.com/create/tokens
   with `data.records:read` scope on your base.
3. In WP Admin go to **Affiliate Links > Airtable Sync** and enter your
   token, Base ID, table name, and field mapping.
4. Click **Sync Now** or set an automatic schedule.

== Frequently Asked Questions ==

= Will it replace every occurrence of a keyword? =
By default, max 1 replacement per post. You can change this per link
(0 = unlimited).

= Does it modify my post content in the database? =
No. Replacement happens at render time via `the_content` filter. Your raw
content is untouched.

= How is visitor privacy handled? =
Only a SHA-256 hash of the IP address is stored – the original IP is never
saved to the database.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
First release.
