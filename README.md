# mod_qliframe

Joomla site module that displays an iframe (Google Maps, YouTube, Vimeo, …) only after the visitor's consent.
External content and scripts are NOT loaded until the chosen number of clicks is given (GDPR / DSGVO).

* Click solutions: 0 (iframe at once), 1 (button), 2 (button + confirm dialog), 3 (checkbox "privacy read" +
  button + confirm) and "PITA" (one more confirm per line of text, just for fun ;-)
* Texts for information, confirm dialog and "privacy read" – plain text or a language key
  (use Joomla's language overrides for multilingual sites)
* Button to your website's privacy policy (menu item)
* Placeholder image to click on: predefined (maps, video, youtube, vimeo) or custom
* Cache: remembers the consent per domain in the visitor's session (with a button to reset it)
* Scripts to load after the last click (one URL per line, e.g. for Vimeo)

## Requirements

* Joomla 6
* PHP 8.3 or newer

Version 1.x (`v1.7.0`) is the last one for Joomla 4/5.

## Installation

Install the zip of the latest release (`https://github.com/hoochicken/mod_qliframe/archive/refs/tags/vX.Y.Z.zip`)
with Joomla's extension installer; updates are offered by Joomla's update server.

## Configuration

Create a module "qliframe", enter the iframe url (the `src` of the embed code) and choose the click solution.
Template overrides: copy `tmpl/default.php` to `templates/<template>/html/mod_qliframe/default.php`.

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
