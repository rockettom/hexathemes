=== HexaThemes ===
Contributors: hexaapp
Tags: page builder, templates, skins, starter sites, hexabuilder
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.19.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ready-made website skins for the HexaBuilder page builder. Import a page, then change the logo, texts and colours in one simple panel.

== Description ==

HexaThemes is an add-on for the HexaBuilder page builder (the free or the PRO edition). It adds a **Skins** screen to the HexaBuilder menu:

* See every skin as a thumbnail, open a full live preview with sample content, then import it as a new draft page.
* Every imported skin has its own panel where you can quickly replace the logo and photos, change the company name, texts, contact details, logo size and link, fonts and colours.
* If a skin needs another plugin (for example a form plugin), HexaThemes tells you which one, whether it is active, and gives you an Install or Activate button. A skin that depends on a plugin cannot be imported until that plugin is active.
* Pages made from skins are normal HexaBuilder pages. You can fine-tune them in the builder at any time, and they keep working if you deactivate HexaThemes.
* If you changed a page in the builder and then change its skin settings, HexaThemes asks before overwriting your changes and keeps a revision.

This is HexaThemes PRO. The free skins, all fonts and the list of PRO skins are in the plugin; the layouts and photos of a PRO skin are downloaded from hexaapp.org when you import it. See "External services" below for the map that a few skins show.

Everything described here, and every skin listed below, is free and fully working. There are no locked features, trial periods or licence keys in this plugin. A separate HexaThemes PRO plugin with more skins (built on HexaBuilder PRO widgets) is available from [hexaapp.org](https://hexaapp.org/); it is never needed for the free skins.

Included skins (all built only with free HexaBuilder widgets):

* **ApexCraft - Local Services**: renovation, electrical, plumbing or HVAC business.
* **Ember & Oak - Restaurant & Cafe**: menu with prices, story, gallery, guest reviews, opening hours and map.
* **Vitalis - Clinic & Physiotherapy**: services, team, visit steps, patient reviews and a booking form.
* **Velvet - Beauty Salon**: price list, gallery, reviews, online booking link, social media and map.
* **Lumen - Creative Portfolio**: gallery, showreel video, about, services, testimonials and a contact form.
* **Ledger - Accounting & Law Office**: services, how you work, key numbers, FAQ, contact details and map.
* **Haven - Guesthouse & B&B**: rooms with prices, highlights, gallery, things to do nearby, a guest review and booking.
* **Torque - Car Repair & Service**: price list, how it works, workshop photos, reviews, contact cards and map.
* **Evermore - Weddings & Events**: services, packages, how you work, gallery, love notes and an enquiry form.

Skins marked "needs Contact Form 7" use that plugin for their form; HexaThemes shows an Install button for it.

Requires the HexaBuilder plugin, version 1.6.0 or newer.

== Installation ==

1. Install and activate HexaBuilder.
2. Upload HexaThemes to `/wp-content/plugins/` and activate it.
3. Open HexaThemes > Skins, choose a skin and click "Import as a new page".

== Frequently Asked Questions ==

= Does it work with HexaBuilder Free? =
Yes. Skins that need PRO widgets will say so; the bundled skins use only free widgets.

= What happens if I deactivate HexaThemes? =
Pages you created from skins stay as they are. Only the Skins screen disappears.

= Where do the sample photos come from? =
From StockSnap.io, under the CC0 licence: free for personal and commercial use, no attribution required. Each skin folder has a CREDITS.txt with the source of every photo. Replace them with your own photos whenever you like.

= Which fonts do the skins use? Do they load anything from Google? =
Every skin has its own font pair, bundled with the plugin and served from your own site (no requests to Google Fonts): ApexCraft - Manrope and Inter, Ember & Oak - Fraunces and DM Sans, Vitalis - Figtree and Nunito Sans, Velvet - Cormorant Garamond and Jost, Lumen - Space Grotesk and Inter, Ledger - Source Serif 4 and Source Sans 3, Haven - Lora and Nunito Sans, Torque - Oswald and Barlow, Evermore - Playfair Display and Lato. Only the Latin and Latin Extended characters are included, and only the fonts of the skin on the current page are loaded. All fonts are under the SIL Open Font License 1.1 (fonts/<font>/OFL.txt). To use your theme's fonts instead, choose "Theme fonts" in the skin panel.

= Which map do the skins use? =
Google Maps, found by the address from the skin panel. To protect your visitors' privacy (GDPR), the map loads only after the visitor clicks "Show map"; until then nothing is sent to Google. The "Open in Google Maps" link works without loading the map.

== Screenshots ==

1. The Skins screen: every skin as a thumbnail, with filters and its required plugins.
2. A skin page made in one click (Ember & Oak, restaurant).
3. The skin settings in tabs: logo, texts, contact details, photos, fonts and colours.

== External services ==

HexaThemes PRO connects to these services from wp-admin. Visitors of the site are not affected:

* **hexaapp.org** (the author of the plugin). When an administrator opens the Skins screen, the plugin asks for the list of PRO skins (at most every 6 hours; no data about the site is added to what WordPress sends with every request: its version and the address of the site). When you import a PRO skin, or change or preview one whose files are not on the site yet, the plugin sends the licence key, the number and the unique id of the installation, to check the licence and to download the files. hexaapp.org passes them on to Freemius and does not store them. Terms: https://hexaapp.org/terms/ , privacy policy: https://hexaapp.org/privacy-policy/ .
* **Freemius** (licences, payments and updates of the PRO plugin). Terms: https://freemius.com/terms/ , privacy policy: https://freemius.com/privacy/ .

Two things in the skins can connect to third parties, and only when a visitor or an administrator acts:

* **Google Maps** (some skins have a map section, shown by the HexaBuilder map widget). The map is not loaded with the page. Only when a visitor clicks "Show map" does their browser load the Google Maps embed for the address entered in the skin panel; Google then receives the visitor's IP address and browser data. The "Open in Google Maps" link only opens google.com/maps in a new tab. Google terms: https://policies.google.com/terms , privacy policy: https://policies.google.com/privacy .
* **WordPress.org** (only in wp-admin). When a skin needs another plugin, such as Contact Form 7, the Install button uses the standard WordPress plugin installer, which downloads that plugin from WordPress.org. WordPress.org privacy policy: https://wordpress.org/about/privacy/ .

Social media links in the skins (Facebook, Instagram and others) are plain links; nothing is loaded from those sites.

== Changelog ==

= 0.19.1 =
* Fix: "Remove unused sample photos" no longer removes the photos of a preview page that was published (a public skin demo). Only hidden preview drafts are ignored.

= 0.19.0 =
* The settings of a skin moved to the HexaApp menu and have the same tabs for every skin: Logo and colours, Fonts, Header, Footer, Texts and contact. The old address under Appearance still works.
* The logo, colours and contact details of the skin in use are also used by the modules of HexaAddOns. Empty fields of a newly imported skin are filled in with the data of the site.
* The licence is on the common Licences screen of HexaBuilder 1.18.0 / PRO 2.12.0.
* Fix: the button that chooses the logo did not work in the settings of a theme made from your own site.

= 0.18.3 =
* Change: a skin's other pages, header, footer and templates can have a version saved on the site, like its page (for skin authoring tools). Links to the skin's pages and its menu are kept as the skin's own placeholders.

= 0.18.2 =
* New: the settings of every skin have their own Header and Footer tabs (logo, name and button; social links, address and opening hours), each with a button that opens the header or footer in the builder.

= 0.18.1 =
* Fix: on a site used in another language, the menu, page titles, photo descriptions and sample entries of a skin were still translated. They are English now, like the rest of the skin's texts.

= 0.18.0 =
* New (PRO): the files of the PRO skins are downloaded from hexaapp.org when you import a skin, so the plugin is smaller and new skins appear in the list without an update. Needs an active licence. Pages already made from a skin stay as they are.
* New (PRO): the Preview button of a skin that is not on the site yet opens its demo on hexaapp.org.
* Internal: the parts of a skin (card, layouts, photos) can be loaded separately; new hooks for developers: hexathemes_skin_files, hexathemes_preview_url, hexathemes_notices, hexathemes_gallery and hexathemes_skin_card. Nothing changes for the free skins, which stay in the plugin.

= 0.17.3 =
* Change: the "Skin version" tab is gone from the skin settings. Saving a page as a skin's default version is now a tool for skin authors, outside the plugin.

= 0.17.2 =
* Change: the sample texts of a skin are always English, also on sites in another language (the panel and the names stay translated). A site can choose its own language with the hexathemes_content_locale filter.
* Fix: in a preview all menu links of a multi-page skin pointed to one page, so every item looked like the current page.
* Fix: Haven: the booking button was too narrow; Ledger: the contents list showed the step numbers; Torque: the numbers on the red band were red on red.
* Fix: Velvet: the moving words were cut at the bottom; Markwell: stray caption and logos outside their tiles; Meridian: text touched the edges of three boxes; Fernpaw: the animated bubbles ended abruptly at the footer.
* Change: the countdown in the Helix skin starts again when the time is up (needs HexaBuilder PRO 2.10.1).

= 0.17.1 =
* New: pictures of all skins are 1200x900 and show the page on a computer and a phone, the name and the trade.
* Change: using a skin as the theme of the site is now the main button; "only as the front page" is the second choice. When a skin is only the front page, Appearance > Themes says so and has the button that makes it the theme.
* Fix: the first screen of Verdant had an empty place next to its three categories.
* Change: no more red "important upgrade notice" with old release notes on the list of plugins.

= 0.17.0 =
* New: "Make a theme from this site" for a site built in HexaBuilder without a skin: the pages keep their look, and the logo, colours, e-mail addresses and texts shared by several pages get settings under Appearance > Theme settings.

= 0.16.0 =
* New: every skin has its own first screen and its own look: a quote form on a photo, tabs for pets, a plan with hotspots, a bento grid of logos, a before and after kitchen, a coffee countdown and more. No two skins start the same way any more.
* New: each of the nine Free skins also has one section made of widgets the others do not use: tabs, accordion, counters, progress bars, a carousel, image boxes and testimonials.
* Change: new thumbnails for all skins.
* New: a skin can be the theme of the site: "Publish and use as the theme of the site" makes a real theme from it under Appearance > Themes, so all other themes can be deleted.
* New: while a skin is the theme, its settings are under Appearance > Skin settings.

= 0.15.0 =
* New: five multi-page skins: Fernpaw (veterinary clinic), Lexford (law firm), Keystead (real estate), Markwell (logo designer) and Oakline (kitchen design).
* New: all PRO skins use HexaAddOns PRO: 19-24 add-ons each, with templates of posts, 404 and archive pages, filters, search, multi-step forms, reviews, maps, events and sample posts.
* New: skins use HexaAddOns when it is active: price lists, forms, moving strips, animated headlines, PDF files, audio, share buttons, chat, cookie banner and a notice bar. Without HexaAddOns every skin still works and shows simpler sections.
* New: when a skin page is published, the add-on settings for the whole site (chat, cookie banner, notice bar) take the skin's colours and contact details. Settings you have changed yourself are never replaced.
* Fix: subpages of two skins no longer share one address, so the menu always opens the right page.
* Fix: no white strip above the footer and no sideways scrolling on phones.

= 0.14.0 =
* New: skins are imported in Polish on Polish sites: texts, menus, addresses of subpages and forms.
* New: on phones the header is one bar with the logo and the menu.
* New: publishing the home page of a multi-page skin also publishes its subpages.
* Improved: every skin has exactly one main heading (H1).
* Improved: the skin preview hides notices and sample parts that do not belong to it.

= 0.13.1 =
* Fix: Links in text on dark sections are readable with themes that set their own link colour (e.g. Ipsum).
* Fix: Importing a multi-page or shop skin no longer changes the header, footer and shop pages of the site at once: that happens when you publish the skin page.
* Fix: Foundry: the numbers on the orange band are visible.

= 0.13.0 =
* New: HexaThemes has its own menu in WordPress: Skins and Skin settings.
* New: the skin in use is shown under Appearance > Themes, with a button to its settings.
* New: button "Set as the front page" for a page made from a skin.
* New: skin settings are split into tabs and the save button is always in sight; the gallery has filters and shows your own skins first.
* Fix: the editor shows the skin's fonts and button colours, the same as on the page.
* New logo, banners and screenshots.
* PRO: one "Licence" item in the HexaThemes menu, and the licence screens are in Polish on Polish sites.

= 0.12.5 =
* PRO: the Plugins screen shows the name "HexaThemes PRO".

= 0.12.4 =
* Saved skin versions ("Save as the skin's version") are kept in the database instead of files in the uploads folder.
* Notices about missing HexaBuilder or PHP version are shown only on the Plugins screen.

= 0.12.3 =
* Fix: when HexaBuilder PRO (or HexaAddOns PRO for shop skins) has no active licence, importing or previewing a skin with PRO widgets stops with a clear message. Before, the import said "imported" but left an empty page, and the preview ended with a bare error.

= 0.12.2 =
* Fix: on pages made from one-page skins, primary buttons and other HexaBuilder accents use the skin's accent colour, as in the thumbnails and the preview (before, they used the site's HexaBuilder colour).
* Fix: the check for unused sample photos passes the preview page IDs to the database as prepared values.
* Uninstall also removes the remembered shop page setting (the page itself is kept).
* Readme: external services, screenshots, WordPress.org contributor.


= 0.12.1 =
* Fix: the preview of a shop or site skin shows its own header, footer and menu (before, it showed the header of the skin applied last).

= 0.12.0 =
* New: multi-page "site" skins. A site skin adds several pages (about, services, contact...), a header, a footer and a menu that links to them.
* PRO: four company skins, Meridian (consulting), Helix (IT), Foundry (industry) and Atlas (architecture). None is a one-pager, each has its own fonts and a different mix of HexaBuilder PRO widgets.

= 0.11.0 =
* New: WooCommerce shop skins. A shop skin sets the header, footer, product page and shop page of the whole site, and can add sample products with photos.
* PRO: two shop skins, Verdant (plants) and Roast (coffee), built with HexaBuilder PRO and HexaAddOns PRO widgets.

= 0.10.4 =
* PRO: licensing moved to a new store product.

= 0.10.3 =
* Change: the "HexaThemes PRO" tile is hidden until the first PRO skins are available.

= 0.10.2 =
* PRO: the HexaThemes logo on the licence activation screen.

= 0.10.1 =
* Imported skins: a Delete button moves the page to the trash (it can be restored from Pages > Trash).
* PRO: the licence page is called "HexaThemes licence" and sits right under the HexaBuilder licence.

= 0.10.0 =
* The skin studio moved out of HexaThemes into a separate private tool. HexaThemes offers the hexathemes_skin_manifest and hexathemes_skin_layout filters for it.

= 0.9.0 =
* Skin studio (for skin authors, on development sites only): name and description, Free or PRO, page template, page type, required / recommended / optional plugins, fonts, type scale, default panel content, order and visibility of the sections. Settings apply on the site at once and download as one file for the plugin repository.
* Plugins of a skin can be required, recommended or optional.
* A skin marked PRO is left out of the Free package automatically.

= 0.8.0 =
* Save as the skin's version: improve a skin page in HexaBuilder, then save it as the skin. New imports and previews of that skin on the site use it; panel texts, photos and colours stay editable, hand-made changes are kept.
* Download layout.json of an edited skin page, to ship it in the plugin package (tools/skins/overrides/).
* Use the version from the plugin again (removes the site's saved version).

= 0.7.4 =
* Accessible contrast in every skin: slightly darker default accent colours (Vitalis, Velvet, Lumen, Ledger, Torque, Evermore) so text and buttons pass WCAG AA.
* Accent text, outline buttons and stats numbers on dark sections use a lighter accent, computed from the skin's colours (new token {{color_accent_light}}).
* Correct heading order in Ledger and Haven.
* The hero photo of a skin page loads at once with high priority (no lazy loading), for a faster Largest Contentful Paint.
* Refreshed thumbnails.

= 0.7.3 =
* No layout shift when the skin fonts load: every font has a metric-matched local fallback (size-adjust and ascent/descent overrides).
* Font rules are inlined in the page (no extra render-blocking stylesheet requests) and the Latin files of both fonts are preloaded.

= 0.7.2 =
* PRO box: the "Get HexaThemes PRO" and "I have a licence" buttons have equal width and sit side by side, or one under the other on narrow cards.

= 0.7.1 =
* Phone menu: every skin header has a drop-down "Menu" button on phones (the desktop menu was hidden there with no replacement).
* Contact Form 7 forms match each skin: fields, labels, button, rounded corners, focus, errors and messages in the skin's colours. The preview's sample form looks the same.
* Social icons are a little larger.

= 0.7.0 =
* Every skin has its own header and footer design (top info strip, centred logo, split menu, floating card, bold phone bar, call-to-action band, big statement footer and more).
* New type scale: larger headings, more compact body text and menu, slightly larger buttons; each skin has its own scale and heading style.
* Logo: the image logo has a width setting (in px) and a link; the text logo is larger and links to the home page.
* Maps use Google Maps by address (still loaded only after a click). The map latitude and longitude fields are gone.
* Demo pages use more free HexaBuilder widgets: statistics, notices, ratings, social icons, galleries and video in every skin.
* New field type for skins: number.

= 0.6.2 =
* Skins with a contact form (ApexCraft, Vitalis, Lumen, Evermore) use an existing Contact Form 7 form of the site in the preview and on import, instead of a placeholder that showed an error.
* Without any form, the preview shows a sample form (it sends nothing) and the skin panel says how to add one. HexaThemes never creates forms itself.

= 0.6.1 =
* Skin thumbnails are refreshed after an update (no more old thumbnails from the browser or page cache).

= 0.6.0 =
* Every skin now has its own font pair, bundled with the plugin (WOFF2, SIL Open Font License, no Google requests). Loaded only on skin pages, with font-display: swap and the heading font preloaded.
* New "Fonts" option in the skin panel: the skin's fonts or the theme's fonts.
* New field type for skins: select.

= 0.5.0 =
* Three new free skins, each with its own layout: Haven (guesthouse, B&B), Torque (car repair) and Evermore (weddings and events), with CC0 sample photos.
* Skins can use a chosen photo as a full-width background (Torque hero).
* HexaThemes PRO box at the end of the skin list (hidden once a PRO licence is active).

= 0.4.0 =
* Sample photos: every skin comes with free (CC0) photos. Import "with sample photos" adds them to the media library once and fills the skin's image and gallery fields; "Clean skin" keeps colour panels instead.
* Photos are small WebP files (about 0.8 MB for all skins together); WordPress makes the usual sizes and srcset for them.
* The preview shows the skin with its photos.
* Skins screen: button to delete sample photos that no page uses any more (also done on uninstall).
* Lighter WebP thumbnails.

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
