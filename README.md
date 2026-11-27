# TBE Accessibility Statement

A free WordPress plugin to write, publish and keep up to date the accessibility statement of your website, in several languages, following the European model statement.

You fill in a form in the WordPress dashboard. The plugin writes the statement with the structure of the model in [Commission Implementing Decision (EU) 2018/1523](https://eur-lex.europa.eu/eli/dec_impl/2018/1523/oj), shows it in every language you need, and reminds you when it is more than a year old.

Made by [Torresburriel Estudio](https://torresburriel.com/), a user experience consultancy based in Zaragoza, Spain. We use it for our own statement at [torresburriel.com](https://torresburriel.com/declaracion-de-accesibilidad/).

## What it does

- **Follows the European model.** Compliance status, content that is not accessible grouped by reason, preparation of the statement, feedback and contact details, and enforcement procedure.
- **Several languages from one form.** The fixed text of the statement comes from the plugin translations. You only write the free text, such as the description of each problem, once per language. Spanish and English are included.
- **Public and private sector.** It can refer to the Web Accessibility Directive (Directive (EU) 2016/2102) or to the European Accessibility Act (Directive (EU) 2019/882). For Spain it names the national law instead: Royal Decree 1112/2018 or Law 11/2023.
- **Honest status.** Besides fully, partially and not compliant, a website can be declared as under evaluation, with no conformance level yet.
- **Review reminder.** When the last review is more than a year old, a notice appears on the dashboard.
- **Pages and links.** It creates a draft page per language and gives you a shortcode to link to the statement from the footer, in the language of the current page. It works with Polylang and WPML.
- **No front-end styles, no tracking.** The statement is plain, semantic HTML that takes the styles of your theme. The plugin loads nothing on the public side of the site and sets no cookies.

## Accessible dashboard

The edit screen has been designed to meet WCAG 2.2 level AA:

- Every field has a visible label, and help text is linked to its field.
- When something is wrong, nothing is saved and nothing typed is lost. A summary at the top gets the focus and links to each field, and each field shows its error with text and an icon, not only with colour.
- The list of content that is not accessible is reordered with **Move up** and **Move down** buttons, not by dragging (success criterion 2.5.7). The focus stays on the moved item and screen readers announce the change.

## Requirements

- WordPress 6.0 or later.
- PHP 7.4 or later.

## Installation

1. Download **tbe-accessibility-statement.zip** from the [latest release](https://github.com/torresburriel-estudio/tbe-accessibility-statement/releases/latest). Use that file, not the "Source code" archives or the green "Download ZIP" button: WordPress needs the folder inside the zip to be called `tbe-accessibility-statement`.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, choose the zip and activate it.
3. Go to **Settings → Accessibility statement** and fill in the form.
4. In the **Pages** tab, create a page per language or choose the pages you already have.

## Shortcodes

| Shortcode | What it shows |
| --- | --- |
| `[tbe_accessibility_statement]` | The statement in the language of the current page. |
| `[tbe_accessibility_statement lang="en"]` | The statement in a given language. Accepts `en`, `en_GB` or `en-GB`. |
| `[tbe_accessibility_statement_link /]` | A link to the page of the statement in the current language. |
| `[tbe_accessibility_statement_link lang="es"]Text[/tbe_accessibility_statement_link]` | The same link, with your own text. |

When you use the link shortcode more than once in the same block, close the ones without text with ` /]`, as in the table. Otherwise WordPress reads the first one as if it wrapped everything up to the closing tag.

## For developers

### Filters

| Filter | Use |
| --- | --- |
| `tbe_as_capability` | Capability needed to edit the statement. Default: `manage_options`. |
| `tbe_as_statement_html` | HTML of the statement. Receives the HTML, the data and the locale. |

### How languages work

The data lives in a single option, `tbe_as_settings`. When the statement is rendered, the plugin switches WordPress to the requested locale and loads its own translation for that locale, even when WordPress does not have the language installed. Month names also come from the plugin translation, so dates are always right.

To add a language, translate `languages/tbe-accessibility-statement.pot`, save the `.mo` file in `wp-content/languages/plugins/` or in the `languages` folder of the plugin, and add the locale code in the form.

### Files

| File | What it does |
| --- | --- |
| `includes/class-tbe-as-store.php` | Defaults, validation and storage. |
| `includes/class-tbe-as-renderer.php` | Builds the statement and the shortcodes. |
| `includes/class-tbe-as-admin.php` | Dashboard screens, forms and notices. |
| `admin/admin.js` | Add, reorder and remove items, without dependencies. |

### Uninstalling

Deleting the plugin removes its option. The pages that show the statement stay, because they belong to your site.

## Disclaimer

The plugin helps you write the statement. It does not evaluate your website, and it is not legal advice. Check which law applies to your organisation.

## Licence

TBE Accessibility Statement is free software under the [GNU General Public License version 2 or later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), the same licence as WordPress.

If you find a bug or want to suggest an improvement, please [open an issue](https://github.com/torresburriel-estudio/tbe-accessibility-statement/issues).
