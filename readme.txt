=== Simple Podcasting ===
Contributors:      10up, helen, adamsilverstein, jakemgold, jeffpaul, cadic
Tags:              podcasting, podcast, apple podcasts, episode, season
Requires PHP:      8.2
Requires at least: 7.0
Tested up to:      7.2
Stable tag:        2.2.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Set up multiple podcast feeds using built-in WordPress posts. Includes a podcast block and podcast transcript block for the WordPress block editor.

== Description ==

Set up multiple podcast feeds using built-in WordPress posts. Includes a podcast block and podcast transcript block for the WordPress block editor (aka Gutenberg).

Podcasting is a method to distribute audio and video episodes through a feed to which listeners can subscribe. You can publish podcasts on your WordPress site and make them available for listeners in Apple Podcasts and through direct feed links for other podcasting apps by following these steps:

= Technical Notes =

* Requires PHP 8.2+.
* RSS feeds must not be disabled.

== Installation ==

1. Install the plugin via the plugin installer, either by searching for it or uploading a .zip file.
2. Activate the plugin.
3. Head to Posts → Podcasts and add at least one podcast.
4. Create a post and insert an audio embed (or a podcast block in Gutenberg) and select a Podcast feed to include it in.

== Usage ==

= Create your podcast =

From the WordPress Admin, go to Podcasts.
To create a podcast, complete all of the "Add New Podcast" fields and click "Add New Podcast".

 * Name: this title appears in Apple Podcasts and any other podcast apps.
 * Slug: this is the URL-friendly version of the Name field.
 * Subtitle: the subtitle also appears in Apple Podcasts and any other podcast apps.
 * Artist / Author name: the artist or producer of the work.
 * Podcast email: a contact email address for your podcast.
 * Summary: Apple Podcasts displays this summary when browsing through podcasts.
 * Copyright / License information: copyright information viewable in Apple Podcasts or other podcast apps.
 * Mark as explicit: mark Yes if podcast contains adult language or adult themes.
 * Language: the main language spoken in the podcast.
 * Cover image: add the URL for the cover art to appear in Apple Podcasts and other podcast apps. Click "Select Image" and choose an image from the Media Library. Note that podcast cover images must be between 1400 x 1400 and 3000 x 3000 pixels in JPG or PNG formats to work on Apple Podcasts.
 * Keywords: add terms to help your podcast show up in search results on Apple Podcasts and other podcast apps.
 * Categories: these allow your podcast to show up for those browsing Apple Podcasts or other podcast apps by category.

Repeat for each podcast you would like to create.

= Add content to your podcast =

 * Create a new post and assign it to one or more Podcasts using the panel labeled Podcasts.
 * Upload or embed an audio file into this post using any of the usual WordPress methods. If using the new block-based WordPress editor (sometimes referred to as Gutenberg), insert a Podcast block. Only one Podcast block can be inserted per post.
 * For more advanced settings, use the Podcasting meta box to mark explicit content or closed captioning available, season number, episode number, episode type, add a transcript and to optionally specify one media item in the post if you have more than one in your post. In the block-based editor, these are the block settings that appear in the sidebar when the podcast block is selected.
 * Transcript: If desired, an optional transcript can be added from the settings of the Podcast block. This will add a Podcast Transcript block, allowing you to add a transcript consisting of time codes, citations, and paragrah text that can be embedded in the post, linked to an external plain HTML file, or linked in a special `<podcast:transcript>` XML element.

= Submit your podcast feed to Apple Podcasts =

* Each podcast has a unique feed URL you can find on the Podcasts page. This is the URL you will submit to Apple.
* Ensure you test feeds before submitting them, see [Apple's "Test a Podcast page"](https://help.apple.com/itc/podcasts_connect/#/itcac471c970) for more information.
* Once the validator passes, submit your podcast. Podcasts submitted to Apple Podcasts do not become immediately available for subscription by others. They are submitted for review by Apple staff, see [Apple's "Submit a podcast" page](https://help.apple.com/itc/podcasts_connect/#/itcd88ea40b9) for more information.

= Submit your podcast feed to Pocket Casts =

* Validate your feeds at [https://www.castfeedvalidator.com/ Cast Feed Validator] before submitting them.
* Submit the podcast feed to https://pocketcasts.com/submit/.

= Control how many episodes are listed on the feed =

If you want to adjust the default number of episodes included in a podcast RSS feed, then utilize the following to do so...

`<?php

add_filter( 'simple_podcasting_episodes_per_page', 'podcasting_feed_episodes_per_page' );

/**
 * Filter how many items are displayed on the feed
 * Default is 250
 *
 * @param int $qty Items count.
 * @return string
 */
function podcasting_feed_episodes_per_page( $qty ) {
	return 300;
}
`

= Customize RSS feed =

If you want to modify RSS feed items output, there is a filter for that:

`<?php
function podcasting_feed_item_filter( $feed_item = array(), $post_id = null, $term_id = null ) {
	if ( 42 === $post_id ) {
		$feed_item['keywords'] = 'one,two,three';
	}
	return $feed_item;
}
add_filter( 'simple_podcasting_feed_item', 'podcasting_feed_item_filter', 10, 3 );
`

== Frequently Asked Questions ==

= How do I get my podcast featured on Pocket Casts? =

The Featured section of Pocket Casts is human-curated. To ensure that all podcasts have an equal opportunity at being featured, selections are made on the basis of merit.

If you’d like to suggest your podcast for a featured spot, reach out to `curation@pocketcasts.com`

For more information, [https://pocketcasts.com/podcast-producers/ read more].

= How do I submit private and paid podcast feeds? =

Follow this documentation to submit [https://support.pocketcasts.com/article/password-protected-podcasts-2/ private and paid podcast feeds]

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Simple Podcasting plugin through the [Patchstack Vulnerability Disclosure  Program](https://patchstack.com/database/vdp/0d49ba54-688e-484d-9411-4716696aa79b).  The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

1. Podcast in block editor
2. Podcast Platforms block in the block editor
3. Creating a podcast
4. Podcast feed
5. Podcast Grid pattern
6. Podcast Transcript block

== Changelog ==

= 2.2.0 - 2026-12-09 =

**Changed**
- Bump minimum required PHP version from 7.4 to 8.2 ([#392](https://github.com/10up/simple-podcasting/pull/392)).
- Bump PHP "tested up to" version 8.5 ([#392](https://github.com/10up/simple-podcasting/pull/392)).
- Bump WordPress "tested up to" version 7.2 ([#393](https://github.com/10up/simple-podcasting/pull/393)).
- Bump WordPress minimum supported version to 7.0.

**Fixed**
- Podcast feeds are valid XML again on the latest WordPress development version, which no longer self-closes the episode enclosure tag ([#391](https://github.com/10up/simple-podcasting/pull/391)).
- Podcast feeds are valid XML again on WordPress 7.2, which no longer self-closes the episode enclosure tag ([#393](https://github.com/10up/simple-podcasting/pull/393)).
- Declare the `podcast` namespace so feeds with a transcript are well-formed XML ([#393](https://github.com/10up/simple-podcasting/pull/393)).

**Security**
- Resolves GHSA-xf7r-wxgr-jqgq ([GHSA-xf7r-wxgr-jqgq](https://github.com/10up/simple-podcasting/security/advisories/GHSA-xf7r-wxgr-jqgq)).

= 2.1.0 - 2026-09-17 =
**Note that this release bumps the WordPress minimum version from 6.8 to 6.9.**

* **Changed:** Bump WordPress "tested up to" version to 7.1 (props [@zamanq](https://github.com/zamanq), [@peterwilsoncc](https://github.com/peterwilsoncc) via [#377](https://github.com/10up/simple-podcasting/pull/377)).
* **Changed:** Bump WordPress minimum from 6.8 to 6.9 (props [@zamanq](https://github.com/zamanq), [@peterwilsoncc](https://github.com/peterwilsoncc) via [#377](https://github.com/10up/simple-podcasting/pull/377)).
* **Fixed:** ESLint plugin dependency resolution and fix existing lint errors (props [@mariozenmedina](https://github.com/mariozenmedina), [@peterwilsoncc](https://github.com/peterwilsoncc) via [#368](https://github.com/10up/simple-podcasting/pull/368)).
* **Security:** Resolve GHSA-mqmr-8cv4-gjjg (props [@dkotter](https://github.com/dkotter), [@peterwilsoncc](https://github.com/peterwilsoncc) via [GHSA-mqmr-8cv4-gjjg](https://github.com/10up/simple-podcasting/security/advisories/GHSA-mqmr-8cv4-gjjg)).
* **Security:** Resolve GHSA-pr32-87xv-q63x (props [@dkotter](https://github.com/dkotter), [@peterwilsoncc](https://github.com/peterwilsoncc) via [GHSA-pr32-87xv-q63x](https://github.com/10up/simple-podcasting/security/advisories/GHSA-pr32-87xv-q63x)).
* **Security:** Resolve GHSA-qjpr-6f87-cfcm (props [@dkotter](https://github.com/dkotter), [@peterwilsoncc](https://github.com/peterwilsoncc) via [GHSA-qjpr-6f87-cfcm](https://github.com/10up/simple-podcasting/security/advisories/GHSA-qjpr-6f87-cfcm)).

= 2.0.0 - 2026-06-25 =
**Note that this release bumps the WordPress minimum version from 6.6 to 6.8.**

* **Added:** Ability to dock podcast player to top or bottom of browser window. (props [@wadebekker](https://github.com/wadebekker), [@sanketio](https://github.com/sanketio), [@peterwilsoncc](https://github.com/peterwilsoncc), [@github-actions[bot]](https://github.com/apps/github-actions), [@jeffpaul](https://github.com/jeffpaul) via [#331](https://github.com/10up/simple-podcasting/pull/331)).
* **Changed:** Bump tested up to header to indicate WordPress 7.0 support. (props [@phpbits](https://github.com/phpbits), [@jeffpaul](https://github.com/jeffpaul), [@peterwilsoncc](https://github.com/peterwilsoncc), [@dkotter](https://github.com/dkotter) via [#349](https://github.com/10up/simple-podcasting/pull/349), [#360](https://github.com/10up/simple-podcasting/pull/360)).
* **Changed:** Update NPM dependencies via npm audit fix. (props [@peterwilsoncc](https://github.com/peterwilsoncc), [@dkotter](https://github.com/dkotter) via [#351](https://github.com/10up/simple-podcasting/pull/351)).

[View historical changelog details here](https://github.com/10up/simple-podcasting/blob/develop/CHANGELOG.md).

== Upgrade Notice ==

= 2.2.0 =
This release bumps the PHP minimum from 7.4 to 8.2 and the WordPress minimum from 6.9 to 7.0.

= 2.1.0 =
This includes several security updates. Please update promptly.

= 1.9.1 =
This release bumps the minimum required version of WordPress from 6.5 to 6.6.

= 1.9.0 =
This release bumps the minimum required version of WordPress from 5.7 to 6.5.

= 1.3.0 =
This version bumps the minimum PHP version from 7.0 to 7.4 and the minimum WordPress version from 4.6 to 5.7.
