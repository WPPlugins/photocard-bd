=== Photo Card BD ===
Contributors: photocardbd
Tags: news, facebook, auto post, social media, bangla
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish a news post and get a branded Bangla news photocard, posted to your Facebook Page automatically.

== Description ==

Photo Card BD connects your WordPress news site to [Photo Card BD](https://photocardbd.com/news-card/), a Bangla news photocard maker used by news portals and Facebook pages in Bangladesh.

When you publish a post, the plugin turns its headline and featured image into a ready-to-share news photocard – with your logo, your colors and your favorite design – and (on supported plans) posts it straight to your Facebook Page.

**Features**

* One click: just press Publish. The card is made and posted automatically.
* Your branding: your organization's logo, name and website on every card.
* Your designs: the designs you star (⭐) on photocardbd.com are used in rotation. Quote, poll and score designs are skipped for regular news.
* Correct Bangla text: cards are drawn in the browser with proper Bangla conjuncts.
* Facebook Page posting (Pro plans): the card is posted with a caption and hashtags; the news link can go in the first comment or in the caption.
* Custom caption and comment templates with {headline}, {category}, {site}, {date}, {link} and {hashtags}.
* The card is also saved to your Media Library and attached to the post.
* Optional: use the card as the Facebook share image (og:image), with Yoast SEO or Rank Math support.
* A "Photocard" column in the posts list shows the status of every post.
* Works with the block editor, the classic editor, scheduled posts and posts published from the mobile app.

The plugin interface is in Bangla.

**Requirements**

* A free or paid account on [photocardbd.com](https://photocardbd.com/user-register). Free accounts get a few watermarked cards; plans remove the watermark and add more cards.
* A featured image on each post.
* Facebook Page posting needs a Pro, Business or Pro Annual plan and a Facebook Page connected on photocardbd.com.

== External services ==

This plugin relies on the Photo Card BD service (photocardbd.com), operated by Photo Card BD, to make news photocards and post them to Facebook. Without the service the plugin does nothing.

* **When you connect:** you are sent to photocardbd.com to log in and approve. Your site address and site name are sent so the connection can be created; the plugin stores an access token in your WordPress options.
* **When a post is published (or you press "make card now"):** the post's ID, title, permalink (or short link), category name and featured image URL are sent to photocardbd.com to create a card job. Your account status (plan, remaining cards, connected Facebook Page name, favorite designs) is read from the service to show on the settings page.
* **Making the card:** the card is drawn on photocardbd.com's servers from the post data above (no external scripts run in your WordPress admin). The service fetches the featured image (or the post page's og:image if there is none), counts the card against your plan and – if enabled – posts it to your connected Facebook Page using the Facebook Graph API. The finished card's image URL and Facebook post link are sent back and shown in your post list.
* **Updates:** none – updates come from WordPress.org.

Service terms: https://photocardbd.com/terms
Privacy policy: https://photocardbd.com/privacy_policy
Google Fonts privacy: https://policies.google.com/privacy
Cloudflare (cdnjs) privacy: https://www.cloudflare.com/privacypolicy/
Facebook (Meta) privacy: https://www.facebook.com/privacy/policy/

== Installation ==

1. Install the plugin from Plugins → Add New (search "Photo Card BD"), or upload the zip, and activate it.
2. Go to Settings → Photo Card BD and click "Photo Card BD-তে যুক্ত করুন" (Connect to Photo Card BD). Log in on photocardbd.com and approve.
3. On photocardbd.com, open Organization Setup (প্রতিষ্ঠান সেটআপ): add your logo and connect your Facebook Page. In the card maker, star (⭐) your favorite designs.
4. Publish a post with a featured image.

== Frequently Asked Questions ==

= Where is the card made? =
In your own admin browser, using Photo Card BD's designs, so Bangla text is rendered correctly. Nothing extra is needed on your server.

= What happens to scheduled posts? =
The card is made the next time someone opens the WordPress admin. Posts older than 12 hours are not posted, so old news never goes out.

= Can I turn it off for one post? =
Yes. Use the "Photo Card BD" box in the editor sidebar before publishing.

= Can I change the caption or put the link in a comment? =
Yes, on photocardbd.com → Organization Setup → Website → Card style and caption.

= How many cards can I make? =
Each card counts as one card from your Photo Card BD plan, the same as downloading it from the card maker.

== Screenshots ==

1. Settings: auto photocard on every new post, image safety, connection and Facebook Page.
2. "Photo Card BD" box beside the post editor: Facebook link, the card, and "make the card again".
3. A finished news photocard with the site's own name and links.
4. "Photocard" status column in the posts list.
5. Dashboard: today's cards, weekly Facebook posts, status checks and one-click test.
6. Recent photocards made from the site's news.

== Changelog ==

= 1.4.1 =
* Security: account details received from photocardbd.com are sanitized before they are stored; the connect screen no longer sends account data from the browser.

= 1.4.0 =
* Auto news: big stories (reported by many outlets, or breaking) are marked as lead story and breaking on NewsPilot themes.

= 1.3.9 =
* Auto news: new categories (Travel, Lifestyle, Probash, Agriculture, Environment) reuse your existing matching category (e.g. পর্যটন, লাইফস্টাইল) instead of creating a new one.

= 1.3.8 =
* Auto news: picks the site's existing category with the most posts when several names match (e.g. "খেলার খবর" instead of a new empty "খেলা"); more aliases for entertainment, health, national, economy, technology, politics.

= 1.3.7 =
* Auto news: new Jobs (চাকরি) category; matches an existing category with another spelling (চাকুরি, Jobs) instead of creating a duplicate.

= 1.3.6 =
* Auto news is pulled even when WP-Cron is blocked by the host (401 on wp-cron.php) — runs after a normal page request.

= 1.3.5 =
* Plugin Check: daily cards icons printed with esc_html in a loop.

= 1.3.4 =
* Escaped icon output on the daily cards page.
* Shorter plugin name: Photo Card BD.

= 1.3.3 =
* Cards are drawn on the Photo Card BD servers; no external scripts are loaded in wp-admin.

= 1.3.2 =
* Photo Card BD logo in the WordPress Updates list.

= 1.3.1 =
* Cards are no longer saved to your Media Library by default (they stay in your photocardbd.com account), saving hosting space. Turn it on in settings if you want a copy; it stays on automatically when "show card in link shares" is on.

= 1.3.0 =
* Share images with a site logo (used by some themes for Facebook link previews) are never used as the card photo — the original news photo is used.

= 1.2.9 =
* New site option on photocardbd.com: make cards only for Auto News posts. The plugin now tells the server which posts came from Auto News; other posts show "not Auto News — card off" and can still be sent by hand.


= 1.2.8 =
* Auto News starts within minutes after it is switched on (the on/off state is read from every server reply; when off, it is re-checked every 10 minutes instead of hourly).

= 1.2.7 =
* Tells Photo Card BD whether automatic cards are on, so the server-side safety net (cards made from your feed when a publish notice could not reach us) respects your setting.

= 1.2.6 =
* Connecting when the hosting blocks server requests: never stuck on "connecting" (20-second limit), the server's reason is shown, and a new "connect via Photo Card BD" button finishes the connection through the browser page itself.

= 1.2.5 =
* Auto News posts now get an SEO summary (excerpt + Yoast / Rank Math meta description), a focus keyword and a clean English URL slug.

= 1.2.4 =
* News sent to the Photo Card BD Telegram bot can be published on the site (or saved as a draft).

= 1.2.3 =
* Stories without any image are no longer skipped: a photo-free card (matched to the story's category) is made instead.

= 1.2.2 =
* New page: Today's cards (prayer times, weather, date, history, greetings, good morning, top ten) — today's schedule and what went to the Facebook Page.

= 1.2.1 =
* Menu name in English: Photo Card BD.

= 1.2.0 =
* New: own admin menu with Dashboard, Cards, Design, Settings, Plans and Help pages.
* New: one-click test card, setup checklist, stats, recent cards with thumbnails, WordPress dashboard widget.
* Images: the plugin now sends the story image itself, so cards work even when the site blocks outside servers; large/AVIF images are converted.
* Optional default image for stories without any image.
* Own queue that runs even when WP-Cron is disabled; automatic retries when our server cannot be reached.

= 1.0.2 =
* Security and coding-standards improvements; English readme.

= 1.0.1 =
* Use photocardbd.com's direct API address (fixes "could not reach photocardbd.com").

= 1.0.0 =
* First release.
