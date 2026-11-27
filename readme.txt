=== TBE Accessibility Statement ===
Contributors: torresburriel
Tags: accessibility, accessibility statement, wcag, european accessibility act, multilingual
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Write, publish and keep up to date the accessibility statement of your website, in several languages, following the European model statement.

== Description ==

You fill in a form in the WordPress dashboard. The plugin writes the statement with the structure of the model in Commission Implementing Decision (EU) 2018/1523, shows it in every language you need, and reminds you when it is more than a year old.

* Follows the European model: compliance status, content that is not accessible, preparation, feedback and contact, enforcement procedure.
* Several languages from one form. Spanish and English included.
* Public sector (Directive (EU) 2016/2102, Royal Decree 1112/2018 in Spain) and private sector (Directive (EU) 2019/882, Law 11/2023 in Spain).
* Status "under evaluation" for websites that do not declare a conformance level yet.
* Review reminder on the dashboard after a year.
* Draft pages per language and a shortcode to link to the statement from the footer. Works with Polylang and WPML.
* No front-end styles, no scripts, no cookies.
* Accessible dashboard: error summary, errors with text, items reordered with buttons instead of dragging.

The plugin helps you write the statement. It does not evaluate your website, and it is not legal advice.

Made by Torresburriel Estudio, a user experience consultancy based in Zaragoza, Spain.

== Installation ==

1. Upload the zip in Plugins, Add New Plugin, Upload Plugin, and activate it.
2. Go to Settings, Accessibility statement, and fill in the form.
3. In the Pages tab, create a page per language or choose the pages you already have.

== Frequently Asked Questions ==

= Which shortcodes are there? =

`[tbe_accessibility_statement]` shows the statement in the language of the current page, and `[tbe_accessibility_statement lang="en"]` in a given language. `[tbe_accessibility_statement_link /]` links to the page of the statement in the current language.

= Who can edit the statement? =

Administrators. Change it with the `tbe_as_capability` filter.

= What happens if I delete the plugin? =

Its settings are removed. The pages stay.

== Changelog ==

= 1.0.0 =
* First release.
