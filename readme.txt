=== CMPStack Consent Banner ===
Contributors: cmpstack
Tags: gdpr, cookie banner, consent, consent mode, privacy
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A consent banner that holds trackers back until visitors agree, with Google Consent Mode v2 and an exportable consent log.

== Description ==

Adds the CMPStack consent banner to your site. Paste your Site ID and the plugin does the rest. It needs a CMPStack account; there is a free plan.

* Google Consent Mode v2, set denied-first before any Google tag fires
* Holds third-party scripts back until the visitor allows their category
* 42 languages, including every EU and EEA official language, matched to the page
* A consent log you can export as CSV or PDF for an audit

The banner itself is configured in your CMPStack panel, not here. This plugin's job is to put the tag on every page, ahead of the plugins whose scripts it needs to block.

The plugin assists with consent. No plugin can guarantee that a site complies with the law; that depends on the whole site and stays with its owner.

== External services ==

This plugin relies on CMPStack (https://www.cmpstack.io), an external service run by Teq Choice Limited. It is needed to show the banner, decide what it says and to whom, and keep the consent log. Nothing is loaded or sent until you save a Site ID in Settings → CMPStack.

Once a Site ID is saved, these are used on the pages your visitors open:

* **cdn.cmpstack.io** serves the banner script on every page, and the banner's other script files when they are needed. The script is part of the service and is updated there.
* **api.cmpstack.io** (or the API URL you set) sends the banner's settings and text, and receives what the visitor's browser reports back.

What the visitor's browser sends to the API, and when:

* On every page view: your Site ID, to count page views.
* When the banner's settings are needed, which is on a first visit, when preferences are reopened, and about once a day: your Site ID and the page's language. If your banner uses the IAB Framework, also the list of vendors you chose.
* When the banner is shown: your Site ID and that it was shown.
* When the visitor decides: the categories allowed, the button pressed or that a Global Privacy Control signal was followed, and the banner's language.
* If the banner fails: your Site ID and the error's message and stack.
* If you switch on performance measurement in your panel: the page's path and three timing figures.

As with any web request, these servers also receive the visitor's IP address and browser user agent. The consent record keeps the categories chosen and the button pressed, the country, a hashed IP address (the IP itself is not stored), the browser user agent, and the banner's language, version, wording and privacy-policy link as the visitor saw them. The visitor's choice is stored in their browser in a first-party cookie (cmpstack_consent) and in local storage.

* Terms of service: https://www.cmpstack.io/terms
* Privacy policy: https://www.cmpstack.io/privacy

== Free and paid plans ==

The plugin is free and nothing in it is locked. Plans are part of the CMPStack service: https://www.cmpstack.io/pricing

The banner shows a small "Powered by CMPStack" link only if you tick "Show a Powered by CMPStack link in the banner" on the settings page. It is off until you do. The Free plan has a monthly page-view limit. If a site goes over it two months in a row, then from that second month on the service stops showing the banner each month once the limit is reached, until the plan is upgraded. When it stops, Google Consent Mode stays denied and the scripts the tag blocks stay blocked.

== Installation ==

1. Install and activate the plugin.
2. Create a CMPStack account at https://www.cmpstack.io/get-started, add your domain and publish a banner for it.
3. In WordPress, open Settings → CMPStack.
4. Paste the Site ID from Domains → Install tag in your CMPStack panel, and save.

== Frequently Asked Questions ==

= Does it block my other plugins' trackers? =

It holds back scripts loaded after the banner starts, which is how most analytics and pixel plugins load theirs. A script hard-coded into your theme's header may already have run before the banner loads. For those, mark the tag in your theme with `type="text/plain" data-cmp="marketing"`.

= Do I need a CMPStack account? =

Yes. The banner is configured and the consent log stored in your CMPStack panel.

= I use a caching or optimisation plugin. Is there anything to set? =

The plugin marks its two scripts so that WP Rocket, LiteSpeed Cache, Autoptimize and Cloudflare Rocket Loader leave them alone. In any other optimiser, exclude `cdn.cmpstack.io` and the inline script with the id `cmpstack-consent-default` from delaying, deferring and combining. Clear the page cache after saving your Site ID.

= Does it work on multisite? =

Yes. Each site has its own Site ID, entered in that site's Settings → CMPStack.

= What happens when I delete the plugin? =

Its two settings are deleted from WordPress. Your consent log stays in your CMPStack account.

= Where do I get help? =

Write to support@cmpstack.io, or use the plugin's support forum.

== Screenshots ==

1. The consent banner on a site.
2. The plugin's settings page.
3. The consent log in the CMPStack panel.

== Changelog ==

= 1.1.2 =
* The "Powered by CMPStack" link appears in the banner only if you tick the new box on the settings page. It is off by default.

= 1.1.1 =
* The tag now loads in order rather than asynchronously, so it is in place before analytics plugins' scripts run and can hold them back.

= 1.1.0 =
* The consent default and the tag are now the very first things in the page's head.
* Both scripts are marked so that caching and optimisation plugins leave them alone, and are printed with WordPress's own script functions.
* The settings page says what the external service is, what is sent to it, and links its terms and privacy policy.
* The API URL must use https.
* Deleting the plugin deletes its settings.

= 1.0.0 =
* First release.
