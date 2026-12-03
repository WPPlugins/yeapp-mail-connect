=== Yeapp Mail Connect ===
Contributors: yeappdigital
Tags: gmail, smtp, email, wp_mail, oauth
Requires at least: 5.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send all WordPress emails through your Gmail account using the Gmail API. Connect with Google, no SMTP setup needed.

== Description ==

Yeapp Mail Connect is a lightweight alternative to full SMTP plugins. It sends the emails of your site through your Gmail account using the official Gmail API over HTTPS, so it keeps working even when your hosting blocks SMTP ports.

**Features**

* Connect your Gmail account with Google sign-in (OAuth 2.0), no SMTP password stored
* Works with every plugin that uses `wp_mail()`: contact forms, WooCommerce, LMS plugins and more
* HTML emails, Cc, Bcc, Reply-To and attachments
* Built-in test email and clear, actionable error messages
* Built-in Help & Setup page with step by step Google Cloud instructions
* Falls back to the WordPress default when disconnected
* English and Turkish (Türkçe), shown automatically according to your site language

**Developer**

Developed by [Yeapp Digital](https://yeappdigital.com/).

Yeapp Mail Connect is an independent plugin. It is not affiliated with, endorsed by or sponsored by Google LLC. Gmail and Google are trademarks of Google LLC.

== External services ==

This plugin connects to Google services. It cannot work without them, and it only contacts them after an administrator has entered their own Google OAuth credentials and clicked "Connect with Gmail".

**Google OAuth 2.0 (accounts.google.com and oauth2.googleapis.com)**

Used to let you sign in with your Google account, to obtain and refresh access tokens, and to revoke access when you click "Disconnect".

* Data sent: your OAuth Client ID and Client Secret, the authorization code and refresh token, and the redirect URL of your site's admin area.
* When: when you connect or disconnect, and whenever the short-lived access token has to be refreshed.

**Google user info API (www.googleapis.com/oauth2/v2/userinfo)**

Used once, right after connecting, to read the email address of the connected Google account so it can be shown in the settings and used as the sender address.

* Data sent: the access token.
* When: once, when you connect.

**Gmail API (gmail.googleapis.com)**

Used to deliver every email that WordPress or your plugins send through `wp_mail()` while the account is connected.

* Data sent: the complete email message: sender, recipients (To, Cc, Bcc), subject, body and attachments.
* When: each time your site sends an email, and when you send a test email from the settings page.

Google's [Terms of Service](https://policies.google.com/terms), [API Services User Data Policy](https://developers.google.com/terms/api-services-user-data-policy) and [Privacy Policy](https://policies.google.com/privacy) apply.

No data is sent to Yeapp Digital or to any other third party.

== Privacy ==

Your Google credentials and access tokens are stored only in your own WordPress database (option `yeappmc_settings`) and are deleted when the plugin is deleted. A suggested privacy policy text is added to Settings → Privacy.

== Installation ==

1. Upload the `yeapp-mail-connect` folder to `/wp-content/plugins/` or install the zip from Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Open **Yeapp Mail → Help & Setup** and follow the one-time Google Cloud steps to get a Client ID and Client Secret.
4. Open **Yeapp Mail → Settings**, paste the credentials, save, then click **Connect with Gmail**.
5. Send a test email.

== Frequently Asked Questions ==

= Why do I need a Client ID? =

Google requires every app that sends mail on your behalf to be registered. You create your own app once, which also means your credentials never leave your site.

= I get "Request had insufficient authentication scopes" =

Disconnect, remove the app at myaccount.google.com/permissions, connect again and tick the "Send email on your behalf" box.

= The connection stops after 7 days =

Set your OAuth consent screen publishing status to "In production" in Google Cloud.

= What are the sending limits? =

About 500 emails per day for free Gmail accounts and about 2,000 for Google Workspace.

= Emails show raw HTML code =

The plugin detects HTML emails automatically. You can force the behavior with the `yeappmc_is_html` filter.

== Screenshots ==

1. Settings page before connecting: Google app credentials and the redirect URI to add in Google Cloud.
2. Settings page after connecting: connection status and the connected Gmail account.
3. Help & Setup page with a quick start and step by step Google Cloud instructions.
4. About page with features and privacy information.

== Changelog ==

= 1.1.0 =
* First public release.
* Gmail API sending with Google sign-in, HTML emails, Cc, Bcc, Reply-To and attachments.
* Settings, Help & Setup and About pages.
* Turkish and English translations.

== Upgrade Notice ==

= 1.1.0 =
First public release.

== Türkçe ==

Yeapp Mail Connect, WordPress e-postalarınızı Gmail API ile Gmail hesabınız üzerinden gönderir. SMTP ayarı gerekmez. Kurulum için eklenti içindeki "Yardım ve Kurulum" sayfasına bakın. Geliştirici: Yeapp Digital (https://yeappdigital.com/).
