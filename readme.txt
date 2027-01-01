=== SoftIcon Poll – Poll & Survey Block ===
Contributors: softiconai
Tags: poll, survey, voting, block, poll block
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A poll block for the block editor. Votes are saved on your own site, with no account or outside service, and work on cached pages.

== Description ==

**SoftIcon Poll** adds a **Poll** block to the block editor. Write the question and the answers right in the block, publish, and visitors vote. The votes stay in your own WordPress database: no sign-up, no outside service, and nothing about your visitors is sent anywhere (unless you turn on the optional CAPTCHA or Mailchimp, or add a YouTube or Vimeo video to an answer, see the FAQ). For the Classic Editor and page builders, every poll also has a shortcode.

[Documentation](https://softiconai.com/docs/poll/) | [Demo](https://softiconai.com/products/poll/) | [Pricing](https://softiconai.com/products/poll/pricing/) | [Support](https://wordpress.org/support/plugin/softicon-poll/)

https://www.youtube.com/watch?v=YZKtAIQkh1w

Video tutorials: [what's new in SoftIcon Poll 1.4](https://www.youtube.com/watch?v=YZKtAIQkh1w), [move from WP-Polls, YOP Poll or Democracy Poll](https://www.youtube.com/watch?v=UfmlXpc6I8U), [a question of the week](https://www.youtube.com/watch?v=LVVPLs3vbHo), [leads, a vote log and scheduled polls](https://www.youtube.com/watch?v=Q7-Jl0FcUY4), [turn votes into leads](https://www.youtube.com/watch?v=Mrano8spLEA), [delete fake votes](https://www.youtube.com/watch?v=FnhJpwEjiB4), [polls on autopilot](https://www.youtube.com/watch?v=SFusD0psGSQ), [SoftIcon Poll in 30 seconds](https://www.youtube.com/watch?v=rA7Lb3rCvKo) and [members-only polls](https://www.youtube.com/watch?v=xaLxre2veIs).

= Why choose SoftIcon Poll? =

* **Block first** – the question and answers are edited in place, and the results can be previewed in the editor with your colors.
* **Your data stays with you** – votes are saved in a table on your own site. Nothing about your visitors or their votes is sent to another server.
* **Works with caching plugins** – the page can be cached; the vote and the results come from your site's REST API.
* **One vote per person** – by account for logged-in visitors, otherwise by a browser cookie and a scrambled code made from the IP address. The IP address itself is never saved.
* **Accessible** – real radio buttons and checkboxes, full keyboard use, and the results are read out to screen readers.

= Features =

* Question and any number of answers, with an optional image for each answer
* Answers as a list, or as image cards in 2, 3 or 4 columns
* Shuffle the answers, so each visitor sees them in a new order
* Ready-made polls in the inserter: Yes / No, Rating, Reactions (emoji) and Multiple choice
* One answer, or several answers with an optional limit ("Choose up to 2 answers")
* Poll types: your own answers, a star or face rating with the average in the results, or Like / Dislike; a rating and Like / Dislike vote with one click
* A video or sound on an answer, from your media library or a YouTube or Vimeo link (YouTube and Vimeo load only when the visitor clicks play)
* A link and a bar color for each answer
* Show the results after voting, always (with a "View results" link), only when the poll is closed, from a date you choose, or never
* Results as percent, number of votes or both, with animated bars and the total number of votes
* Results in the order you wrote the answers, most votes first, fewest first or A–Z, with a "Your vote" tag beside the visitor's answer
* Results only: a poll's results without the form, in the Poll List block or with `[softicon_poll id="…" view="results"]`
* Four designs: Default, Card, Minimal and Pill
* Your own text for the Vote button and the thank-you message
* Start and end date and time, or close the poll by hand, with an optional countdown ("Voting opens in 2 days", "Voting ends in 3 hours")
* One vote per network or per browser ("Visitors are told apart"), so a class or an office on one Wi-Fi can all vote
* Only logged-in users can vote (optional); others get a link to log in and come back
* Voting by role: only the user roles you choose can vote
* Vote again once an hour, a day or a week, for contests and daily polls
* Start over every day, week or month, for a "question of the week"; earlier votes stay in the vote log and the CSV
* Voters can change their vote while the poll is open (optional)
* An "Other" answer where visitors write their own; read what they wrote under Poll → Dashboard → Polls
* "Add as answer": a written answer becomes an answer of the poll, with the votes of everyone who wrote it
* CAPTCHA against robot votes: Cloudflare Turnstile, hCaptcha or Google reCAPTCHA v3, checked on your server (optional, with your own free keys)
* CSV export: every vote, a summary per answer, or all polls at once, for Excel, Numbers or Google Sheets
* A message for each answer after voting, and a link after voting as a button, or sent there right away
* Ask for the voter's name and email, with an optional consent checkbox, and add them to a Mailchimp audience (optional)
* Your own fields for voters: text, a longer text, number, phone, date, a list to pick from or a checkbox
* Vote log: every vote with its time, answers, the account of a logged-in voter, the written answer and the name and email; delete a single vote, or add votes counted on paper by hand
* "Email me each vote": a short email per vote with the answer and the results so far
* Share buttons after voting: Facebook, X, LinkedIn, WhatsApp, email and copy link
* Several questions in one form with the Poll Survey block: one question at a time with Next, Back and a progress bar, or all on one form, sent with one button
* Duplicate a poll with all its settings, without the votes
* Import polls and their vote counts from WP-Polls, YOP Poll and Democracy Poll; their old shortcodes show the new polls
* A Poll List block and shortcode: a list of your polls, the newest one, or a random one for each visitor, for example `[softicon_poll show="random"]`
* Poll categories under Poll → Categories, so a Poll List shows only the polls of some categories, for example `[softicon_poll show="list" category="news"]`
* Blocked voters: email addresses, whole email domains, usernames or IP addresses that may not vote in any poll
* Current results and a "Reset votes" button in the block settings
* Colors for the background, text, accent, bars, border and the Vote button; font size and corner radius; wide and full width alignment
* Works in posts, pages, synced patterns, templates and template parts (for example a poll in the footer of every page)
* An Elementor widget: pick a poll and place it on any Elementor page
* Embed code for other websites: copy it from the block or the Polls tab and paste it into another site, a newsletter page or a no-code builder; the poll votes and shows its results there
* A shortcode for the Classic Editor, widgets and page builders such as Elementor, Divi, Beaver Builder, WPBakery, Bricks and Oxygen, for example `[softicon_poll id="123"]`
* 11 languages: Spanish, German, French, Portuguese (Brazil), Italian, Japanese, Dutch, Russian, Turkish, Polish and Arabic
* Translation ready and right-to-left ready; WPML and Polylang can translate each poll's texts

= Move from another poll plugin =

Years of votes in WP-Polls, YOP Poll or Democracy Poll? Import them under Poll → Dashboard → Manage → Settings: each poll comes over with its answers and vote counts, and the old plugin's tables are only read. Then turn the old plugin off, and its shortcodes on your pages show the new polls, with no page to edit.

https://www.youtube.com/watch?v=UfmlXpc6I8U

= A question of the week =

Set Start over to Weekly in the Voting panel, and one poll becomes a new question every week: everyone can vote again and the count starts fresh, while last week's votes stay in the vote log and the votes CSV. Pick the day the results come out, and add share buttons after voting.

https://www.youtube.com/watch?v=LVVPLs3vbHo

= Turn votes into leads =

Your poll gets hundreds of votes, and then the voters leave. Show each answer its own message (a tip, a discount, a next step), add a button to your next page or send voters there right away, and ask for the name and email with your own consent box. The voters are listed with their votes and can go straight into your Mailchimp audience.

https://www.youtube.com/watch?v=Mrano8spLEA

= Delete fake votes =

One answer suddenly jumps ahead? Open Votes under the poll on the Polls tab: every vote with its time, its answer and who voted. Delete just the test or fake vote instead of resetting the poll, and add votes counted on paper or by a show of hands. The IP address is still never saved.

https://www.youtube.com/watch?v=FnhJpwEjiB4

= Polls on autopilot =

No more opening polls by hand at the right moment. Set a start and an end date, with a countdown, and the poll opens and closes by itself, also on cached pages. The Poll List block shows your newest polls on any page, Duplicate makes a similar poll in one click, and "Email me each vote" tells you when people vote.

https://www.youtube.com/watch?v=SFusD0psGSQ

= Members-only polls =

Only want members to vote? Turn on "Only logged-in users" in the Voting panel. Visitors who are not logged in still see the poll, with a link to log in, and come right back to the same page to vote. Each account votes once.

https://www.youtube.com/watch?v=xaLxre2veIs

= SoftIcon Poll Pro =

Everything above stays free, with no limits on polls, answers or votes. SoftIcon Poll Pro is a separate plugin for sites that want more from their polls:

* **Analytics** – votes over time and per answer, by hour, day or month, for today, 7, 30 or 90 days, all time or your own dates, with a CSV of any period.
* **Live results** – the results on the page update by themselves while people watch, for events and classes.
* **QR code and vote page** – people scan the code and vote on a page with only this poll.
* **Presentation mode** – big full-screen results with the QR code, for a projector.
* **Vote limit** – the poll closes by itself after a number of votes.
* **Pie, donut and column charts** – show the results the way that fits your page.
* **Results rules** – hide the results until a number of votes, or show them only to some roles.
* **More emails** – an email when a poll reaches 10, 100 or 1,000 votes, a weekly summary of every poll, and the final results when a poll closes.
* **Webhook and FluentCRM** – each vote, with the voter's name and email, to Zapier, Make or any app with a webhook, and voters added to FluentCRM.
* **Slider and Versus polls** – pick a number on a slider (the results show the average), or two images face to face.
* **Members** – a My Poll Votes block with the polls each member voted in, a leaderboard of the members who vote most, points in myCred or GamiPress, and a Poll Form block where members make their own polls.
* **Countries and Google Analytics** – the voters' countries in Analytics (from the time zone, never the IP address), and a Google Analytics event for each vote.

Pro replaces the free plugin when you activate it, and every poll and vote you have keeps working. Prices and a full comparison are in Poll → Pricing in your dashboard.

**Try Pro without risk:** start with a free trial from Poll → Pricing, no card needed, and every Pro plan comes with a 14-day money-back guarantee. Any problem or question, before or after you buy, email us at support@softiconai.com. We build SoftIcon Poll for the people who use it, and your satisfaction comes first.

= Third-party libraries =

* Freemius Checkout 1.5.1 (npm package @freemius/checkout) by Freemius – [github.com/Freemius/freemius-checkout-js](https://github.com/Freemius/freemius-checkout-js) – MIT License. Bundled in build/dashboard.js, it opens the Pro checkout window on the Poll dashboard when you click Get Pro. License in build/freemius-checkout-LICENSE.txt.

The unminified source of this plugin is in the src folder, with package.json and webpack.config.js. Build it with `npm install` and `npm run build`.

= Development =

The plugin is developed on GitHub: [github.com/softiconai/softicon-poll](https://github.com/softiconai/softicon-poll). Bug reports and pull requests are welcome there; for help, use the support forum here on WordPress.org.

== Installation ==

1. In your WordPress admin go to Plugins > Add New, search for "SoftIcon Poll" and click Install, then Activate. Or upload the plugin folder to `/wp-content/plugins/` and activate it on the Plugins screen.
2. Edit a post or page, add the **Poll** block (or search for "poll"), write the question and the answers.
3. Choose when the results show, an end date and the colors in the block settings, then publish.

== Frequently Asked Questions ==

= Do I need an account or an outside service? =

No. Everything runs on your own site, and the votes are saved in your own database (in a table named `wp_alpl_votes`, with your table prefix). Outside services are used only if you turn them on: CAPTCHA, Mailchimp, YouTube or Vimeo videos on answers, and an optional opt-in for you, the site admin; see "Which outside services does the plugin use?".

= How does "one vote per person" work? =

A logged-in visitor votes once per account. A visitor who is not logged in is recognised by a browser cookie and by a scrambled code made from the IP address, so clearing cookies does not allow a second vote.

People who share one internet connection, for example a family or an office, share one IP address, so only one of them can vote while not logged in. If that matters for your poll, set "Visitors are told apart" to "By browser" in the Voting panel: then everyone on the same Wi-Fi, such as a class, an office or an event, can vote (someone who clears the cookies can vote again, so add CAPTCHA for a contest). Or turn on "Only logged-in users": then every account votes once. See how in this video: [Members-only polls](https://www.youtube.com/watch?v=xaLxre2veIs).

= My site is behind Cloudflare or another proxy. Does that matter? =

Behind Cloudflare the plugin reads the visitor's real address from Cloudflare's header, but only when the request really comes from Cloudflare, so the header can't be faked.

Behind another proxy or load balancer, every visitor may seem to come from the proxy's address, and then only one vote would be possible. Return the real address with the `alpl_voter_ip` filter, for example:

`add_filter( 'alpl_voter_ip', function ( $ip ) { return $_SERVER['HTTP_X_REAL_IP'] ?? $ip; } );`

Only do this when your proxy always sets that header, or visitors could fake it.

= Does it work with caching plugins? =

Yes. The page holds only the question and answers. Whether the visitor has voted, and the results, are loaded from your site when the poll comes into view, so a cached page still shows the current results and a poll you have closed.

= Why do the percentages add up to more than 100%? =

Only in polls that allow several answers. The percent is the share of people who voted that picked that answer, so if every voter picks two answers the shares add up to 200%.

= Does it work with the Classic Editor or page builders? =

Yes. Go to Poll → All Polls in the admin menu, click Add a poll, write the question and answers in the block editor and publish it. The list shows its shortcode, such as `[softicon_poll id="123"]`, and a click copies it. Paste it in the Classic Editor, a text widget, Elementor's Shortcode widget (the poll shows in Elementor's preview too), a Code module in Divi, an HTML module in Beaver Builder, a Text Block in WPBakery, or the Shortcode element in Bricks and Oxygen. Change the poll there later and every page with its shortcode shows the change. All pages with the same shortcode share one set of votes. Poll → Dashboard lists every poll on the site, with its shortcode, under the Polls tab.

= Can I put a poll in the sidebar or footer? =

Yes, with a block theme: add it to a template or template part (for example the footer) in the Site Editor, and it works on every page that uses it. With a classic theme's widget area, put the poll's shortcode in a Shortcode or Text widget, or put the poll in a synced pattern and add that pattern to the widget area.

= What happens if I copy a poll to another post? =

The copy gets its own new id when you open it in the editor, so the two polls keep separate votes. A poll inside a synced pattern keeps one set of votes wherever the pattern is used.

= How do I reset the votes? =

Select the poll, open the Votes panel in the block settings and click "Reset votes". You are asked to confirm first.

= Is it GDPR friendly? =

The plugin saves the chosen answers and a scrambled code made from the user account or the IP address; the code can't be turned back into the address. Visitors who are not logged in get a cookie named `alpl_voted_` followed by the poll's id, for one year, and polls set to tell visitors apart "By browser" also set a cookie named `alpl_browser` with a random code, for one year. What visitors write in an "Other" answer is saved with their vote, and for logged-in voters the account that voted. A poll can also ask its own questions (your own voter fields); the answers are saved with the name and email. A poll can ask for the voter's name and email, with a consent checkbox you write; they are saved with the vote and listed in the vote log, and Tools → Export Personal Data and Erase Personal Data include them. With the optional CAPTCHA or Mailchimp on, or a YouTube or Vimeo video played, that service gets what it needs (see "Which outside services does the plugin use?"). Suggested text for your privacy policy is added under Settings > Privacy > Policy Guide.

= Does the plugin collect any data? =

**From your visitors: nothing.** The votes are saved on your own site, and nothing about your visitors is sent to us. If you turn on the optional CAPTCHA or Mailchimp, or a visitor plays a YouTube or Vimeo video on an answer, that service gets what it needs; see "Which outside services does the plugin use?".

**From you, the site admin: only if you say yes.** After activation, a short screen asks if you would like to opt in. Click "Skip" and nothing about you or your site is ever sent; the plugin works exactly the same either way. If you allow it, Freemius may email you a confirmation link (it can land in your spam folder); nothing is sent until you click it.

If you click "Allow & Continue", this is shared with us through [Freemius](https://freemius.com), the service we use to manage our users:

* **Your profile:** your first name, last name and email address.
* **Your site:** the site address, title and language, and an anonymous site ID (a one-way code made on your site, so the same site is not counted twice).
* **Versions:** your WordPress, PHP and SoftIcon Poll versions.
* **Plugin events:** when the plugin is activated, deactivated, updated or deleted.

We never collect your posts, pages, polls or votes, anything about your visitors, or the list of your other plugins and themes.

**Why we ask:** to email you about security fixes and important new features, to know which WordPress and PHP versions we must keep supporting, and to learn what to improve.

**Changed your mind?** Click "Opt Out" under SoftIcon Poll on the Plugins page and nothing more is sent. To have your data deleted, email us at support@softiconai.com.

**When you deactivate the plugin**, a short form asks why. Answering is optional ("Skip & Deactivate" is always there). If you choose a reason, it is sent only when you delete the plugin. If you never opted in, only the reason and the anonymous site ID are sent, never your name or email.

= Why a small built-in opt-in instead of the Freemius SDK? =

We only need the opt-in, so SoftIcon Poll uses its own small client in the vendor/fs-lite folder instead of the full Freemius SDK:

* **A lighter plugin:** about 3.8 MB less on your server.
* **Easy to check:** one plain PHP file (vendor/fs-lite/fs-lite.php) that shows exactly what is sent and when.
* **Only Freemius:** it connects to wp.freemius.com and api.freemius.com and nowhere else. Anything about you or your site is sent only after you click "Allow & Continue".
* **Works on strict hosts too:** if your server is not allowed to reach Freemius, your browser sends the same opt-in to wp.freemius.com instead, and Freemius sends you back to your site.
* **Nothing extra in your admin:** no added menus, and its scripts load only on the Plugins page and its own opt-in screen.

= Which outside services does the plugin use? =

Polls on your pages use none, unless you turn on CAPTCHA or Mailchimp, or add a YouTube or Vimeo video to an answer:

* **CAPTCHA (optional, off until you set it up).** Only when you choose a service and save its keys under Poll → Dashboard → Manage → Settings, and then turn on CAPTCHA in a poll's Voting panel. On pages with such a poll, the visitor's browser loads the service's script from its site, and the service may set its own cookies. When the visitor votes, your site sends the CAPTCHA answer (a token), your secret key and the visitor's IP address to the service to check that a person voted. Nothing else is sent, and polls without CAPTCHA never contact it.
  * **Cloudflare Turnstile** (challenges.cloudflare.com): [terms](https://www.cloudflare.com/website-terms/), [privacy policy](https://www.cloudflare.com/privacypolicy/).
  * **hCaptcha** (js.hcaptcha.com, api.hcaptcha.com): [terms](https://www.hcaptcha.com/terms), [privacy policy](https://www.hcaptcha.com/privacy).
  * **Google reCAPTCHA v3** (www.google.com/recaptcha): [terms](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy).
* **YouTube and Vimeo videos on answers (optional, only when you paste such a link on an answer).** The page shows the video's picture: YouTube's from i.ytimg.com, loaded by the visitor's browser; Vimeo's address is asked of vimeo.com by your site once a week (only the video's address is sent). The video player loads from www.youtube-nocookie.com or player.vimeo.com only when the visitor clicks play, and then the service may set its own cookies. Videos and sounds from your media library play from your own site. YouTube: [terms](https://www.youtube.com/t/terms), [Google privacy policy](https://policies.google.com/privacy). Vimeo: [terms](https://vimeo.com/terms), [privacy policy](https://vimeo.com/privacy).
* **Share buttons (optional, off until you turn on "Share buttons" in a poll).** They are plain links; nothing is sent to Facebook, X, LinkedIn or WhatsApp unless the visitor clicks one, which opens that site with the page's address and the question.
* **Mailchimp (optional, off until you set it up)** (<dc>.api.mailchimp.com, such as us21.api.mailchimp.com). Only when you save an API key and audience under Poll → Dashboard → Manage → Settings, and then turn on "Add to Mailchimp" in a poll that asks for the voter's email. A moment after such a vote, your site sends the email address and the name the voter entered to your Mailchimp audience. When you save the settings, your site asks Mailchimp for the audience's name to check the key. Nothing else is sent, and other polls never contact it. [Terms](https://www.intuit.com/legal/terms/en-us/mailchimp/), [privacy policy](https://www.intuit.com/privacy/statement/).

Only in the admin:

* **Freemius** (wp.freemius.com, api.freemius.com) for the optional opt-in described above, only if you allow it. [Terms](https://freemius.com/terms/), [privacy policy](https://freemius.com/privacy/).
* **Freemius plans** (api.freemius.com): when you open the Pricing or Free vs Pro tab of the Poll dashboard, it reads the Pro features and prices we set in Freemius. The answer is kept for 12 hours (1 hour if Freemius could not be reached or has no Pro plan yet). Only the plugin's public ID is sent, nothing about you or your site, and this happens even if you skipped the opt-in.
* **Freemius Checkout** (checkout.freemius.com) opens in a window only when you click a "Get Pro" button on the Poll dashboard, so you can buy Pro. Nothing is sent before you click, and what you type in the checkout goes to Freemius, which handles the payment. Same terms and privacy policy.
* **YouTube** (youtube-nocookie.com): a video tutorial plays in a popup only when you click it on the Poll dashboard; the "Watch how it works" links in the block settings open it on youtube.com in a new tab. [YouTube terms](https://www.youtube.com/t/terms), [Google privacy policy](https://policies.google.com/privacy).

= What if Pro is not right for me? =

Every Pro plan comes with a 14-day money-back guarantee. Email support@softiconai.com within 14 days of your purchase and we refund you in full, no questions asked. The same address works for any question or problem with Pro.

= What is removed when I delete the plugin? =

Deleting the plugin removes the votes table, the written "Other" answers, the voters' names and emails, its settings (with the CAPTCHA and Mailchimp keys and the blocked voters), the poll categories, the opt-in choice and the note of which post each poll belongs to. The polls in your posts stay as blocks. Deleting a post for good also deletes the votes of the polls made in it.

= Where can I get help? =

Ask in the [support forum](https://wordpress.org/support/plugin/softicon-poll/) and we will reply there, so the answer can help others too. For anything you would rather not post in public, such as a site you cannot share, email us at support@softiconai.com. Tell us your WordPress version, the page with the poll and what you see, and we will get back to you.

== Screenshots ==

1. A poll on the page: the visitor picks an answer and votes.
2. The results after voting: percent and number of votes for each answer, the visitor's answer in bold, and the total.
3. Ready-made polls: Rating, Reactions (number of votes only) and Yes / No, each with its own accent color.
4. Answers with images, "Choose up to 2 answers" and an end date.
5. The question and answers are written right in the block. The Results panel sets when and how the results show.
6. The current votes in the block settings, with Refresh and Reset votes.
7. The Style tab: background, text, accent, bar and border colors.
8. Ready-made polls in the block inserter: search for "poll".
9. The Poll dashboard: add a poll as a block or with a shortcode, the steps to get started, your polls, video tutorials, Pro plans and help.
10. A poll that asks for the voter's name and email, with your own consent box (Voter details panel); the details can go to Mailchimp.
11. The vote log under a poll on the Polls tab: every vote with its time, answer and voter. Delete a fake or test vote, or add votes counted on paper.
12. The After voting panel: a message for each answer, a link after voting and "Email me each vote".

== Changelog ==

= 1.6.0 =
* New: "Visitors are told apart" in the Voting panel: By network (as before) or By browser, so everyone on one Wi-Fi, such as a class, an office or an event, can vote.
* New: results only. A poll's results without the form, with the Poll List block's "Results only" or `[softicon_poll id="…" view="results"]`.
* New: an Elementor widget, SoftIcon Poll: pick a poll and place it on any Elementor page.
* New: embed code for other websites, in the block (Embed on another site) and on the Polls tab. The poll votes and shows its results inside the other site and grows to fit.
* New: the order of the results: as written, most votes first, fewest first or A–Z. Polls set to "Most votes first" keep it.
* "Allow more than one answer" in the Answers panel is now "Multiple answers".
* The plugin download is smaller: the translation source files (.po) are no longer in it; the translations themselves are.

= 1.5.2 =
* New: the Christmas & New Year sale (23 December to 1 January): 30% off Pro, shown on the dashboard, in the menu and on the Pricing tab, with the code added at checkout. It goes away by itself after the sale and never shows when Pro is active.

= 1.5.1 =
* The new texts of 1.5.0 (the Poll Survey block, poll categories and blocked voters) are now translated in all 11 bundled languages.

= 1.5.0 =
* New: the Poll Survey block: several Poll blocks in one form. Visitors answer one question at a time, with Next, Back and "Question 2 of 5", or all on one form, and send every answer with one button. Each question keeps its own settings and results.
* New: poll categories under Poll → Categories. The Poll List block can show only some categories, and so can the shortcode, for example `[softicon_poll show="list" category="news"]`.
* New: blocked voters under Poll → Dashboard → Manage → Settings: email addresses, whole email domains (@example.com), usernames or IP addresses and ranges. They still see the polls but cannot vote in any of them.

= 1.4.0 =
* New: poll types in the Answers panel: a star or face rating, with the average in the results, and Like / Dislike. Both vote with one click.
* New: a video or sound on an answer, from your media library or a YouTube or Vimeo link. YouTube and Vimeo load only when the visitor clicks play.
* New: a link and a bar color for each answer.
* New: your own fields in Voter details (text, a longer text, number, phone, date, a list to pick from or a checkbox). They show in the vote log, the votes CSV and "Email me each vote".
* New: "Add as answer" for written "Other" answers on the Polls tab: the text becomes an answer of the poll and the votes of everyone who wrote it move there. The answers written most often are listed on top.
* New: Start over every day, week or month (Voting panel), for a "question of the week". The results count from the start of the period and everyone can vote again; earlier votes stay in the vote log and the votes CSV.
* New: show the results from a date you choose (Results panel). Until then voters see when the results come.
* New: share buttons after voting: Facebook, X, LinkedIn, WhatsApp, email and copy link.
* New: import polls from WP-Polls, YOP Poll and Democracy Poll under Poll → Dashboard → Manage → Settings, with their vote counts. Once the old plugin is off, its shortcodes show the new polls.
* New: WPML and Polylang can translate a poll's question, answers and messages.
* New: the plugin in 11 languages: Spanish, German, French, Portuguese (Brazil), Italian, Japanese, Dutch, Russian, Turkish, Polish and Arabic. The Poll dashboard, the block's settings and the poll on the page follow your site's language (Settings → General → Site Language). A WordPress.org language pack, when there is one, still comes first.
* Fix: when a vote is refused, for example by the CAPTCHA, the answers picked stay picked, so the visitor only tries again.

= 1.3.0 =
* New: an "Other" answer where visitors write their own (Answers panel). It is counted like the other answers, and you read what people wrote under Poll → Dashboard → Polls.
* New: voting rules in the Voting panel: vote again once an hour, a day or a week; let voters change their vote while the poll is open; and let only the user roles you choose vote.
* New: CAPTCHA against robot votes, with Cloudflare Turnstile, hCaptcha or Google reCAPTCHA v3. Set the service and its keys once under Poll → Dashboard → Manage → Settings, then turn it on in a poll's Voting panel. Each vote is checked on your server.
* New: CSV export on the Polls tab of the Poll dashboard: every vote of a poll (one row per voter), a summary per answer, or all polls at once.
* These were in SoftIcon Poll Pro until now. Polls that already use them keep their settings.
* New: a start date (Voting panel). The poll shows the question and when voting opens, then opens by itself, also on a cached page. The countdown works for the start too.
* New: After voting panel: a message for each answer, a link as a button under the poll (or sent there right away), and "Email me each vote".
* New: Voter details panel: ask for the name and email, required or not, with your own consent checkbox, and add the voter to a Mailchimp audience. Set Mailchimp up once under Poll → Dashboard → Manage → Settings.
* New: a vote log under each poll on the Polls tab (Votes): every vote with its time and answers, the account of logged-in voters, the written answer and the name and email. Delete a single vote, or add votes counted on paper by hand. The IP address is still never saved.
* New: Duplicate a poll from the Polls tab or from All Polls: a new draft with the same question, answers and settings, without the votes.
* New: Poll List block and `[softicon_poll show="list"]` shortcode: your polls from All Polls one under the other, only the newest, or a random one for each visitor (`show="random"`), with "Hide closed polls" and titles.
* New: Email settings: where poll emails go (the admin email until you set it).
* Improved: the votes CSV has the name, email and account columns.
* Privacy: the policy text and the WordPress personal data export and erase tools cover the new details.
* New: four short videos, each starting from a problem: what 1.3 can do, turning votes into leads, deleting fake votes and polls on autopilot. They are on the Welcome tab, and a "Watch how it works" link sits next to the settings they show, in the block and on the dashboard.

= 1.2.2 =
* Improved: during the Black Friday sale (until 5 December 2026), the Pricing and Free vs Pro tabs show the sale price next to the old one, and Get Pro opens the checkout with the 40% coupon already applied, so there is no code to type.

= 1.2.1 =
* New: Black Friday offer, 26 November to 5 December 2026: 40% off SoftIcon Poll Pro, shown on the Poll dashboard, the All Polls list and the Plugins page. Close it with × and it stays closed. It disappears by itself after the sale, and never shows with Pro active.

= 1.2.0 =
* New: Pricing and Free vs Pro tabs in the Poll dashboard. They show the plans of SoftIcon Poll Pro, its free trial and money-back guarantee, and every feature side by side, with a search box. Get Pro opens a secure Freemius checkout window; nothing is sent before you click it.
* New: a Manage tab in the Poll dashboard with what the Pro pages (Analytics and Settings) do, and a working demo of each with sample data. Nothing in the demos is saved.
* New: in the block settings, each Pro setting shows a short card in its place, with a link to the Pricing tab for admins. The free settings work as before.
* New: "Upgrade to Pro" in the dashboard header, "Free vs Pro" on the Plugins page and "Video tutorials" next to the plugin's details.
* Improved: after "Allow & Continue", the "check your email" step now shows on the opt-in screen.
* Improved: deleting the plugin on a multisite network cleans up every site. While SoftIcon Poll Pro is installed, the votes and polls are kept for it.
* Developers: filters and JavaScript events (alpl:ready, alpl:state, alpl:results, alpl:beforevote) for add-ons such as SoftIcon Poll Pro. Activating Pro switches the free plugin off, and every poll and vote keeps working.
* Support email is now support@softiconai.com.

= 1.1.1 =
* Faster pages with many polls: the polls on a page now load together in one request instead of one request each.
* "Only logged-in users" is now at the top of the Voting panel, so it is easier to find.
* New: the Welcome tab of the Poll dashboard asks how you want to add your poll: as a Block (a new page with an empty poll) or with a Shortcode (a new poll under All Polls, for the Classic Editor and page builders). The way that fits your site is marked, and the poll then shows the steps for the way you picked. After activation the dashboard opens.
* New: an optional opt-in after activation, on a screen of its own, for security and feature update emails, through Freemius. "Allow & Continue" or "Skip" then opens the Poll dashboard. Nothing about you or your site is sent unless you click "Allow & Continue", and your visitors are never tracked. See "Does the plugin collect any data?" in the FAQ.

= 1.1.0 =
* New: four designs for the poll, Default, Card, Minimal and Pill, in the block's Styles.
* New: your own text for the Vote button and the thank-you message (Texts panel).
* New: "Most votes first" sorts the results by votes.
* New: a "Your vote" tag beside the answer the visitor picked.
* New: answers as image cards in 2, 3 or 4 columns (Layout in the Answers panel).
* New: "Shuffle the answers" shows them in a new order for each visitor.
* New: a countdown to the end date.
* New: colors for the Vote button and its text, and font size and corner radius controls.
* New: a shortcode for the Classic Editor, widgets and page builders. Make a poll under Poll → All Polls, publish it and paste its shortcode, such as `[softicon_poll id="123"]`. In Elementor's Shortcode widget the poll shows right away in the editor.
* New: a Poll dashboard in the admin menu (Poll → Dashboard): getting started for the block editor, the Classic Editor, page builders and themes; a list of every poll on the site with the post it is in, open or closed, the number of voters and its shortcode; and help with quick answers.
* Fix: colors from a theme palette written as rgb() or rgba() now show on the page too (WordPress 7.1 removes rgb() from a block's style, so they are saved as hex).

= 1.0.2 =
* New name in the plugin list: SoftIcon Poll – Poll & Survey Block.

= 1.0.1 =
* The voting REST responses set their no-cache headers through set_headers(), so the plugin passes the Block Directory check.

= 1.0.0 =
* First release.
