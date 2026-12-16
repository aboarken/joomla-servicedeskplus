# Joomla manual audit: com_servicedeskplus 1.44.0

Date: 2026-12-16. This report checks the component against the Joomla developer manual (https://manual.joomla.org/), current version 6.2, because the component requires Joomla 6.0 or later. The security audits in `2026-11-audit.md` and `2026-11-audit-2.md` still apply; this one is about following the manual's rules and recommended APIs.

## 1. Summary

- **The component follows the manual.** No removed or deprecated Joomla 6 API is used, every form that changes data has a token and an access check, and every value written to a page is escaped.
- **Code style was the only gap.** The manual asks for PSR-12 (Joomla core's `ruleset.xml`: PSR-12 with a 560-character line limit). There were 28 errors in 10 files. All are fixed, and the build now runs the check.
- **No behaviour changes.** The 102 unit tests pass, every PHP file passes `php -l`, and the package builds and passes `verify-package.py`.

## 2. Checked against the manual

| Topic | Manual page | What the manual asks | Result |
|---|---|---|---|
| Manifest | building-extensions/install-update/installation/manifest | `type="component" method="upgrade"`, `<namespace path="src">`, `<files>`/`<media>`/`<administration>`, `&amp;` in menu links, SQL install/uninstall/schemapath, `<scriptfile>`, `<changelogurl>` without spaces, `<updateservers>` | Follows |
| Name and description | same | Translatable `name`/`description` keys in both `.sys.ini` and `.ini` | Follows (`COM_SERVICEDESKPLUS`, `COM_SERVICEDESKPLUS_XML_DESCRIPTION`) |
| Language files | same | Copy the `language` folder with `<folder>language</folder>` (recommended) | Follows, for site and administrator |
| SQL updates | same | One update file per version, in step with `<version>` | Follows (`1.44.0.sql` for MySQL and PostgreSQL) |
| Update server | building-extensions/install-update/update-server | Server `name` not a language string; `<element>`, `<type>`, `<client>`, `<downloadurl type="full" format="zip">`, `<targetplatform name="joomla">`, optional `<php_minimum>` and `<sha256>` | Follows (`targetplatform` `6\.[0-9]+`, `php_minimum` 8.3, `sha256` set) |
| Install script | building-extensions/install-update/installation/install-process | Return a service provider that registers `InstallerScriptInterface`; `preflight` checks minimum PHP and Joomla; `\defined('_JEXEC') or die;` | Follows (PHP 8.3.0, Joomla 6.0.0, plus OpenSSL AES-256-GCM) |
| DI and MVC | building-extensions/components/mvc, mvc-factory | `services/provider.php` registers `MVCFactory`, `ComponentDispatcherFactory`, `RouterFactory`; default class names (`DisplayController`, `View\<Name>\HtmlView`, `<Name>Model`) | Follows |
| Post-Redirect-Get | components/mvc/post-redirect-get | After a POST, `setRedirect(Route::_(…))` and messages through `enqueueMessage` | Follows in every administrator task and in the front-end request and approval forms |
| Input | general-concepts/input | `$this->input` in controllers (`getInput()` elsewhere), typed getters, `$input->post`/`$input->files`; `$app->input` is deprecated | Follows; `$app->input` is not used anywhere |
| Forms | general-concepts/forms | `loadForm`, then `$form->filter()` and `$form->validate()` on the server, then show errors with the filtered data | Follows (`IntegrationsettingsModel`, `UsermapModel`) |
| CSRF | security/csrf-protection | `HTMLHelper::_('form.token')` in forms; `$this->checkToken()` in tasks; token check separate from permission check | Follows in all 8 POST forms and every task that changes data |
| ACL | general-concepts/acl | Call `authorise()` yourself, with the user from `getIdentity()`; Joomla does not apply rules on its own | Follows: the administrator `Dispatcher` and every controller require `core.admin`; front-end views and tasks check the `sdp.*` actions from `access.xml`; `config.xml` holds only the permissions field |
| Database | general-concepts/database, security/secure-db-queries | `createQuery()` (not `getQuery(true)`), `quoteName()`, `bind()` with `ParameterType`, no `Factory::getDbo()` | Follows; no query is built from a raw value |
| Web Asset Manager | general-concepts/web-asset-manager | `media/<component>/joomla.asset.json`, `useScript()`/`useStyle()`; `Document::addScript`/`addStyleSheet` are deprecated; no inline assets | Follows; no `<script>`, `<style>`, `style=` or `on…=` attribute in any template |
| Routing | general-concepts/routing/router-view | `RouterView`, `RouterViewConfiguration`, `MenuRules` + `StandardRules` + `NomenuRules`, `get<View>Segment`/`get<View>Id` | Follows for all 13 views |
| Menu items | general-concepts/menus-menuitems | Layout XML next to the layout file, titles in `.sys.ini` | Follows (7 menu item types; every title key is in `.sys.ini`) |
| Joomla 6 removals | updates/54-60 | No `CMSObject`, `Table::getInstance`, `\Joomla\CMS\Input`, `\Joomla\CMS\Filesystem`, `JPATH_PLATFORM`, `isCli()`, `getNullDate()`; `\Joomla\Http` instead of `\Joomla\CMS\Http` | Follows; HTTP uses `Joomla\Http`, files use `Joomla\Filesystem` |
| Coding standard | get-started/codestyle | PSR-12 (Joomla core `ruleset.xml`) | **Fixed in this round** (see 3) |

Language files were checked as well: no duplicate keys and no malformed lines, and every key the code names exists in the language file of the side that shows it.

## 3. Changed in this round

| # | Finding | Fix |
|---|---|---|
| 1 | 28 PSR-12 errors: blank line after a class's opening brace (3 controllers), spacing in `for` loops and multi-line conditions (4 services), several statements on one line in 3 templates | Fixed. In the templates the HTML now sits on its own lines between `<?php if (…) : ?>` and `<?php endif; ?>`; the pages show the same content |
| 2 | Nothing kept the style from slipping again | `phpcs.xml.dist` with Joomla core's rules, `squizlabs/php_codesniffer` as a development tool (`composer cs`), and a *Code style* step in the build after the unit tests |

## 4. Not changed (optional)

- **`InstallerScriptTrait`.** The manual's sample script uses Joomla's `InstallerScriptTrait` with `$minimumPhp` and `$minimumJoomla`. `script.php` does the same checks by hand and also checks OpenSSL, removes obsolete files and trashes menu items of removed views. Moving to the trait would change working code for no gain, so it stays.
- **Line length.** Joomla core allows lines up to 560 characters, and the component stays within that. A stricter limit (PSR-12's soft 120) would mean rewrapping about 750 template lines with no change for users.
