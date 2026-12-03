<?php
/**
 * Admin screens: Settings, Help & Setup, About.
 *
 * @package YeappMailConnect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Yeappmc_Admin {

	const AUTHOR_URL = 'https://yeappdigital.com/';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( YEAPPMC_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'not_connected_notice' ) );
	}

	/* ------------------------------------------------------------------ Menu */

	public static function menu() {
		add_menu_page(
			__( 'Yeapp Mail Connect', 'yeapp-mail-connect' ),
			__( 'Yeapp Mail', 'yeapp-mail-connect' ),
			'manage_options',
			'yeapp-mail-connect',
			array( __CLASS__, 'page_settings' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjIuNSA2NCAxNDYgMTQ2IiBmaWxsPSIjYTdhYWFkIj48cGF0aCBkPSJNOTcuNjgsNjYuODF2NDEuNjljMCwxMi40Mi0xMC4wNSwyMi40Ny0yMi40NywyMi40N2gwYy0xMi40MiwwLTIyLjQ3LTEwLjA1LTIyLjQ3LTIyLjQ3di00MS42OWgtMTguNjV2NDEuNDhjMCwyMi45LDE4LjU4LDQxLjQ4LDQxLjQ4LDQxLjQ4aDBjMjIuOSwwLDQxLjQ4LTE4LjU4LDQxLjQ4LTQxLjQ4di00MS40OGgtMTkuMzdaIi8+PHBhdGggZD0iTTExMy40NCwxNDkuMzNsLTUzLjM2LDE3Ljc4Yy0xLjA4LjM2LTEuODEsMS4zNC0xLjg3LDIuNDYtLjA2LDEuMTMuNTcsMi4xOSwxLjYxLDIuNjVsMjMuNTMsMTAuNywxMC43LDIzLjUzYy4xNS4zLjM0LjU3LjU3Ljc5LjU1LjU1LDEuMy44NSwyLjEuNzksMS4xMS0uMDYsMi4xLS43OSwyLjQ2LTEuODlsMTcuNzgtNTMuMzZoMGMuNjYtMS45Ny0xLjUxLTQuMTQtMy41LTMuNDh2LjA0aDBaIi8+PC9zdmc+',
			81
		);
		add_submenu_page( 'yeapp-mail-connect', __( 'Settings', 'yeapp-mail-connect' ), __( 'Settings', 'yeapp-mail-connect' ), 'manage_options', 'yeapp-mail-connect', array( __CLASS__, 'page_settings' ) );
		add_submenu_page( 'yeapp-mail-connect', __( 'Help & Setup', 'yeapp-mail-connect' ), __( 'Help & Setup', 'yeapp-mail-connect' ), 'manage_options', 'yeapp-mail-connect-help', array( __CLASS__, 'page_help' ) );
		add_submenu_page( 'yeapp-mail-connect', __( 'About', 'yeapp-mail-connect' ), __( 'About', 'yeapp-mail-connect' ), 'manage_options', 'yeapp-mail-connect-about', array( __CLASS__, 'page_about' ) );
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( Yeappmc_Plugin::settings_url() ) . '">' . esc_html__( 'Settings', 'yeapp-mail-connect' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=yeapp-mail-connect-help' ) ) . '">' . esc_html__( 'Help', 'yeapp-mail-connect' ) . '</a>'
		);
		return $links;
	}

	public static function row_meta( $links, $file ) {
		if ( plugin_basename( YEAPPMC_FILE ) === $file ) {
			$links[] = '<a href="' . esc_url( self::AUTHOR_URL ) . '" target="_blank" rel="noopener">Yeapp Digital</a>';
		}
		return $links;
	}

	public static function not_connected_notice() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'yeapp-mail-connect' ) || Yeappmc_Plugin::connected() ) {
			return;
		}
		// Only on the other plugin screens; the Settings screen has its own status box.
		if ( 'toplevel_page_yeapp-mail-connect' === $screen->id ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . wp_kses_post(
			sprintf(
				/* translators: %s: link to settings page */
				__( 'Gmail is not connected yet. Go to %s to connect your account.', 'yeapp-mail-connect' ),
				'<a href="' . esc_url( Yeappmc_Plugin::settings_url() ) . '">' . esc_html__( 'Settings', 'yeapp-mail-connect' ) . '</a>'
			)
		) . '</p></div>';
	}

	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'yeapp-mail-connect' ) ) {
			return;
		}
		$css =
			'.yeappmc-wrap{max-width:900px}' .
			'.yeappmc-logo{height:40px;width:auto;display:block}' .
			'.yeappmc-head{display:flex;align-items:center;gap:12px;margin:18px 0 6px}' .
			'.yeappmc-head h1{margin:0;padding:0}' .
			'.yeappmc-ver{background:#e7e9ee;border-radius:10px;padding:1px 9px;font-size:12px;color:#50575e}' .
			'.yeappmc-card{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:4px 22px 18px;margin:18px 0}' .
			'.yeappmc-card h2{margin-top:18px}' .
			'.yeappmc-ok{color:#008a20;font-weight:600}' .
			'.yeappmc-bad{color:#b32d2e;font-weight:600}' .
			'.yeappmc-steps{counter-reset:s;list-style:none;margin:12px 0;padding:0}' .
			'.yeappmc-steps>li{counter-increment:s;position:relative;padding:0 0 14px 42px;min-height:30px}' .
			'.yeappmc-steps>li:before{content:counter(s);position:absolute;left:0;top:-2px;width:28px;height:28px;border-radius:50%;background:#2271b1;color:#fff;text-align:center;line-height:28px;font-weight:600}' .
			'.yeappmc-card details{border-top:1px solid #f0f0f1;padding:10px 0}' .
			'.yeappmc-card summary{cursor:pointer;font-weight:600}' .
			'.yeappmc-card code{background:#f6f7f7}' .
			'.yeappmc-footer{color:#646970;margin:24px 0}';

		wp_register_style( 'yeappmc-admin', false, array(), YEAPPMC_VERSION );
		wp_enqueue_style( 'yeappmc-admin' );
		wp_add_inline_style( 'yeappmc-admin', $css );

		wp_register_script( 'yeappmc-admin', '', array(), YEAPPMC_VERSION, true );
		wp_enqueue_script( 'yeappmc-admin' );
		wp_add_inline_script( 'yeappmc-admin', "document.querySelectorAll('[data-yeappmc-select]').forEach(function(e){e.addEventListener('click',function(){e.select();});});" );
	}

	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = __( 'Yeapp Mail Connect sends the emails your site generates (recipients, subject, message and attachments) to Google’s Gmail API so they can be delivered from your Gmail account, and uses Google OAuth to sign in. Your Google credentials and access tokens are stored in your site’s database. No data is sent to the plugin author. See Google’s Privacy Policy: https://policies.google.com/privacy', 'yeapp-mail-connect' );
		wp_add_privacy_policy_content( __( 'Yeapp Mail Connect', 'yeapp-mail-connect' ), wp_kses_post( wpautop( $text, false ) ) );
	}

	/* --------------------------------------------------------------- Layout */

	private static function header( $current ) {
		$tabs = array(
			'yeapp-mail-connect'       => __( 'Settings', 'yeapp-mail-connect' ),
			'yeapp-mail-connect-help'  => __( 'Help & Setup', 'yeapp-mail-connect' ),
			'yeapp-mail-connect-about' => __( 'About', 'yeapp-mail-connect' ),
		);
		echo '<div class="wrap yeappmc-wrap"><div class="yeappmc-head"><img class="yeappmc-logo" src="' . esc_url( plugins_url( 'assets/images/logo.svg', YEAPPMC_FILE ) ) . '" alt="" width="52" height="40"><h1>' . esc_html__( 'Yeapp Mail Connect', 'yeapp-mail-connect' ) . '</h1><span class="yeappmc-ver">v' . esc_html( YEAPPMC_VERSION ) . '</span></div>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a href="%s" class="nav-tab%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . $slug ) ),
				$slug === $current ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	private static function footer() {
		echo '<p class="yeappmc-footer">' . wp_kses_post(
			sprintf(
				/* translators: %s: link to Yeapp Digital */
				__( 'Developed by %s', 'yeapp-mail-connect' ),
				'<a href="' . esc_url( self::AUTHOR_URL ) . '" target="_blank" rel="noopener">Yeapp Digital</a>'
			)
		) . '</p></div>';
	}

	private static function post_form( $action, $label, $class = 'button' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/* ------------------------------------------------------------- Settings */

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s         = Yeappmc_Plugin::get();
		$connected = Yeappmc_Plugin::connected();
		$notice    = Yeappmc_Plugin::pop_notice();
		$help_url  = admin_url( 'admin.php?page=yeapp-mail-connect-help' );

		self::header( 'yeapp-mail-connect' );

		if ( $notice ) {
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				'success' === $notice[0] ? 'success' : 'error',
				esc_html( $notice[1] )
			);
		}
		?>
		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Connection status', 'yeapp-mail-connect' ); ?></h2>
			<?php if ( $connected ) : ?>
				<p><span class="yeappmc-ok">● <?php esc_html_e( 'Connected', 'yeapp-mail-connect' ); ?></span> — <?php echo esc_html( $s['email'] ); ?></p>
				<p class="description"><?php esc_html_e( 'All emails sent by WordPress and your plugins now go out through this Gmail account.', 'yeapp-mail-connect' ); ?></p>
				<p><?php self::post_form( 'yeappmc_disconnect', __( 'Disconnect', 'yeapp-mail-connect' ), 'button button-secondary' ); ?></p>
			<?php else : ?>
				<p><span class="yeappmc-bad">● <?php esc_html_e( 'Not connected', 'yeapp-mail-connect' ); ?></span> — <?php esc_html_e( 'Emails are sent with the WordPress default.', 'yeapp-mail-connect' ); ?></p>
				<?php if ( $s['client_id'] && $s['client_secret'] ) : ?>
					<p><?php self::post_form( 'yeappmc_connect', __( 'Connect with Gmail', 'yeapp-mail-connect' ), 'button button-primary button-hero' ); ?></p>
				<?php else : ?>
					<p>
						<em><?php esc_html_e( 'To connect, first save your Google app credentials below.', 'yeapp-mail-connect' ); ?></em>
						<a href="<?php echo esc_url( $help_url ); ?>"><?php esc_html_e( 'How do I get them?', 'yeapp-mail-connect' ); ?></a>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Google app credentials', 'yeapp-mail-connect' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="yeappmc_save">
				<?php wp_nonce_field( 'yeappmc_save' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="client_id"><?php esc_html_e( 'Client ID', 'yeapp-mail-connect' ); ?></label></th>
						<td><input type="text" id="client_id" name="client_id" class="regular-text" value="<?php echo esc_attr( $s['client_id'] ); ?>" autocomplete="off"></td>
					</tr>
					<tr>
						<th><label for="client_secret"><?php esc_html_e( 'Client Secret', 'yeapp-mail-connect' ); ?></label></th>
						<td>
							<input type="password" id="client_secret" name="client_secret" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $s['client_secret'] ? esc_attr__( '•••••••• (saved, type to change)', 'yeapp-mail-connect' ) : ''; ?>">
						</td>
					</tr>
					<tr>
						<th><label for="from_name"><?php esc_html_e( 'Sender name', 'yeapp-mail-connect' ); ?></label></th>
						<td>
							<input type="text" id="from_name" name="from_name" class="regular-text" value="<?php echo esc_attr( $s['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Leave empty to use your site title. The sender address is always the connected Gmail account.', 'yeapp-mail-connect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Redirect URI', 'yeapp-mail-connect' ); ?></th>
						<td>
							<input type="text" class="large-text code" readonly value="<?php echo esc_attr( Yeappmc_Plugin::redirect_uri() ); ?>" data-yeappmc-select="1">
							<p class="description"><?php esc_html_e( 'Add this address exactly as shown to “Authorized redirect URIs” in Google Cloud.', 'yeapp-mail-connect' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save changes', 'yeapp-mail-connect' ) ); ?>
			</form>
		</div>

		<?php if ( $connected ) : ?>
			<div class="yeappmc-card">
				<h2><?php esc_html_e( 'Send a test email', 'yeapp-mail-connect' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="yeappmc_test">
					<?php wp_nonce_field( 'yeappmc_test' ); ?>
					<input type="email" name="to" class="regular-text" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required>
					<?php submit_button( __( 'Send test', 'yeapp-mail-connect' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		<?php endif; ?>
		<?php
		self::footer();
	}

	/* ----------------------------------------------------------------- Help */

	public static function page_help() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$redirect = Yeappmc_Plugin::redirect_uri();
		self::header( 'yeapp-mail-connect-help' );
		?>
		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Quick start', 'yeapp-mail-connect' ); ?></h2>
			<p><?php esc_html_e( 'Yeapp Mail Connect sends your WordPress emails through your Gmail account using Google’s secure Gmail API. No SMTP server, password or port settings are needed. Setup takes about five minutes and is done only once.', 'yeapp-mail-connect' ); ?></p>
			<ol class="yeappmc-steps">
				<li><?php esc_html_e( 'Create a Google Cloud project and enable the Gmail API (Step 1 below).', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Set up the OAuth consent screen and create an OAuth Client ID (Steps 2 and 3).', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Paste the Client ID and Client Secret on the Settings tab and save.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Click “Connect with Gmail”, choose your account and allow sending email.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Send a test email to confirm everything works.', 'yeapp-mail-connect' ); ?></li>
			</ol>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Google Cloud setup (one time)', 'yeapp-mail-connect' ); ?></h2>

			<h3><?php esc_html_e( 'Step 1: Create a project and enable the Gmail API', 'yeapp-mail-connect' ); ?></h3>
			<ol>
				<li><?php echo wp_kses_post( sprintf( /* translators: %s: link */ __( 'Open the %s and create a new project (any name, for example “My Website Mail”).', 'yeapp-mail-connect' ), '<a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">' . esc_html__( 'Google Cloud Console', 'yeapp-mail-connect' ) . '</a>' ) ); ?></li>
				<li><?php echo wp_kses_post( sprintf( /* translators: %s: link */ __( 'With the project selected, open the %s page and click “Enable”.', 'yeapp-mail-connect' ), '<a href="https://console.cloud.google.com/apis/library/gmail.googleapis.com" target="_blank" rel="noopener">' . esc_html__( 'Gmail API', 'yeapp-mail-connect' ) . '</a>' ) ); ?></li>
			</ol>

			<h3><?php esc_html_e( 'Step 2: Configure the OAuth consent screen', 'yeapp-mail-connect' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'Go to “APIs & Services → OAuth consent screen” (in newer consoles: “Google Auth Platform”).', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Choose “External” as the user type and fill in the app name and your email address.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Under “Data access / Scopes”, add the scope “…/auth/gmail.send”.', 'yeapp-mail-connect' ); ?></li>
				<li><?php echo wp_kses_post( __( 'Set the publishing status to <strong>In production</strong>. If it stays in “Testing”, Google expires the connection after 7 days and emails stop being sent.', 'yeapp-mail-connect' ) ); ?></li>
			</ol>

			<h3><?php esc_html_e( 'Step 3: Create the OAuth Client ID', 'yeapp-mail-connect' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'Go to “Credentials → Create credentials → OAuth client ID”.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Application type: “Web application”.', 'yeapp-mail-connect' ); ?></li>
				<li>
					<?php esc_html_e( 'Under “Authorized redirect URIs” add exactly this address:', 'yeapp-mail-connect' ); ?>
					<br><input type="text" class="large-text code" readonly value="<?php echo esc_attr( $redirect ); ?>" data-yeappmc-select="1">
				</li>
				<li><?php esc_html_e( 'Click “Create”, then copy the Client ID and Client Secret into the Settings tab.', 'yeapp-mail-connect' ); ?></li>
			</ol>

			<h3><?php esc_html_e( 'Step 4: Connect', 'yeapp-mail-connect' ); ?></h3>
			<p><?php esc_html_e( 'On the Settings tab click “Connect with Gmail”. Google may warn that the app is unverified because it is your own app: click “Advanced”, then “Go to … (unsafe)”. On the permission screen make sure the “Send email on your behalf” box is ticked, then allow.', 'yeapp-mail-connect' ); ?></p>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Troubleshooting', 'yeapp-mail-connect' ); ?></h2>

			<details>
				<summary><?php esc_html_e( 'Error: “Request had insufficient authentication scopes”', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'The sending permission was not granted. Click “Disconnect”, remove this app’s access at myaccount.google.com/permissions, connect again and tick the “Send email on your behalf” box.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'Error: “redirect_uri_mismatch”', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'The redirect URI in Google Cloud does not match this site. Copy the address from the Settings tab exactly, including https:// and without extra spaces, and save it in your OAuth client.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'Google did not return a refresh token', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'Google only returns it the first time. Remove this app’s access at myaccount.google.com/permissions and connect again.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'It worked for a week and then stopped', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'Your Google OAuth consent screen is probably still in “Testing” mode. Change it to “In production” and reconnect.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'The Gmail API is not enabled', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'Enable the Gmail API in the same Google Cloud project that owns your Client ID, then wait a few minutes and try again.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'Emails show raw HTML code', 'yeapp-mail-connect' ); ?></summary>
				<p><?php echo wp_kses_post( __( 'The plugin detects HTML automatically. To force it for a specific case, use the filter <code>yeappmc_is_html</code> (return true or false).', 'yeapp-mail-connect' ) ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'The sender is not the address I expected', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'Gmail always sends from the connected account. To use another address, add it in Gmail under Settings → Accounts → “Send mail as”. Reply-To headers from your plugins are kept.', 'yeapp-mail-connect' ); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e( 'Sending limits', 'yeapp-mail-connect' ); ?></summary>
				<p><?php esc_html_e( 'Free Gmail accounts can send about 500 emails per day and Google Workspace accounts about 2,000. For high volume mail, a dedicated transactional email service is a better fit.', 'yeapp-mail-connect' ); ?></p>
			</details>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Need more help?', 'yeapp-mail-connect' ); ?></h2>
			<p>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %s: link to Yeapp Digital */
						__( 'Visit %s and get in touch with us. Please include your WordPress and PHP versions and the exact error message.', 'yeapp-mail-connect' ),
						'<a href="' . esc_url( self::AUTHOR_URL ) . '" target="_blank" rel="noopener">yeappdigital.com</a>'
					)
				);
				?>
			</p>
		</div>
		<?php
		self::footer();
	}

	/* ---------------------------------------------------------------- About */

	public static function page_about() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::header( 'yeapp-mail-connect-about' );
		?>
		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'About this plugin', 'yeapp-mail-connect' ); ?></h2>
			<p><?php esc_html_e( 'Yeapp Mail Connect is a lightweight alternative to full SMTP plugins. It sends the emails of your site through your Gmail account using the official Gmail API over HTTPS, so it keeps working even when your hosting blocks SMTP ports.', 'yeapp-mail-connect' ); ?></p>
			<table class="widefat striped" style="max-width:560px">
				<tbody>
					<tr><td><strong><?php esc_html_e( 'Version', 'yeapp-mail-connect' ); ?></strong></td><td><?php echo esc_html( YEAPPMC_VERSION ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Developer', 'yeapp-mail-connect' ); ?></strong></td><td><a href="<?php echo esc_url( self::AUTHOR_URL ); ?>" target="_blank" rel="noopener">Yeapp Digital</a></td></tr>
					<tr><td><strong><?php esc_html_e( 'Website', 'yeapp-mail-connect' ); ?></strong></td><td><a href="<?php echo esc_url( self::AUTHOR_URL ); ?>" target="_blank" rel="noopener">yeappdigital.com</a></td></tr>
					<tr><td><strong><?php esc_html_e( 'License', 'yeapp-mail-connect' ); ?></strong></td><td>GPL-2.0-or-later</td></tr>
					<tr><td><strong><?php esc_html_e( 'Requirements', 'yeapp-mail-connect' ); ?></strong></td><td>WordPress 5.7+, PHP 7.4+</td></tr>
				</tbody>
			</table>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Features', 'yeapp-mail-connect' ); ?></h2>
			<ul style="list-style:disc;margin-left:20px">
				<li><?php esc_html_e( 'Connect your Gmail account with Google sign-in, no SMTP password stored.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Works with every plugin that uses wp_mail(): forms, WooCommerce, LMS and more.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'HTML emails, Cc, Bcc, Reply-To and attachments are supported.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Built-in test email and clear, actionable error messages.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'Falls back to the WordPress default when disconnected.', 'yeapp-mail-connect' ); ?></li>
				<li><?php esc_html_e( 'English and Turkish, shown automatically according to your site language.', 'yeapp-mail-connect' ); ?></li>
			</ul>
		</div>

		<div class="yeappmc-card">
			<h2><?php esc_html_e( 'Privacy', 'yeapp-mail-connect' ); ?></h2>
			<p><?php esc_html_e( 'Your Google credentials and access tokens are stored only in your own WordPress database. The plugin talks directly to Google and does not send any data to Yeapp Digital or any third party. The only permission requested is sending email and reading the email address of the connected account.', 'yeapp-mail-connect' ); ?></p>
		</div>
		<?php
		self::footer();
	}
}
