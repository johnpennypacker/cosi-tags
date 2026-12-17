=== Così Tags ===
Contributors: johnpenn
Donate link: https://pennypacker.net
Tags: google tag manager, gtm, tag manager, analytics, tracking
Requires at least: 5.2
Tested up to: 7.1.4
Requires PHP: 7.0
Stable tag: 1.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Insert Google Tag Manager into your WordPress site, with optional deferred loading to protect your Page Speed scores.  

== Description ==

In most cases, this'll be all you need to add Google Tag Manager to your WordPress site. If your site is complicated, then you'll want a different solution that is sufficiently complicated to complete your idiom, but if you're like me, and you just want to insert the GTM snippets on your site, this plugin is your huckleberry.

This plugin works on multisite installations as well as single installations. When used in a network, you have the option of specifying network default settings and allowing individual sites to override them or not.

Note: Google Tag Manager is a third-party service provided by Google. This plugin embeds code from that service onto your WordPress website.

= Requirements =

Your own Google Tag Manager account, as well as its Container ID. It probably looks something like: `GTM-Z3V1L`.

Plus, your theme should follow two particular WordPress standards. Those standards are two function calls:

* your theme calls `wp_head()` from within the `<head>` element.
* your theme calls `wp_body_open()` right after the `<body>` element begins.

== Installation ==

1. Install the plugin, either by uploading it to `/wp-content/plugins/` or through the WordPress plugin directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to Admin -> Settings -> Così Tags and enter your Container ID. Important: without a Container ID, the plugin does nothing.
4. Optionally choose to defer loading, and review the "Load on arrival" list that appears.
5. Hit Save.

= Multisite set up =

* As above, except you might choose to set up network default settings under Network Admin -> Settings -> Così Tags.
* By default, subsites can override network settings, but you can prevent that in the network settings if desired.

= Validation =

Load a WordPress page in your favorite web browser and view the source code. Search the code for "Così Tags". You should find two snippets, one within the `<head>` and the other within the `<body>`. Each snippet should include your container ID(s). Or, doublecheck using Google Tag Manager's own validation.

== Questions and answers ==

= What does Google Tag Manager do? =

Google Tag Manager embeds snippets of HTML and Javascript on your website. It is often used to manage analytics tools on a website without changing the website's code.

= What does Così Tags do? =

Così Tags embeds the snippets of HTML and Javascript that Google Tag Manager requires on your website — in the proper locations — without you having to manually change any code.

= Does Google Tag Manager have terms of service or related policies? =

Yes. See: [Google Tag Manager Terms of Service](https://marketingplatform.google.com/about/analytics/tag-manager/use-policy/) for information on usage, privacy, and terms.

= What does the plugin do if I activate it but don't enter a Container ID? =

Nothing. Well, nothing meaningful. If this is the case, disable the plugin until you're ready to add a Container ID.

= What's "defer loading"? =

It instructs the browser not to load GTM and everything that comes with it until the user interacts with the page. Interaction could be moving the cursor, a click, a key press, or something else. But if none of that happens, GTM doesn't load.

There are two exceptions, where GTM loads as soon as the page has finished loading (when the browser is idle, within two seconds), without waiting for an interaction:

* Visitors who interacted with an earlier page on your site. They have shown they're people, not bots.
* Pages whose address includes one of the parameters in the "Load on arrival" setting, such as campaign tags and ad click IDs.

Page speed tools like Lighthouse and PageSpeed Insights never interact and start with a clean browser, so they still see the fully deferred page.

= What is the benefit of defer loading? =

Your Page Speed scores will likely improve and you will reap all the associated benefits.

= Will defer loading affect my analytics stats? =

Probably. It'll filter out bots and bounces which may lead to a drop in recorded pageviews and sessions. Visits from campaign links and ads are still recorded, even when the visitor leaves without interacting (see "Load on arrival"). If you're still leaning on those metrics and want to talk through options, contact me and we'll talk it through.

= What's "Load on arrival"? =

When loading is deferred, a page whose address includes one of the listed URL parameters loads GTM as soon as the page has loaded, without waiting for an interaction. That way campaign details (like `utm_source`) and ad click IDs (like `gclid`) reach your analytics and ad platforms before the visitor moves on and the parameters leave the address bar.

The built-in list covers campaign tags (`utm_*`), the click IDs of Google, Microsoft, Meta, TikTok, LinkedIn and Reddit ads, Google's cross-domain linker (`_gl`), Google Tag Manager's preview mode (`gtm_debug`), and the testing switches `cosi-tags` and `sgtm`.

Enter one parameter per line. End a name with `*` to match every parameter that starts with it: `utm_*` covers `utm_source`, `utm_medium` and the rest. Leave out parameters that ordinary pages use, such as `s` or `page`, or those pages lose the speed benefit. Clear the box to turn this off, or use "Restore the built-in list" to go back to the defaults. A site that keeps the built-in list picks up additions to it in future updates.

The setting only appears while "Defer loading" is checked.

= Does defer loading store anything in the visitor's browser? =

Yes: after the first interaction, it saves `cosiTagsEngaged` in the browser's local storage, so later pages can load GTM without waiting for another interaction. It holds only the value `1`, and the plugin never sends it anywhere. You may want to mention it in your privacy or cookie notice.

= Can I override defer settings on an ad hoc basis? =

Yes, add `cosi-tags=nodefer` to the URL's query string (any value works, as does the older `sgtm=nodefer`) and GTM loads as soon as the page has loaded, regardless of what the user does. You can add your own parameters to the "Load on arrival" setting.

= Can developers change this behavior in code? =

Yes, with two filters:

* `cosi_tags_load_params` adjusts the "Load on arrival" list after the saved setting is applied. Return an empty array to turn it off.
* `cosi_tags_engaged_early_load` returns `false` to stop remembering visitors, so every page waits for an interaction.

= Can I load multiple GTM containers? =

You can enter more than one ID, separate them by commas.

= How do I track custom events like clicks and scrolling? =

Manage those directly in Google Tag Manager.

= Does Così Tags load Google Tag Manager in the admin panel? =

No. Tag Manager is loaded on the front end of the website only.

== Screenshots ==

1. Così Tags admin settings screen.
2. Così Tags network/multisite settings screen.


== Changelog ==

= 1.1 =
* Deferred loading now loads GTM as soon as the page has loaded, without waiting for an interaction, for visitors who interacted on an earlier page. On phones and tablets this keeps GTM's start-up work away from the visitor's taps.
* Deferred loading now records campaign and ad visits: pages whose address includes a campaign tag or ad click ID (`utm_*`, `gclid`, `fbclid` and others) load GTM as soon as the page has loaded, even if the visitor leaves without interacting.
* New "Load on arrival" setting to edit that list of URL parameters, on the site, network and site-override settings screens. It appears while "Defer loading" is checked.
* `cosi-tags=nodefer` and `sgtm=nodefer` are now part of the "Load on arrival" list. Any value works, and GTM loads when the browser is idle after the page loads (within two seconds) rather than right at the load event.
* New filters: `cosi_tags_load_params` and `cosi_tags_engaged_early_load`.
* Page speed tools still see the fully deferred page. Recorded pageviews may rise slightly, since campaign visits and returning visitors are now counted even without an interaction.

= 1.0.1 =
* Tested with WordPress 7.1.4.
* Updated icon and banners.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.1 =
Deferred loading now records campaign and ad visits and loads GTM sooner for returning visitors, without affecting page speed scores. See the new "Load on arrival" setting.

= 1.0 =
Initial release.
