=== HexaThemes ===
Contributors: tmzaappl
Tags: page builder, templates, skins, starter sites, hexabuilder
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ready-made website skins for the HexaBuilder page builder. Import a complete page, then change the logo, texts, contact details and colours from one simple panel.

== Description ==

HexaThemes is an add-on for the HexaBuilder page builder (the free or the PRO edition). It adds a **Skins** screen to the HexaBuilder menu:

* See every skin as a thumbnail, open a full live preview with sample content, then import it as a new draft page.
* Every imported skin has its own panel where you can quickly replace the logo and photos, change the company name, texts, contact details, map position and colours.
* If a skin needs another plugin (for example a form plugin), HexaThemes tells you which one, whether it is active, and gives you an Install or Activate button. A skin that depends on a plugin cannot be imported until that plugin is active.
* Pages made from skins are normal HexaBuilder pages. You can fine-tune them in the builder at any time, and they keep working if you deactivate HexaThemes.
* If you changed a page in the builder and then change its skin settings, HexaThemes asks before overwriting your changes and keeps a revision.

HexaThemes does not contact any external server. Skins are bundled with the plugin.

Included skins (all built only with free HexaBuilder widgets):

* **ApexCraft - Local Services**: renovation, electrical, plumbing or HVAC business.
* **Ember & Oak - Restaurant & Cafe**: menu with prices, story, gallery, guest reviews, opening hours and map.
* **Vitalis - Clinic & Physiotherapy**: services, team, visit steps, patient reviews and a booking form.
* **Velvet - Beauty Salon**: price list, gallery, reviews, online booking link, social media and map.
* **Lumen - Creative Portfolio**: gallery, showreel video, about, services, testimonials and a contact form.
* **Ledger - Accounting & Law Office**: services, how you work, key numbers, FAQ, contact details and map.

Skins marked "needs Contact Form 7" use that plugin for their form; HexaThemes shows an Install button for it.

Requires the HexaBuilder plugin, version 1.6.0 or newer.

== Installation ==

1. Install and activate HexaBuilder.
2. Upload HexaThemes to `/wp-content/plugins/` and activate it.
3. Open HexaBuilder > Skins, choose a skin and click "Import as a new page".

== Frequently Asked Questions ==

= Does it work with HexaBuilder Free? =
Yes. Skins that need PRO widgets will say so; the bundled skin uses only free widgets.

= What happens if I deactivate HexaThemes? =
Pages you created from skins stay as they are. Only the Skins screen disappears.

== Changelog ==

= 0.3.0 =
* Every skin has a thumbnail on the Skins screen.
* Preview: see the whole skin with sample content, rendered by HexaBuilder and your theme, before importing it. The preview has an Import button.
* Preview pages are hidden from the Pages list and removed on uninstall.

= 0.2.0 =
* Five new free skins: Ember & Oak (restaurant), Vitalis (clinic), Velvet (beauty salon), Lumen (portfolio), Ledger (accounting and law office).
* New skin panel field: gallery (choose several images at once).

= 0.1.1 =
* Requires PHP 8.3 or newer (shows a notice and stays inactive on older PHP).
* Free and PRO copies can no longer run at the same time; the Free copy is switched off when PRO is active.
* Fix: the Skins screen now loads its stylesheet and script (wrong file paths in 0.1.0).

= 0.1.0 =
* First release: skins screen, import, per-skin customization panel, required-plugin checks, ApexCraft skin.
